<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite fournie aux étudiants. */
final class Disponibilite
{
    /**
     * @param array{bungalow_id: int, arrivee: string, depart: string} $reservationAfaire
     * @return array<int, array<string, mixed>>
     */
    public function getReservationsChevauchees(PDO $pdo, array $reservationAfaire): array
    {
        $arriveeDemandee = $reservationAfaire['arrivee'];
        $departDemandee  = $reservationAfaire['depart'];
        $bungalowId      = (int) $reservationAfaire['bungalow_id'];
        $periodesAvant = $this->getPeriodesAvantDate($pdo, $departDemandee, $bungalowId);
        $chevauchees = [];

        foreach ($periodesAvant as $periode) {
            if ($this->seChevauche($periode, $arriveeDemandee, $departDemandee)) {
                $chevauchees[] = $periode;
            }
        }

        return $chevauchees;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPeriodesAvantDate(PDO $pdo, string $date, int $bungalowId): array
    {
        $stmt = $pdo->prepare(
            "SELECT 'reservation' AS type, id, id_bungalow, arrivee, depart,
                    NULL AS debut, NULL AS fin
             FROM reservation
             WHERE id_bungalow = :reservation_bungalow
               AND arrivee < :reservation_date
               AND statut = 'CONFIRMEE'
             UNION ALL
             SELECT 'fermeture' AS type, id, id_bungalow, NULL AS arrivee, NULL AS depart,
                    debut, fin
             FROM fermeture
             WHERE id_bungalow = :fermeture_bungalow
               AND debut < :fermeture_date"
        );
        $stmt->execute([
            ':reservation_bungalow' => $bungalowId,
            ':reservation_date' => $date,
            ':fermeture_bungalow' => $bungalowId,
            ':fermeture_date' => $date,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{type?: string, arrivee?: string|null, depart?: string|null, debut?: string|null, fin?: string|null} $periode
     */
    public function seChevauche(array $periode, string $arriveeDemandee, string $departDemandee): bool
    {
        if (($periode['type'] ?? null) === 'fermeture') {
            $debut = $periode['debut'];
            $fin = $periode['fin'];
        } else {
            $debut = $periode['arrivee'];
            $fin = $periode['depart'];
        }

        return $debut < $departDemandee && $fin > $arriveeDemandee;
    }
}

