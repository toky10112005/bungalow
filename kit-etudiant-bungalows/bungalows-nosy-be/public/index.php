<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Validation;
use Bungalows\Sejour;
use Bungalows\Remise;
use Bungalows\Taxe;
use Bungalows\Penalite;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /annuler/@id    annule une réservation
Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $estValide = Validation::estValide(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart'],
        $jour,
        $saisie['enfants'],
        $saisie['adultes']
    );

    $resultat = null;

    if (!$estValide) {
        $message = ['type' => 'erreur', 'texte' => 'La demande est invalide.'];
    } else {
        $sejourMinimalAutorise = Sejour::sejourMinimal($saisie['arrivee'], $saisie['depart']);
        $chevauchements = (new Disponibilite())->getReservationsChevauchees($db, [
            'bungalow_id' => $saisie['id_bungalow'],
            'arrivee' => $saisie['arrivee'],
            'depart' => $saisie['depart'],
        ]);

        if ($chevauchements !== []) {
            $message = ['type' => 'erreur', 'texte' => 'Le bungalow n’est pas disponible pour ces dates.'];
        } else {
            $stmt = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
            $stmt->execute([':id' => $saisie['id_bungalow']]);
            $prixBase = (int) $stmt->fetchColumn();

            $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $sousTotal = 0;
            foreach ($nuits as $nuit) {
                $sousTotal += Sejour::calculeAvecPourcentage($prixBase, $nuit);
            }

            $reservationDevis = [
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'email' => $saisie['email'],
                'jour' => $jour,
                'sous_total' => $sousTotal,
            ];
            $serviceRemise = new Remise();
            $remise = $serviceRemise->getRemise($db, $reservationDevis);
            $montantRemise = $remise === null
                ? 0
                : $serviceRemise->appliquerRemise($db, $reservationDevis);
            $taxeSejour = (new Taxe())->calculerTaxe([
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
            ]);

            $texteRemise = $remise === null
                ? 'Aucune (0 Ar)'
                : ucfirst($remise['type']) . ' (' . $remise['pourcentage'] . ' %) : '
                    . number_format($montantRemise, 0, ',', ' ') . ' Ar';
            $resultat = [
                'lignes' => [
                    ['Nombre de nuits', count($nuits) . ' nuits'],
                    ['Sous-total', $sousTotal],
                    ['Remise', $texteRemise],
                    ['Taxe de séjour (à payer sur place)', $taxeSejour],
                ],
            ];
            $message = ['type' => 'ok', 'texte' => 'Le bungalow est disponible pour ces dates.'];
        }
    }

    page(compact('saisie', 'jour', 'message', 'resultat'));
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();

    try {
        $montants = Penalite::annuler(Base::ouvrir(), (int) $id, $jour);
        $message = [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation annulée. Pénalité : %s Ar, remboursement : %s Ar, reste dû : %s Ar.',
                number_format($montants['penalite'], 0, ',', ' '),
                number_format($montants['remboursement'], 0, ',', ' '),
                number_format($montants['reste_du'], 0, ',', ' ')
            ),
        ];
    } catch (DomainException | InvalidArgumentException $erreur) {
        $message = ['type' => 'erreur', 'texte' => $erreur->getMessage()];
    }

    page(compact('jour', 'message'));
});

Flight::start();
