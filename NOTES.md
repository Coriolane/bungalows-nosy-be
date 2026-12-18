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

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour d'un départ (Ylang 16 → 18 janvier) | Accepté, comparaison avec `<` strict | `tests-niveau1.php`, cas « Arrivée le jour d'un départ » |
| 2 | R2 | Départ le jour du début d'une fermeture (Vanille 27 février → 1er mars) | Accepté | `tests-niveau1.php`, cas « Départ le jour de la fermeture » |
| 3 | R3 | 2 adultes et 4 enfants dans Vanille (4 places pile) | Accepté | `tests-niveau1.php`, cas « Vanille 2+4 » |
| 4 | R1 | 30 février | Seul le refus « Date invalide » s'affiche | `tests-niveau1.php`, cas « Date invalide » |
| 5 | R4 | 0 adulte et 1 enfant | Refus : au moins un adulte | `tests-niveau1.php`, cas « Vanille 0 adulte » |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Deux séjours se chevauchent si arrivée1 < départ2 ET arrivée2 < départ1. Le `<` strict est voulu : un départ et une arrivée le même jour ne se chevauchent pas, car le jour du départ n'est pas une nuit.
2. Un client peut partir le matin d'un jour et le suivant arriver l'après-midi du même jour : le bungalow est libre entre les deux. Refuser cette arrivée ferait perdre une nuit vendue.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.