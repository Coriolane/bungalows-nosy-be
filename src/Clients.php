<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

// Historique  clients identifiés par leur courriel
final class Clients
{
    // R9 : séjours terminés = confirmés, avec un départ à la date du jour ou avant.
    public static function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $email = strtolower(trim($email));
        if ($email === '') {
            return 0; // un courriel vide n'identifie prsn
        }

        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = ? AND statut = 'CONFIRMEE' AND depart <= ?"
        );
        $requete->execute([$email, $jour]);

        return (int) $requete->fetchColumn();
    }
}