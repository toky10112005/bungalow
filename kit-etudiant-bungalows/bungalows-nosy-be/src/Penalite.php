<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use LogicException;
use PDO;
use DomainException;
use Throwable;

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

    public static function enregistrerSiDisponible(
        PDO $db,
        int $idBungalow,
        string $nomClient,
        string $email,
        string $arrivee,
        string $depart,
        int $adultes,
        int $enfants,
        int $net,
        int $taxe,
        int $verse,
        string $creeLe
    ): ?int {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new LogicException('Cette opération transactionnelle nécessite SQLite.');
        }
        if ($db->inTransaction()) {
            throw new LogicException('Aucune transaction ne doit être ouverte avant cet appel.');
        }
        if (
            $idBungalow < 1
            || Dates::lire($arrivee) === null
            || Dates::lire($depart) === null
            || $depart <= $arrivee
            || Dates::lire($creeLe) === null
            || $adultes < 1
            || $enfants < 0
            || $net < 0
            || $taxe < 0
            || $verse < 0
        ) {
            throw new InvalidArgumentException('Les données de la réservation sont invalides.');
        }

        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;
        try {
            $disponibilite = $db->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM reservation
                     WHERE id_bungalow = :reservation_bungalow
                       AND statut = 'CONFIRMEE'
                       AND arrivee < :reservation_depart
                       AND depart > :reservation_arrivee)
                    +
                    (SELECT COUNT(*) FROM fermeture
                     WHERE id_bungalow = :fermeture_bungalow
                       AND debut < :fermeture_depart
                       AND fin > :fermeture_arrivee)"
            );
            $disponibilite->execute([
                'reservation_bungalow' => $idBungalow,
                'reservation_depart' => $depart,
                'reservation_arrivee' => $arrivee,
                'fermeture_bungalow' => $idBungalow,
                'fermeture_depart' => $depart,
                'fermeture_arrivee' => $arrivee,
            ]);

            if ((int) $disponibilite->fetchColumn() > 0) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return null;
            }

            $insertion = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $insertion->execute([
                'id_bungalow' => $idBungalow,
                'nom_client' => $nomClient,
                'email' => $email,
                'arrivee' => $arrivee,
                'depart' => $depart,
                'adultes' => $adultes,
                'enfants' => $enfants,
                'net' => $net,
                'taxe' => $taxe,
                'verse' => $verse,
                'cree_le' => $creeLe,
            ]);

            $idReservation = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $transactionOuverte = false;

            return $idReservation;
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }

    /**
     * @return array{penalite: int, remboursement: int, reste_du: int}
     */
    public static function annuler(PDO $db, int $idReservation, string $dateAnnulation): array
    {
        if ($idReservation < 1 || Dates::lire($dateAnnulation) === null) {
            throw new InvalidArgumentException('Le numéro de réservation ou la date d’annulation est invalide.');
        }
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new LogicException('Cette opération transactionnelle nécessite SQLite.');
        }
        if ($db->inTransaction()) {
            throw new LogicException('Aucune transaction ne doit être ouverte avant cet appel.');
        }

        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;
        try {
            $requete = $db->prepare(
                'SELECT arrivee, depart, net, verse, statut FROM reservation WHERE id = :id'
            );
            $requete->execute(['id' => $idReservation]);
            $reservation = $requete->fetch(PDO::FETCH_ASSOC);

            if ($reservation === false) {
                throw new DomainException('Réservation inconnue.');
            }
            if ($reservation['statut'] !== 'CONFIRMEE') {
                throw new DomainException('Cette réservation est déjà annulée.');
            }

            $depart = Dates::lire($reservation['depart']);
            if ($depart === null || Dates::lire($reservation['arrivee']) === null) {
                throw new DomainException('Les dates enregistrées pour cette réservation sont invalides.');
            }
            if (Dates::lire($dateAnnulation) >= $depart) {
                throw new DomainException('Une réservation ne peut pas être annulée le jour du départ ou après.');
            }

            $penalite = self::calculerPenalite(
                (int) $reservation['net'],
                $dateAnnulation,
                $reservation['arrivee']
            );
            $remboursement = self::calculerRemboursement((int) $reservation['verse'], $penalite);
            $resteDu = self::calculerResteDu((int) $reservation['verse'], $penalite);

            $miseAJour = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE',
                     penalite = :penalite,
                     remboursement = :remboursement,
                     annulee_le = :annulee_le
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $miseAJour->execute([
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'annulee_le' => $dateAnnulation,
                'id' => $idReservation,
            ]);

            if ($miseAJour->rowCount() !== 1) {
                throw new DomainException('La réservation n’a pas pu être annulée.');
            }

            $db->exec('COMMIT');
            $transactionOuverte = false;

            return [
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'reste_du' => $resteDu,
            ];
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }
}
