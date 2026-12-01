<?php

namespace App\DataFixtures;

/**
 * Données de démonstration, partie 1 : fournisseurs et ingrédients (R8).
 * Restaurant marocain-méditerranéen de 60 couverts à Agadir.
 */
final class DemoCatalog
{
    /** clé => [nom, e-mail, téléphone] */
    public const SUPPLIERS = [
        'market' => ['Marché de gros d\'Inezgane', 'commandes@marche-inezgane.test', '0528 00 11 22'],
        'butcher' => ['Boucherie Atlas', 'contact@boucherie-atlas.test', '0528 00 33 44'],
        'fish' => ['Poissonnerie du port d\'Agadir', 'port@poissonnerie-agadir.test', '0528 00 55 66'],
        'grocery' => ['Grossiste Souss Épicerie', 'ventes@souss-epicerie.test', '0528 00 77 88'],
    ];

    /**
     * nom => [unité de base, fournisseur, seuil (unité de base), unité d'achat, prix en centimes
     *         par unité d'achat, quantité du 1er achat, quantité du réassort à J-7 (0 = aucun)]
     */
    public const INGREDIENTS = [
        // Fruits et légumes
        'Tomate' => ['g', 'market', 3000, 'kg', 800, 30, 15],
        'Oignon' => ['g', 'market', 2000, 'kg', 500, 20, 10],
        'Ail' => ['g', 'market', 200, 'kg', 3000, 2, 1],
        'Pomme de terre' => ['g', 'market', 2000, 'kg', 600, 15, 8],
        'Carotte' => ['g', 'market', 1500, 'kg', 600, 10, 5],
        'Courgette' => ['g', 'market', 1000, 'kg', 800, 8, 4],
        'Navet' => ['g', 'market', 800, 'kg', 700, 5, 3],
        'Aubergine' => ['g', 'market', 1000, 'kg', 900, 10, 5],
        'Poivron' => ['g', 'market', 800, 'kg', 1200, 5, 3],
        'Concombre' => ['g', 'market', 500, 'kg', 700, 6, 3],
        'Laitue' => ['g', 'market', 500, 'kg', 1500, 3, 2],
        'Citron' => ['piece', 'market', 15, 'piece', 150, 80, 40],
        'Orange' => ['piece', 'market', 15, 'piece', 200, 120, 60],
        'Persil' => ['g', 'market', 150, 'kg', 2000, 1.5, 1],
        'Coriandre' => ['g', 'market', 150, 'kg', 2000, 1.5, 1],
        'Menthe fraîche' => ['g', 'market', 200, 'kg', 4000, 1.5, 0.5],
        'Olives vertes' => ['g', 'market', 400, 'kg', 3500, 3, 0],
        'Citron confit' => ['piece', 'market', 8, 'piece', 300, 20, 0],
        // Viandes et volailles
        'Poulet fermier' => ['g', 'butcher', 3000, 'kg', 4500, 15, 8],
        'Viande hachée de bœuf' => ['g', 'butcher', 1500, 'kg', 9000, 10, 5],
        'Agneau' => ['g', 'butcher', 1000, 'kg', 11000, 6, 3],
        // Poissons
        'Poisson blanc (filet)' => ['g', 'fish', 1000, 'kg', 12000, 8, 0],
        'Sardine' => ['g', 'fish', 800, 'kg', 2500, 5, 0],
        // Épicerie, crèmerie, boissons
        'Farine' => ['g', 'grocery', 3000, 'kg', 700, 25, 0],
        'Semoule de couscous' => ['g', 'grocery', 2000, 'kg', 1200, 15, 0],
        'Spaghetti' => ['g', 'grocery', 1500, 'kg', 1500, 10, 0],
        'Lentilles' => ['g', 'grocery', 800, 'kg', 1400, 5, 0],
        'Pois chiches' => ['g', 'grocery', 800, 'kg', 1600, 5, 0],
        'Riz' => ['g', 'grocery', 800, 'kg', 1300, 5, 0],
        'Huile d\'olive' => ['ml', 'grocery', 2000, 'l', 9000, 15, 0],
        'Huile de tournesol' => ['ml', 'grocery', 1500, 'l', 2000, 10, 0],
        'Beurre' => ['g', 'grocery', 800, 'kg', 9000, 6, 0],
        'Lait' => ['ml', 'grocery', 3000, 'l', 800, 20, 0],
        'Crème fraîche' => ['ml', 'grocery', 800, 'l', 4500, 6, 0],
        'Œufs' => ['piece', 'grocery', 30, 'piece', 150, 180, 0],
        'Sucre' => ['g', 'grocery', 1500, 'kg', 800, 12, 0],
        'Miel' => ['g', 'grocery', 400, 'kg', 12000, 3, 0],
        'Amandes' => ['g', 'grocery', 300, 'kg', 12000, 2, 0],
        'Cannelle' => ['g', 'grocery', 50, 'kg', 15000, 0.5, 0],
        'Cumin' => ['g', 'grocery', 50, 'kg', 10000, 0.5, 0],
        'Paprika' => ['g', 'grocery', 50, 'kg', 9000, 0.5, 0],
        'Gingembre moulu' => ['g', 'grocery', 30, 'kg', 12000, 0.3, 0],
        'Ras el hanout' => ['g', 'grocery', 50, 'kg', 14000, 0.5, 0],
        'Safran (pistils)' => ['g', 'grocery', 3, 'g', 3000, 10, 0],
        'Sel' => ['g', 'grocery', 500, 'kg', 300, 5, 0],
        'Levure boulangère' => ['g', 'grocery', 50, 'kg', 6000, 0.5, 0],
        'Mozzarella' => ['g', 'grocery', 1000, 'kg', 9000, 6, 0],
        'Feuilles de brick' => ['piece', 'grocery', 20, 'piece', 100, 150, 0],
        'Thé vert' => ['g', 'grocery', 300, 'kg', 12000, 2, 0],
        'Café en grains' => ['g', 'grocery', 400, 'kg', 18000, 3, 0],
        'Eau minérale (50 cl)' => ['piece', 'grocery', 24, 'piece', 400, 150, 0],
    ];
}
