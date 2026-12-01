<?php

namespace App\Controller;

use App\Repository\CustomerOrderRepository;
use App\Repository\DishRepository;
use App\Repository\IngredientRepository;
use App\Repository\StockMovementRepository;
use App\Service\RecipeCalculator;
use App\Service\RestockSuggester;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tableau de bord du gérant (niveau 3) : marge par plat, meilleures ventes, réapprovisionnement.
 */
final class ManagerDashboardController extends AbstractController
{
    public const PERIOD_DAYS = 14;

    public function __construct(
        private readonly DishRepository $dishes,
        private readonly IngredientRepository $ingredients,
        private readonly CustomerOrderRepository $orders,
        private readonly StockMovementRepository $movements,
        private readonly RecipeCalculator $recipes,
        private readonly RestockSuggester $restock,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/tableau-de-bord', name: 'dashboard', methods: ['GET'])]
    public function __invoke(): Response
    {
        $since = $this->clock->now()->modify(sprintf('-%d days', self::PERIOD_DAYS))->setTime(0, 0);

        $sales = [];
        foreach ($this->orders->salesByDishSince($since) as $row) {
            $sales[(int) $row['dishId']] = [
                'name' => $row['name'],
                'quantity' => (int) $row['quantity'],
                'revenue' => (int) $row['revenueCents'] / 100,
                'cost' => (float) $row['cost'],
            ];
        }

        // Marge théorique au coût moyen actuel, et marge réellement réalisée au coût figé à l'envoi (Q1).
        $dishRows = [];
        foreach ($this->dishes->findBy(['active' => true], ['name' => 'ASC']) as $dish) {
            $price = $dish->getPriceCents() / 100;
            $cost = $this->recipes->costOf($dish);
            $sold = $sales[$dish->getId()] ?? null;

            $dishRows[] = [
                'dish' => $dish,
                'price' => $price,
                'cost' => $cost,
                'margin' => null === $cost ? null : $price - $cost,
                'marginRate' => null === $cost ? null : ($price - $cost) / $price * 100,
                'sold' => $sold['quantity'] ?? 0,
                'realizedMargin' => null === $sold ? null : $sold['revenue'] - $sold['cost'],
                'available' => $this->recipes->isAvailable($dish),
            ];
        }

        // Les marges les plus faibles d'abord : ce sont celles que le gérant doit regarder ; « non calculable » à la fin.
        usort($dishRows, fn (array $a, array $b) => [null === $a['marginRate'], $a['marginRate']] <=> [null === $b['marginRate'], $b['marginRate']]);

        $revenue = array_sum(array_column($sales, 'revenue'));
        $realizedCost = array_sum(array_column($sales, 'cost'));

        return $this->render('dashboard/index.html.twig', [
            'periodDays' => self::PERIOD_DAYS,
            'since' => $since,
            'dishRows' => $dishRows,
            'bestSellers' => \array_slice(array_values($sales), 0, 5),
            'revenue' => $revenue,
            'realizedMargin' => $revenue - $realizedCost,
            'realizedMarginRate' => $revenue > 0 ? ($revenue - $realizedCost) / $revenue * 100 : null,
            'losses' => -$this->movements->lossValueSince($since),
            'restock' => $this->restock->suggest($this->ingredients->findAll()),
        ]);
    }
}
