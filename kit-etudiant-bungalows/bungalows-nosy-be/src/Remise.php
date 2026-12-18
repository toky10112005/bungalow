<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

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
    * retourne le type de longue dureee  si longue duree , null si pas longue duree
    */
    public function estLongueDuree($reservation){

    }


}
