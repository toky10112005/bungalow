<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Penalite
{
    public static function pourcentage(string $dateAnnulation, string $arrivee): int
    {
        if (Dates::lire($dateAnnulation) === null || Dates::lire($arrivee) === null) {
            throw new InvalidArgumentException('La date d’annulation ou la date d’arrivée est invalide.');
        }

        $joursAvantArrivee = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = Sejour::diviserSaison($arrivee) === 150;

        if ($hauteSaison) {
            return match (true) {
                $joursAvantArrivee >= 28 => 0,
                $joursAvantArrivee >= 14 => 30,
                $joursAvantArrivee >= 4 => 70,
                default => 100,
            };
        }

        return match (true) {
            $joursAvantArrivee >= 14 => 0,
            $joursAvantArrivee >= 7 => 30,
            $joursAvantArrivee >= 2 => 70,
            default => 100,
        };
    }

    public static function calculerPenalite(int $net, string $dateAnnulation, string $arrivee): int
    {
        if ($net < 0) {
            throw new InvalidArgumentException('Le net ne peut pas être négatif.');
        }

        $pourcentage = self::pourcentage($dateAnnulation, $arrivee);

        return intdiv($net * $pourcentage + 50, 100);
    }

    public static function calculerRemboursement(int $verse, int $penalite): int
    {
        if ($verse < 0 || $penalite < 0) {
            throw new InvalidArgumentException('Le montant versé et la pénalité ne peuvent pas être négatifs.');
        }

        return max(0, $verse - $penalite);
    }

    public static function calculerResteDu(int $verse, int $penalite): int
    {
        if ($verse < 0 || $penalite < 0) {
            throw new InvalidArgumentException('Le montant versé et la pénalité ne peuvent pas être négatifs.');
        }

        return max(0, $penalite - $verse);
    }
}
