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

        $pourcentageSaison = self::diviserSaison($date);
        $pourcentageWeekEnd = self::WeekEnd($date);

        return intdiv($montant * $pourcentageSaison * $pourcentageWeekEnd + 5000, 10000);
    }

    public static function WeekEnd(string $date): int
    {
        return self::estWeekEnd($date) ? 120 : 100;
    }

    public static function estWeekEnd(string $date): bool
    {
        $nuit = Dates::lire($date);
        if ($nuit === null) {
            throw new InvalidArgumentException('La date de la nuit est invalide.');
        }

        return in_array($nuit->format('N'), ['5', '6'], true);
    }

    public static function sejourMinimal(string $arrivee, string $depart): int
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null || $dateDepart <= $dateArrivee) {
            throw new InvalidArgumentException('Les dates du séjour sont invalides.');
        }

        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $jourAnnee = substr($nuit, 5);
            if ($jourAnnee >= '12-24' || $jourAnnee <= '01-01') {
                return 5;
            }

            if (self::diviserSaison($nuit) === 150) {
                $minimum = 3;
            }
        }

        return $minimum;
    }
}