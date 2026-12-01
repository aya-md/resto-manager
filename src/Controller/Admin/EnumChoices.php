<?php

namespace App\Controller\Admin;

/**
 * Transforme des cas d'énumération en choix « libellé => cas » pour les champs EasyAdmin.
 */
final class EnumChoices
{
    /**
     * @param list<\BackedEnum> $cases cas ayant une méthode label()
     *
     * @return array<string, \BackedEnum>
     */
    public static function of(array $cases): array
    {
        $choices = [];
        foreach ($cases as $case) {
            $choices[$case->label()] = $case;
        }

        return $choices;
    }
}
