<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;

final class Taxe
{
    private const MONTANT_PAR_ADULTE_PAR_NUIT = 2000;
    private const MAX_NUITS_TAXABLES = 7;

    /**
     * Calcule la taxe de séjour : 2 000 Ar par adulte pour les sept premières nuits.
     *
     * @param array{arrivee: string, depart: string, adultes: int} $reservation
     */
    public function calculerTaxe(array $reservation): int
    {
        $nuits = Dates::ecartJours($reservation['arrivee'], $reservation['depart']);
        $nuitsTaxables = min($nuits, self::MAX_NUITS_TAXABLES);

        return self::MONTANT_PAR_ADULTE_PAR_NUIT * $reservation['adultes'] * $nuitsTaxables;
    }
}