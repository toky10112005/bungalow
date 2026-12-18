<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Dates;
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

        $reservationsAvant = $this->getReservationsAvantDate($pdo, $departDemandee, $bungalowId);
        $chevauchees = [];

        foreach ($reservationsAvant as $resa) {
            if ($this->seChevauche($resa, $arriveeDemandee, $departDemandee)) {
                $chevauchees[] = $resa;
            }
        }

        return $chevauchees;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getReservationsAvantDate(PDO $pdo, string $date, int $bungalowId): array
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM reservations
             WHERE bungalow_id = :bungalow_id
               AND arrivee < :date
               AND statut = 'CONFIRMEE'"
        );
        $stmt->execute([
            ':bungalow_id' => $bungalowId,
            ':date'        => $date,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{arrivee: string, depart: string} $reservation
     */
    public function seChevauche(array $reservation, string $arriveeDemandee, string $departDemandee): bool
    {
        return $reservation['arrivee'] < $departDemandee
            && $reservation['depart'] > $arriveeDemandee;
    }
}

