# Journal de bord individuel

**Nom et prénom :** ZAFISON Coriolane
**Numéro étudiant :** ETU3392
**Binôme avec :** N/A (travail en solo )

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h30 | 0 | Mise en place du projet et du dépôt | `1420a7f` | Page d'accueil affichée | Clone vide, puis copie du projet de départ |
| 2 | 18/12 12h00 | 0 | Ajout des journaux et des notes | `7348507` | | |
| 3 | 18/12 12h15 | 1 | Validation de la demande (R1, R3, R4) | `2abc374` | Ylang 2 / 1 : refus capacité | |
| 4 | 18/12 12h30 | 1 | Contrôle de disponibilité (R2) | `fd48cb2` | 15 essais du niveau 1 : tous OK (tests-niveau1.php) | |
| 5 | 18/12 12h41 | 1 | Classe Controle et route POST /devis | `dc3a321` | Ylang 2 / 1 affiché dans la page | |
| 6 | 18/12 12h47 | 1 | Capture d'un refus | `9b73585` | Capture de « Capacité dépassée » | |
| 7 | 18/12 13h00 | 1 | Script de tests du niveau 1 et notes | | 15 essais du niveau 1 : tous OK (tests-niveau1.php) | |
| 8 | 18/12 13h15 | 2 | Saisons (R5) | `f638dfd` | | |
| 9 | 18/12 14h15| 2 | Calcul du devis : prix, remises, taxe, acompte (R5 à R12) | `8760774` | Exemples A à H : tous OK (tests-niveau2.php) | |
| 10 | 18/12 14h30| 2 | Séjour minimal (R7) et affichage du devis |  `850074e` | 3 cas de séjour minimal OK | |
| 11 | 18/12 15h50| 3 | Annulation (R13, R14) | `3a87d42` | | |
| 12 | 18/12 16h00| 3 | Table de décision de l'annulation | `1144df2` | | |
| 13 | 18/12 16h15| 3 | Réservation protégée par transaction (R15) | `bbeeb01` | | |
| 14 | 18/12 16h20 | 3 | Routes POST /reserver et POST /annuler | `6e2707e` | Testé dans la page | |
| 15 | 18/12 16h30 | 3 | Preuve de concurrence (concurrence.php) | `9825ffc` | | |
| 16 | 18/12 16h37| 3 | Captures de la réservation et de l'annulation | `87d8b3d` | | |


## Relectures croisées

Travail en solo : je relis mon propre code à la fin de chaque niveau et je note une remarque.

| Niveau | Hash relu | Remarque faite à moi-même | Suite donnée (hash) |
|---|---|---|---|
| 1 | `HASH1` | Le refus « Bungalow indisponible » est le même pour une réservation et pour une fermeture : on ne dit pas laquelle bloque. Acceptable pour le TP. | Aucune modification |
| 2 | `d140b7b` | Le nombre de nuits est transmis en texte à la vue, sinon la page l'affiche en ariary (« 3 Ar »). | Aucune modification |
| 3 | `30c19a5` | L'annulation n'utilise pas BEGIN IMMEDIATE : elle est protégée par la condition `statut = 'CONFIRMEE'` dans l'UPDATE et le contrôle de `rowCount()`. | Aucune modification |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` |`162adbc` |
| 2 | `niveau-2` |`d140b7b`|
| 3 | `niveau-3` |`30c19a5`|
