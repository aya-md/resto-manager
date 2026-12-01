<?php

namespace App\DataFixtures;

/**
 * Données de démonstration, partie 2 : préparations de base, plats et menus (R8).
 * Chaque ligne : [ingrédient ou préparation, quantité, unité]. L'eau du robinet n'est pas suivie.
 */
final class DemoRecipes
{
    /** nom => [rendement, unité du rendement, lignes] */
    public const PREPARATIONS = [
        'Sauce tomate' => [2, 'l', [
            ['Tomate', 1.5, 'kg'], ['Oignon', 200, 'g'], ['Ail', 20, 'g'], ['Huile d\'olive', 50, 'ml'], ['Sel', 10, 'g'],
        ]],
        'Pâte à pizza' => [1000, 'g', [
            ['Farine', 600, 'g'], ['Huile d\'olive', 30, 'ml'], ['Levure boulangère', 10, 'g'], ['Sel', 12, 'g'],
        ]],
        'Pâte brisée' => [500, 'g', [
            ['Farine', 250, 'g'], ['Beurre', 125, 'g'], ['Œufs', 1, 'piece'], ['Sucre', 30, 'g'], ['Sel', 2, 'g'],
        ]],
        'Fond de volaille' => [3, 'l', [
            ['Poulet fermier', 1, 'kg'], ['Oignon', 200, 'g'], ['Carotte', 200, 'g'], ['Sel', 10, 'g'],
        ]],
        'Chermoula' => [500, 'g', [
            ['Coriandre', 100, 'g'], ['Persil', 100, 'g'], ['Ail', 30, 'g'], ['Cumin', 10, 'g'], ['Paprika', 10, 'g'],
            ['Citron', 2, 'piece'], ['Huile d\'olive', 150, 'ml'], ['Sel', 10, 'g'],
        ]],
    ];

    /** nom => [catégorie, prix en centimes, popularité (pour l'historique), lignes pour une portion] */
    public const DISHES = [
        // Entrées
        'Salade marocaine' => ['starter', 3500, 5, [
            ['Tomate', 150, 'g'], ['Concombre', 80, 'g'], ['Poivron', 40, 'g'], ['Laitue', 30, 'g'], ['Oignon', 30, 'g'],
            ['Persil', 5, 'g'], ['Huile d\'olive', 10, 'ml'], ['Citron', 0.25, 'piece'], ['Sel', 2, 'g'],
        ]],
        'Harira' => ['starter', 3000, 6, [
            ['Lentilles', 30, 'g'], ['Pois chiches', 30, 'g'], ['Viande hachée de bœuf', 30, 'g'], ['Sauce tomate', 10, 'cl'],
            ['Fond de volaille', 20, 'cl'], ['Farine', 10, 'g'], ['Coriandre', 5, 'g'], ['Persil', 5, 'g'],
        ]],
        'Briouates au poulet' => ['starter', 4000, 3, [
            ['Feuilles de brick', 3, 'piece'], ['Poulet fermier', 80, 'g'], ['Chermoula', 20, 'g'], ['Huile de tournesol', 30, 'ml'],
        ]],
        'Zaalouk' => ['starter', 3000, 3, [
            ['Aubergine', 200, 'g'], ['Tomate', 100, 'g'], ['Ail', 5, 'g'], ['Chermoula', 15, 'g'], ['Huile d\'olive', 15, 'ml'],
        ]],
        'Soupe de poisson' => ['starter', 4500, 2, [
            ['Sardine', 120, 'g'], ['Poisson blanc (filet)', 50, 'g'], ['Pomme de terre', 50, 'g'], ['Sauce tomate', 15, 'cl'], ['Chermoula', 15, 'g'],
        ]],
        // Plats
        'Tajine de poulet au citron confit' => ['main', 9500, 7, [
            ['Poulet fermier', 300, 'g'], ['Citron confit', 0.5, 'piece'], ['Olives vertes', 40, 'g'], ['Oignon', 80, 'g'],
            ['Gingembre moulu', 1, 'g'], ['Safran (pistils)', 0.05, 'g'], ['Coriandre', 5, 'g'], ['Huile d\'olive', 15, 'ml'],
        ]],
        'Tajine de kefta aux œufs' => ['main', 8500, 5, [
            ['Viande hachée de bœuf', 200, 'g'], ['Sauce tomate', 15, 'cl'], ['Œufs', 2, 'piece'], ['Cumin', 2, 'g'], ['Persil', 5, 'g'],
        ]],
        'Couscous aux sept légumes' => ['main', 9000, 6, [
            ['Semoule de couscous', 150, 'g'], ['Agneau', 150, 'g'], ['Carotte', 80, 'g'], ['Courgette', 80, 'g'], ['Navet', 60, 'g'],
            ['Pois chiches', 30, 'g'], ['Oignon', 50, 'g'], ['Ras el hanout', 3, 'g'], ['Fond de volaille', 25, 'cl'], ['Beurre', 10, 'g'],
        ]],
        'Pastilla au poulet' => ['main', 11000, 3, [
            ['Feuilles de brick', 4, 'piece'], ['Poulet fermier', 200, 'g'], ['Amandes', 40, 'g'], ['Œufs', 1, 'piece'],
            ['Oignon', 60, 'g'], ['Cannelle', 2, 'g'], ['Sucre', 15, 'g'], ['Beurre', 20, 'g'],
        ]],
        'Poisson grillé à la chermoula' => ['main', 12000, 3, [
            ['Poisson blanc (filet)', 250, 'g'], ['Chermoula', 40, 'g'], ['Pomme de terre', 200, 'g'], ['Citron', 0.5, 'piece'],
        ]],
        'Pizza margherita' => ['main', 7500, 5, [
            ['Pâte à pizza', 250, 'g'], ['Sauce tomate', 10, 'cl'], ['Mozzarella', 100, 'g'], ['Huile d\'olive', 5, 'ml'],
        ]],
        'Spaghetti bolognaise' => ['main', 8000, 4, [
            ['Spaghetti', 120, 'g'], ['Viande hachée de bœuf', 120, 'g'], ['Sauce tomate', 15, 'cl'], ['Oignon', 30, 'g'],
        ]],
        // Desserts
        'Tarte au citron' => ['dessert', 4500, 4, [
            ['Pâte brisée', 100, 'g'], ['Citron', 1, 'piece'], ['Œufs', 1, 'piece'], ['Sucre', 40, 'g'], ['Beurre', 20, 'g'],
        ]],
        'Crème brûlée' => ['dessert', 4000, 4, [
            ['Crème fraîche', 120, 'ml'], ['Lait', 30, 'ml'], ['Œufs', 2, 'piece'], ['Sucre', 35, 'g'],
        ]],
        'Salade d\'orange à la cannelle' => ['dessert', 3000, 3, [
            ['Orange', 2, 'piece'], ['Cannelle', 1, 'g'], ['Sucre', 5, 'g'], ['Menthe fraîche', 2, 'g'],
        ]],
        'Msemen au miel' => ['dessert', 3000, 3, [
            ['Farine', 80, 'g'], ['Semoule de couscous', 20, 'g'], ['Beurre', 15, 'g'], ['Miel', 30, 'g'], ['Huile de tournesol', 10, 'ml'],
        ]],
        // Boissons
        'Thé à la menthe' => ['drink', 1500, 8, [
            ['Thé vert', 5, 'g'], ['Menthe fraîche', 10, 'g'], ['Sucre', 20, 'g'],
        ]],
        'Jus d\'orange pressé' => ['drink', 2000, 5, [
            ['Orange', 3, 'piece'],
        ]],
        'Eau minérale 50 cl' => ['drink', 1000, 4, [
            ['Eau minérale (50 cl)', 1, 'piece'],
        ]],
        'Café' => ['drink', 1500, 5, [
            ['Café en grains', 8, 'g'], ['Sucre', 5, 'g'],
        ]],
    ];

    /** nom => [prix en centimes, plats proposés] */
    public const SET_MENUS = [
        'Menu du jour' => [12000, [
            'Salade marocaine', 'Harira',
            'Tajine de kefta aux œufs', 'Spaghetti bolognaise', 'Pizza margherita',
            'Salade d\'orange à la cannelle', 'Crème brûlée',
        ]],
        'Menu découverte' => [18000, [
            'Briouates au poulet', 'Zaalouk',
            'Tajine de poulet au citron confit', 'Couscous aux sept légumes', 'Pastilla au poulet',
            'Tarte au citron', 'Msemen au miel',
            'Thé à la menthe',
        ]],
    ];
}
