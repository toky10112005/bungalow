<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public static function VerifieDate(string $arrivee, string $depart, string $jour): bool
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateDuJour = Dates::lire($jour);

        return $dateArrivee !== null
            && $dateDepart !== null
            && $dateDuJour !== null
            && $dateArrivee >= $dateDuJour
            && $dateDepart > $dateArrivee;
    }

    public static function VerifieCapacite(PDO $db, int $idBungalow, int $adultes, int $enfants): bool
    {
        if ($adultes < 0 || $enfants < 0) {
            return false;
        }

        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $idBungalow]);
        $capacite = $requete->fetchColumn();

        if ($capacite === false) {
            return false;
        }

        $placesEnfants = intdiv($enfants, 2) + ($enfants % 2);

        return $adultes <= (int) $capacite
            && $placesEnfants <= (int) $capacite - $adultes;
    }

    public static function VerifieAdulte(int $adultes,string $depart, string $arrivee):bool{
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($adultes < 1 || $dateArrivee === null || $dateDepart === null || $dateDepart <= $dateArrivee) {
            return false;
        }

        $nuits = (int) $dateArrivee->diff($dateDepart)->format('%a');
        return $nuits <= 30;
    }

    public static function estValide(PDO $db, int $idBungalow, string $arrivee, 
    string $depart,string $jour ,int $enfants, int $adultes): bool
    {
        return self::VerifieDate($arrivee, $depart, $jour)
            && self::VerifieCapacite($db, $idBungalow, $adultes, $enfants)
            && self::VerifieAdulte($adultes, $depart, $arrivee);
    }
}