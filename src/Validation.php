<?php
declare(strict_types=1);

namespace Bungalows;

/** Contrôles de la demande : dates (R1), durée et adulte (R4), capacité (R3). */
final class Validation
{
    private const NUITS_MAX = 30;

    /** @return string[] liste des refus (vide si la demande est valide) */
    public static function verifier(array $demande, ?array $bungalow, string $jour): array
    {
        if ($bungalow === null) {
            return ["Ce bungalow n'existe pas."];
        }

        // Date invalide : ce refus s'affiche seul.
        if (Dates::lire($demande['arrivee']) === null
            || Dates::lire($demande['depart']) === null
            || Dates::lire($jour) === null) {
            return ['Date invalide : format AAAA-MM-JJ attendu, et la date doit exister.'];
        }

        $erreurs = [];

        // R1 : arrivée pas dans le passé, départ strictement après l'arrivée
        if ($demande['arrivee'] < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } elseif (Dates::ecartJours($demande['arrivee'], $demande['depart']) > self::NUITS_MAX) {
            // R4 : 30 nuits au plus
            $erreurs[] = 'Un séjour dure 30 nuits au plus.';
        }

        // R4 : au moins un adulte
        if ($demande['adultes'] < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($demande['enfants'] < 0) {
            $erreurs[] = 'Le nombre d\'enfants ne peut pas être négatif.';
        }

        // R3 : adultes + enfants/2 (arrondi au supérieur) <= capacité
        $places = $demande['adultes'] + intdiv(max(0, $demande['enfants']) + 1, 2);
        if ($places > $bungalow['capacite']) {
            $erreurs[] = "Capacité dépassée : $places places nécessaires pour {$bungalow['capacite']}.";
        }

        return $erreurs;
    }
}