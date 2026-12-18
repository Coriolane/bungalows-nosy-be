<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Enchaîne les contrôles d'une demande de séjour et renvoie la liste des refus. */
final class Controle
{
    /** @return string[] */
    public static function erreurs(PDO $db, array $demande, string $jour): array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $requete->execute([$demande['id_bungalow']]);
        $bungalow = $requete->fetch() ?: null;

        $erreurs = Validation::verifier($demande, $bungalow, $jour);
        if ($erreurs !== []) {
            return $erreurs;
        }

        // Niveau 2 : le contrôle du séjour minimal (R7) viendra ici.

        $disponibilite = new Disponibilite($db);
        if (!$disponibilite->estLibre($demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $erreurs[] = 'Bungalow indisponible : déjà réservé ou fermé sur ces dates.';
        }

        return $erreurs;
    }
}