<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Dates;

/** Connexion SQLite fournie aux étudiants. */
final class Remise
{
    /**
     * Calcule le montant de la remise en ariary, ou zéro si aucune remise ne s'applique.
     *
     * @param array{arrivee: string, depart: string, nom_client: string, jour: string, sous_total: int} $reservation
     */
    public function appliquerRemise(PDO $pdo, array $reservation): int
    {
        $remise = $this->getRemise($pdo, $reservation);

        if ($remise === null) {
            return 0;
        }

        return intdiv($reservation['sous_total'] * $remise['pourcentage'] + 50, 100);
    }

    /**
     * Retourne le type et le pourcentage de la remise applicable, ou null.
     *
     * @param array{arrivee: string, depart: string, nom_client: string, jour: string, sous_total: int} $reservation
     * @return array{type: string, pourcentage: int}|null
     */
    public function getRemise(PDO $pdo, array $reservation): ?array
    {
        $pourcentageLongueDuree = $this->getRemisePourDuree($reservation);
        $pourcentageFidelite = $this->remiseFidelite($pdo, $reservation);

        if ($pourcentageLongueDuree !== null
            && ($pourcentageFidelite === null || $pourcentageLongueDuree >= $pourcentageFidelite)
        ) {
            return [
                'type' => 'longue durée',
                'pourcentage' => $pourcentageLongueDuree,
            ];
        }

        if ($pourcentageFidelite !== null) {
            return [
                'type' => 'fidélité',
                'pourcentage' => $pourcentageFidelite,
            ];
        }

        return null;
    }

    /**
     * Retourne le montant de remise longue durée en ariary, ou null si le seuil n'est pas atteint.
     *
     * @param array{arrivee: string, depart: string, sous_total: int} $reservation
     */
    public function remiseLongueDuree(array $reservation): ?int
    {
        $pourcentage = $this->getRemisePourDuree($reservation);
        if ($pourcentage === null) {
            return null;
        }

        return intdiv($reservation['sous_total'] * $pourcentage + 50, 100);
    }

    /**
     * Retourne le pourcentage de fidélité du client, hors haute saison.
     *
     * @param array{nom_client: string, arrivee: string, depart: string, jour: string} $reservation
     */
    public function remiseFidelite(PDO $pdo, array $reservation): ?int
    {
        foreach (Dates::nuits($reservation['arrivee'], $reservation['depart']) as $nuit) {
            if (Sejour::diviserSaison($nuit) === 150) {
                return null;
            }
        }

        return $this->estFidele($pdo, $reservation['nom_client'], $reservation['jour']);
    }

    /**
     * Retourne le pourcentage de fidélité des séjours terminés à la date donnée.
     * @param PDO $pdo Connexion à la base de réservations.
     */
    public function estFidele(PDO $pdo, string $nomclient, string $jour): ?int
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(nom_client)) = LOWER(TRIM(:nom_client))"
        );
        $stmt->execute([
            ':jour' => $jour,
            ':nom_client' => $nomclient,
        ]);
        $sejoursTermines = (int) $stmt->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }

        if ($sejoursTermines >= 2) {
            return 5;
        }

        return null;
    }

    /**
     * @param array{arrivee: string, depart: string} $reservation
     * @return int|null Pourcentage de remise applicable, ou null.
     */
    public function getRemisePourDuree(array $reservation): ?int
    {
        $nuits = Dates::ecartJours($reservation['arrivee'], $reservation['depart']);

        if ($nuits >= 14) {
            return 15;
        }

        if ($nuits >= 7) {
            return 10;
        }

        return null;
    }


}
