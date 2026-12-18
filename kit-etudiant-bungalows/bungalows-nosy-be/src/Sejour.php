<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Sejour
{
    public static function diviserSaison(string $date): int
    {
        $nuit = Dates::lire($date);
        if ($nuit === null) {
            throw new InvalidArgumentException('La date de la nuit est invalide.');
        }

        $jourAnnee = $nuit->format('m-d');

        if (
            ($jourAnnee >= '07-15' && $jourAnnee <= '09-15')
            || $jourAnnee >= '12-15'
            || $jourAnnee <= '01-05'
        ) {
            return 150;
        }

        if (
            ($jourAnnee >= '05-01' && $jourAnnee <= '07-14')
            || ($jourAnnee >= '09-16' && $jourAnnee <= '11-30')
        ) {
            return 120;
        }

        return 100;
    }

    public static function calculeAvecPourcentage(int $montant, string $date): int
    {
        if ($montant < 0) {
            throw new InvalidArgumentException('Le montant ne peut pas être négatif.');
        }

        $pourcentage = self::diviserSaison($date);

        return intdiv($montant * $pourcentage + 50, 100);
    }
}