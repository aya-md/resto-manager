<?php

namespace App\Controller;

use App\Entity\Inventory;
use App\Entity\User;
use App\Enum\InventoryStatus;
use App\Repository\InventoryRepository;
use App\Service\InventoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Écran d'inventaire du gérant (R6) : démarrer, saisir les quantités comptées, valider.
 * Les règles (instantané, refus si le stock a bougé, ajustements) restent dans InventoryService.
 */
#[Route('/inventaires')]
final class InventoryController extends AbstractController
{
    public function __construct(
        private readonly InventoryRepository $inventories,
        private readonly InventoryService $inventoryService,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'inventory_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('inventory/index.html.twig', [
            'inventories' => $this->inventories->findBy([], ['startedAt' => 'DESC']),
            'draft' => $this->inventories->findOneBy(['status' => InventoryStatus::Draft]),
        ]);
    }

    #[Route('/demarrer', name: 'inventory_start', methods: ['POST'])]
    public function start(Request $request): Response
    {
        $this->checkToken($request, 'inventory-start');

        // Un seul inventaire en cours à la fois : deux comptages en parallèle se contrediraient.
        $draft = $this->inventories->findOneBy(['status' => InventoryStatus::Draft]);
        if (null !== $draft) {
            $this->addFlash('warning', 'Un inventaire est déjà en cours : terminez-le avant d\'en démarrer un autre.');

            return $this->redirectToRoute('inventory_show', ['id' => $draft->getId()], Response::HTTP_SEE_OTHER);
        }

        $inventory = $this->inventoryService->start($this->currentUser());
        $this->addFlash('success', 'Inventaire démarré : saisissez les quantités comptées.');

        return $this->redirectToRoute('inventory_show', ['id' => $inventory->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id<\d+>}', name: 'inventory_show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Inventory $inventory): Response
    {
        return $this->render('inventory/show.html.twig', ['inventory' => $inventory]);
    }

    /** Enregistre le comptage, puis valide si le gérant a cliqué sur « Valider l'inventaire ». */
    #[Route('/{id<\d+>}/comptage', name: 'inventory_count', methods: ['POST'])]
    public function count(#[MapEntity(id: 'id')] Inventory $inventory, Request $request): Response
    {
        $this->checkToken($request, 'inventory-'.$inventory->getId());
        $counted = $request->getPayload()->all('counted');

        try {
            foreach ($inventory->getLines() as $line) {
                // Champ vide = ligne non comptée : aucun ajustement (R6). La virgule décimale est acceptée.
                $raw = trim((string) ($counted[$line->getId()] ?? ''));
                $value = str_replace([',', ' '], ['.', ''], $raw);
                if ('' !== $value && !is_numeric($value)) {
                    throw new \DomainException(sprintf('Quantité invalide pour « %s » : %s', $line->getIngredient(), $raw));
                }
                try {
                    $line->setCountedQty('' === $value ? null : (float) $value);
                } catch (\InvalidArgumentException $exception) {
                    throw new \DomainException(sprintf('%s : %s', $line->getIngredient(), $exception->getMessage()));
                }
            }
        } catch (\DomainException $exception) {
            // Rien n'est enregistré : les changements en mémoire sont perdus avec la redirection.
            $this->addFlash('danger', $exception->getMessage());

            return $this->redirectToRoute('inventory_show', ['id' => $inventory->getId()], Response::HTTP_SEE_OTHER);
        }

        $this->entityManager->flush();

        if ('validate' !== $request->getPayload()->getString('action')) {
            $this->addFlash('success', 'Comptage enregistré.');
        } else {
            try {
                $this->inventoryService->validate($inventory, $this->currentUser());
                $this->addFlash('success', 'Inventaire validé : le stock des lignes comptées a été ajusté.');
            } catch (\DomainException $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('inventory_show', ['id' => $inventory->getId()], Response::HTTP_SEE_OTHER);
    }

    private function checkToken(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
