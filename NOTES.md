# Notes du binôme

**Binôme :** Coriolane ZAFISON et  N/A (travail en solo)
**Groupe / classe :** P18A

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Coriolane | Coriolane |
| 2 | Coriolane | Coriolane |
| 3 | Coriolane | Coriolane |

## Architecture choisie

- `Validation` : contrôle de la demande (dates R1, durée et adulte R4, capacité R3).
- `Disponibilite` : requête SQL de chevauchement sur les réservations et les fermetures (R2).
- `Controle` : enchaîne les contrôles et renvoie la liste des refus.
- `Saison` : coefficient de saison d'une nuit (R5) et période de fin d'année (R7).
- `Tarif` : prix d'une nuit (R6), séjour minimal (R7), remises, taxe, acompte (R8 à R12).
- `Clients` : nombre de séjours terminés d'un client identifié par son courriel (R9).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour d'un départ (Ylang 16 → 18 janvier) | Accepté, comparaison avec `<` strict | `tests-niveau1.php`, cas « Arrivée le jour d'un départ » |
| 2 | R2 | Départ le jour du début d'une fermeture (Vanille 27 février → 1er mars) | Accepté | `tests-niveau1.php`, cas « Départ le jour de la fermeture » |
| 3 | R3 | 2 adultes et 4 enfants dans Vanille (4 places pile) | Accepté | `tests-niveau1.php`, cas « Vanille 2+4 » |
| 4 | R1 | 30 février | Seul le refus « Date invalide » s'affiche | `tests-niveau1.php`, cas « Date invalide » |
| 5 | R4 | 0 adulte et 1 enfant | Refus : au moins un adulte | `tests-niveau1.php`, cas « Vanille 0 adulte » |
| 6 | R7 | 14 → 16 juillet 2027 : la nuit du 15 est de haute saison | Séjour minimal de 3 nuits, donc refus | `tests-niveau2.php`, cas « 14 → 16 juillet » |
| 7 | R9 | Client fidèle (faly) en haute saison (exemple E) | Pas de remise de fidélité | `tests-niveau2.php`, exemple E |
| 8 | R11 | Séjour de 14 nuits | Taxe comptée sur 7 nuits seulement : 28 000 Ar | `tests-niveau2.php`, exemple F |
| 9 | R12 | Arrivée dans moins de 7 jours (exemple G) | Acompte = net entier | `tests-niveau2.php`, exemple G |

## Table de décision de l'annulation

| Palier | Jours, arrivée hors haute saison | Jours, arrivée en haute saison | Pénalité (sur le net) |
|---|---|---|---|
| 1 | 14 ou plus | 28 ou plus | 0 % |
| 2 | 7 à 13 | 14 à 27 | 30 % |
| 3 | 2 à 6 | 4 à 13 | 70 % |
| 4 | 0 ou 1, ou arrivée dépassée | 0 à 3, ou arrivée dépassée | 100 % |

Remboursement = max(0, versé − pénalité). Reste dû = max(0, pénalité − versé)

## Réponses aux questions

1. Deux séjours se chevauchent si arrivée1 < départ2 ET arrivée2 < départ1. Le `<` strict est voulu : un départ et une arrivée le même jour ne se chevauchent pas, car le jour du départ n'est pas une nuit.
2. Un client peut partir le matin d'un jour et le suivant arriver l'après-midi du même jour : le bungalow est libre entre les deux. Refuser cette arrivée ferait perdre une nuit vendue.
3. "non cumulable" (R10) : dans l'exemple C, la remise de fidelité de 8% existe maid on ne garde que la plus forte (10% pour longue durée)
   "non applicable" (R9) :dans l'exemple E, une nuit est de haute saison du coup la remise de fidélité n'existe pas.
4. Dans l'exemple F, la taxe est de 2000 ar et elle n'est comptee que sur les 7 premiers nuits (R11), meme pour un séjour de 14 nuits.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.