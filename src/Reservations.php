<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Enregistrement d'une réservation, de façon sûre (R15). */
final class Reservations
{
    /**
     * Refait tous les contrôles et le devis, puis enregistre, le tout dans UNE transaction
     * verrouillée dès le début. Lance une PDOException si la base est occupée par quelqu'un d'autre.
     *
     * @return array{erreurs: string[], id: ?int, devis: ?array}
     */
    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        // IMMEDIATE : le verrou d'écriture est pris tout de suite, avant même de vérifier la disponibilité.
        $db->exec('BEGIN IMMEDIATE');
        $termine = false;

        try {
            $erreurs = Controle::erreurs($db, $demande, $jour);
            if ($erreurs !== []) {
                return ['erreurs' => $erreurs, 'id' => null, 'devis' => null];
            }

            $bungalow = Controle::bungalow($db, $demande['id_bungalow']);
            $devis = Tarif::calculer($db, $bungalow, $demande, $jour);

            $requete = $db->prepare(
                "INSERT INTO reservation
                   (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                    statut, net, taxe, verse, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'CONFIRMEE', ?, ?, ?, ?)"
            );
            $requete->execute([
                $demande['id_bungalow'], $demande['nom_client'], $demande['email'],
                $demande['arrivee'], $demande['depart'], $demande['adultes'], $demande['enfants'],
                $devis['net'], $devis['taxe'], $devis['acompte'], $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');
            $termine = true;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis];
        } finally {
            // Refus, erreur ou exception : la transaction est toujours fermée.
            if (!$termine) {
                $db->exec('ROLLBACK');
            }
        }
    }
}