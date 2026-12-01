<?php

namespace App\Controller;

use App\Entity\OrderItem;
use App\Entity\User;
use App\Enum\OrderItemStatus;
use App\Form\LossType;
use App\Repository\CustomerOrderRepository;
use App\Service\LossRecorder;
use App\Service\OrderService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Écran cuisine (niveau 3) : statut de chaque plat envoyé, et déclaration des pertes (Q2, R7).
 */
#[Route('/cuisine')]
final class KitchenController extends AbstractController
{
    public function __construct(
        private readonly CustomerOrderRepository $orders,
        private readonly OrderService $orderService,
    ) {
    }

    #[Route('', name: 'kitchen_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('kitchen/index.html.twig');
    }

    /** Le tableau seul : rechargé toutes les 5 secondes dans un <turbo-frame> (R7). */
    #[Route('/tableau', name: 'kitchen_board', methods: ['GET'])]
    public function board(): Response
    {
        $columns = [];
        foreach ([OrderItemStatus::Pending, OrderItemStatus::InProgress, OrderItemStatus::Ready] as $status) {
            $columns[$status->value] = ['status' => $status, 'items' => []];
        }
        foreach ($this->orders->findItemsForKitchen() as $item) {
            $columns[$item->getStatus()->value]['items'][] = $item;
        }

        return $this->render('kitchen/_board.html.twig', ['columns' => $columns]);
    }

    /** Fait avancer un plat : en préparation, prêt, ou annulé (seulement s'il est en préparation). */
    #[Route('/plat/{id}/{status}', name: 'kitchen_advance', methods: ['POST'], requirements: ['status' => 'in_progress|ready|cancelled'])]
    public function advance(#[MapEntity(id: 'id')] OrderItem $item, string $status, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('kitchen-item-'.$item->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $next = OrderItemStatus::from($status);

        // R7 : la cuisine n'annule qu'un plat en préparation ; un plat seulement envoyé s'annule en salle.
        if (OrderItemStatus::Cancelled === $next && OrderItemStatus::InProgress !== $item->getStatus()) {
            $this->addFlash('danger', 'La cuisine ne peut annuler qu\'un plat en préparation.');
        } else {
            try {
                $user = $this->getUser();
                $this->orderService->advance($item, $next, $user instanceof User ? $user : null);
            } catch (\DomainException $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        // 303 : après un envoi de formulaire, Turbo attend une redirection.
        return $this->redirectToRoute('kitchen_board', [], Response::HTTP_SEE_OTHER);
    }

    /** Déclaration d'une perte : casse, péremption, erreur en cuisine (Q2, R6). */
    #[Route('/perte', name: 'kitchen_loss', methods: ['GET', 'POST'])]
    public function loss(Request $request, LossRecorder $losses): Response
    {
        $form = $this->createForm(LossType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            try {
                $user = $this->getUser();
                $losses->record($data['ingredient'], (float) $data['quantity'], $data['unit'], $data['reason'], $user instanceof User ? $user : null, $data['comment']);
                $this->addFlash('success', sprintf('Perte enregistrée : %s %s de « %s ».', $data['quantity'], $data['unit']->label(), $data['ingredient']));

                return $this->redirectToRoute('kitchen_index', [], Response::HTTP_SEE_OTHER);
            } catch (\DomainException $exception) {
                // Stock insuffisant (Q4) ou unité incompatible : le formulaire est réaffiché avec l'erreur.
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('kitchen/loss.html.twig', ['form' => $form]);
    }
}
