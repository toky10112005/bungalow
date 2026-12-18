<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Dates;

/** Connexion SQLite fournie aux étudiants. */
final class Remise
{
    /**
     * applique la remise correspondante a la reservation et ne fait rien si non remisable
     */
    public function appliquerRemise($reservation){

    } 

/**
 * retourne la remise applicable a la reservation et null au cas ou non-remisable
 */
    public function getRemise($reservation){

    }

  /**
   * applique la remise de longue duree
   */
    public function remiseLongueDuree($reservation){

    }

    /**
     * applique la remise de fidelite
     */
    public function remiseFidelite($reservation){

    }

    /**
     * retourne si client fidele
     */
    public function estFidele($nomclient){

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
