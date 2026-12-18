<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Disponibilité d'un bungalow : réservations confirmées et fermetures. */
final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Vrai si aucune nuit du séjour n'est prise.
     * $ignorer : numéro d'une réservation à ne pas compter (utile pour modifier un séjour).
     */
    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        return $this->compterConflits($idBungalow, $arrivee, $depart, $ignorer) === 0;
    }

    public function compterConflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int
    {
        $ignorer ??= 0; // les numéros de réservation commencent à 1

        $sql = "SELECT
                  (SELECT COUNT(*) FROM reservation
                    WHERE id_bungalow = ? AND statut = 'CONFIRMEE'
                      AND arrivee < ? AND depart > ?
                      AND (? = 0 OR id <> ?))
                  +
                  (SELECT COUNT(*) FROM fermeture
                    WHERE id_bungalow = ? AND debut < ? AND fin > ?)";

        $requete = $this->db->prepare($sql);
        $requete->execute([$idBungalow, $depart, $arrivee, $ignorer, $ignorer, $idBungalow, $depart, $arrivee]);

        return (int) $requete->fetchColumn();
    }
}