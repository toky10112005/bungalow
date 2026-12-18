# Journal d'usage de l'IA individuel

**Nom et prénom :** RAHARISON Ny Avo Andrianina
**Numéro étudiant :** ETU3950
**Binôme avec :** RAKOTOMANGA Antenaina (ETU4307)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 13h30 | Assistant Copilor | Chevauchement avec une fermeture | Modifiee  | modification de la methode `getPeriodesAvantDate` au lieu de `getReservationsChevauchees` | jeu d'essai sur les fermetures  2/2 | `d8c3d28` |
| 2 | | | | | | | |
| 3 | | | | | | | |
| 1 | 13h51 | Copilot | Vérifier les chevauchements de réservations et fermetures depuis `POST /devis` | Modifiée selon la précision de vérifier seulement la disponibilité sur les dates | Requête de disponibilité et intégration à la route du devis | Cas occupé et dates adjacentes vérifiés | `d8c3d28` |
| 2 | 15h13 | Copilot | Récupérer depuis dev la classe nécessaire à la haute saison | Gardée : intégration de dev, classe `Sejour` utilisée | Intégration de `Sejour.php` avant les changements de remise |  branche propre après intégration | `695df6e` |
| 4 | 15h43 | Copilot  | Identifier le client fidèle par courriel et afficher le devis avec sa remise | Corrigée : comparaison par courriel normalisé plutôt que par nom | Calcul des lignes du devis et affichage du type, taux et montant de remise | `POST /devis` : fidélité 8 %, remise 28 800 Ar; longue durée 10 %, 88 800 Ar | `bbd6688`, `d63f07f` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
