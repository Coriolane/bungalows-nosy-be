<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Annulation d'une réservation : pénalité (R13) et seuils doublés en haute saison (R14). */
final class Annulation
{
    /** Pourcentage de pénalité selon le nombre de jours avant l'arrivée. */
    public static function pourcentage(string $arrivee, string $jourAnnulation): int
    {
        $jours = Dates::ecartJours($jourAnnulation, $arrivee);
        $facteur = Saison::estHaute($arrivee) ? 2 : 1; // R14 : seule la nuit d'arrivée compte

        if ($jours >= 14 * $facteur) {
            return 0;
        }
        if ($jours >= 7 * $facteur) {
            return 30;
        }
        if ($jours >= 2 * $facteur) {
            return 70;
        }
        return 100;
    }

    /**
     * @return array{erreurs: string[], pourcentage?: int, penalite?: int, remboursement?: int, reste_du?: int}
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ["Date d'annulation invalide."]];
        }

        $requete = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $requete->execute([$id]);
        $reservation = $requete->fetch();

        if (!$reservation) {
            return ['erreurs' => ['Réservation inconnue.']];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreurs' => ['Réservation déjà annulée.']];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreurs' => ['Séjour terminé : annulation impossible.']];
        }

        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];
        $pourcentage = self::pourcentage($reservation['arrivee'], $jour);
        $penalite = intdiv($net * $pourcentage + 50, 100); // arrondi : 0,5 vers le haut
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        // Suppression logique : la ligne reste. La condition sur le statut évite une double annulation.
        $mise = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ? AND statut = 'CONFIRMEE'"
        );
        $mise->execute([$penalite, $remboursement, $jour, $id]);
        if ($mise->rowCount() !== 1) {
            return ['erreurs' => ['Réservation déjà annulée.']];
        }

        return [
            'erreurs' => [],
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}