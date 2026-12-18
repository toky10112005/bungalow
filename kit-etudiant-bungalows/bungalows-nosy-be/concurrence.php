<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Penalite;

function ouvrirConnexion(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');

    return $db;
}

/**
 * @return array{id_bungalow: int, nom_client: string, email: string, arrivee: string,
 * depart: string, adultes: int, enfants: int, net: int, taxe: int, verse: int, cree_le: string}
 */
function donneesReservation(string $nom): array
{
    return [
        'id_bungalow' => 1,
        'nom_client' => $nom,
        'email' => strtolower($nom) . '@exemple.mg',
        'arrivee' => '2027-03-10',
        'depart' => '2027-03-12',
        'adultes' => 2,
        'enfants' => 0,
        'net' => 100000,
        'taxe' => 0,
        'verse' => 30000,
        'cree_le' => '2026-12-18',
    ];
}

function verifierDisponible(PDO $db, int $idBungalow, string $arrivee, string $depart): bool
{
    $requete = $db->prepare(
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
    $requete->execute([
        'reservation_bungalow' => $idBungalow,
        'reservation_depart' => $depart,
        'reservation_arrivee' => $arrivee,
        'fermeture_bungalow' => $idBungalow,
        'fermeture_depart' => $depart,
        'fermeture_arrivee' => $arrivee,
    ]);

    return (int) $requete->fetchColumn() === 0;
}

function insererSansVerrou(PDO $db, array $reservation): void
{
    $requete = $db->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES
            (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
             'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
    );
    $requete->execute($reservation);
}

function exiger(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalow-concurrence-');
if ($chemin === false) {
    throw new RuntimeException('Impossible de créer la base SQLite temporaire.');
}

$db1 = null;
$db2 = null;
$transactionDb1Ouverte = false;

try {
    $db1 = ouvrirConnexion($chemin);
    $db1->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db1->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 100000)");
    $db2 = ouvrirConnexion($chemin);

    echo "1) Vérification puis insertion sans verrou\n";
    $reservationA = donneesReservation('ClientA');
    $reservationB = donneesReservation('ClientB');

    $disponibleA = verifierDisponible(
        $db1,
        $reservationA['id_bungalow'],
        $reservationA['arrivee'],
        $reservationA['depart']
    );
    $disponibleB = verifierDisponible(
        $db2,
        $reservationB['id_bungalow'],
        $reservationB['arrivee'],
        $reservationB['depart']
    );
    exiger($disponibleA && $disponibleB, 'Les deux vérifications indépendantes auraient dû réussir.');

    insererSansVerrou($db1, $reservationA);
    insererSansVerrou($db2, $reservationB);
    $nombre = (int) $db1->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    exiger($nombre === 2, 'Le scénario sans verrou n’a pas produit deux réservations.');
    echo "Les deux clients ont vérifié avant toute insertion; les deux réservations sont enregistrées.\n\n";

    $db1->exec('DELETE FROM reservation');
    echo "2) BEGIN IMMEDIATE et seconde demande pendant la transaction\n";

    $reservationA = donneesReservation('ClientA');
    $reservationB = donneesReservation('ClientB');
    $db1->exec('BEGIN IMMEDIATE');
    $transactionDb1Ouverte = true;
    exiger(
        verifierDisponible($db1, $reservationA['id_bungalow'], $reservationA['arrivee'], $reservationA['depart']),
        'La première demande aurait dû être disponible.'
    );
    insererSansVerrou($db1, $reservationA);

    $refuseeParVerrou = false;
    try {
        Penalite::enregistrerSiDisponible(
            $db2,
            $reservationB['id_bungalow'],
            $reservationB['nom_client'],
            $reservationB['email'],
            $reservationB['arrivee'],
            $reservationB['depart'],
            $reservationB['adultes'],
            $reservationB['enfants'],
            $reservationB['net'],
            $reservationB['taxe'],
            $reservationB['verse'],
            $reservationB['cree_le']
        );
    } catch (PDOException) {
        $refuseeParVerrou = true;
    }
    exiger($refuseeParVerrou, 'La seconde connexion aurait dû être bloquée par le verrou SQLite.');
    echo "La seconde connexion est refusée tant que la première transaction détient le verrou.\n";

    $db1->exec('COMMIT');
    $transactionDb1Ouverte = false;
    $idSecondeTentative = Penalite::enregistrerSiDisponible(
        $db2,
        $reservationB['id_bungalow'],
        $reservationB['nom_client'],
        $reservationB['email'],
        $reservationB['arrivee'],
        $reservationB['depart'],
        $reservationB['adultes'],
        $reservationB['enfants'],
        $reservationB['net'],
        $reservationB['taxe'],
        $reservationB['verse'],
        $reservationB['cree_le']
    );
    exiger($idSecondeTentative === null, 'La seconde réservation aurait dû être refusée après le commit.');
    $nombre = (int) $db1->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    exiger($nombre === 1, 'Le scénario verrouillé ne doit laisser qu’une réservation.');
    echo "Après le commit, la nouvelle vérification détecte le chevauchement; une seule réservation reste.\n";
    echo "\nDémonstration réussie.\n";
} finally {
    if ($transactionDb1Ouverte) {
        $db1->exec('ROLLBACK');
    }
    $db1 = null;
    $db2 = null;

    foreach ([$chemin, $chemin . '-journal', $chemin . '-wal', $chemin . '-shm'] as $fichierTemporaire) {
        if (is_file($fichierTemporaire)) {
            unlink($fichierTemporaire);
        }
    }
}
