<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

// Enchaine les controles d'une demande de séjour et renvoie la liste des refus
final class Controle
{
    public static function bungalow(PDO $db, int $id): ?array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $requete->execute([$id]);

        return $requete->fetch() ?: null;
    }

    /** @return string[] */
    public static function erreurs(PDO $db, array $demande, string $jour): array
    {
        $bungalow = self::bungalow($db, $demande['id_bungalow']);

        $erreurs = Validation::verifier($demande, $bungalow, $jour);
        if ($erreurs !== []) {
            return $erreurs;
        }

        // R7 : séjour minimal
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $minimum = Tarif::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = "Séjour minimal de $minimum nuits pour ces dates.";
        }

        // R2 : disponibilité (les deux refus peuvent s'afficher ensemble)
        $disponibilite = new Disponibilite($db);
        if (!$disponibilite->estLibre($demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $erreurs[] = 'Bungalow indisponible : déjà réservé ou fermé sur ces dates.';
        }

        return $erreurs;
    }
}