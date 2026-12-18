<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservations;

const ARRIVEE = '2027-04-10';
const DEPART = '2027-04-13';
const JOUR = '2026-12-18';

function ouvrir(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA busy_timeout = 0'); // ne pas attendre : on veut voir le refus tout de suite
    return $db;
}

function nouvelleBase(): string
{
    $fichier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'concurrence-' . uniqid() . '.sqlite';
    $db = ouvrir($fichier);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $fichier;
}

function inserer(PDO $db, string $nom): void
{
    $db->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                                  statut, net, taxe, verse, cree_le)
         VALUES (2, ?, '', ?, ?, 2, 0, 'CONFIRMEE', 540000, 12000, 162000, ?)"
    )->execute([$nom, ARRIVEE, DEPART, JOUR]);
}

function compter(PDO $db): int
{
    return (int) $db->query(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = 2 AND statut = 'CONFIRMEE' AND arrivee < '" . DEPART . "' AND depart > '" . ARRIVEE . "'"
    )->fetchColumn();
}

$demande = ['id_bungalow' => 2, 'nom_client' => 'Client B', 'email' => '',
            'arrivee' => ARRIVEE, 'depart' => DEPART, 'adultes' => 2, 'enfants' => 0];

// (a) Sans verrou : vérifier, puis insérer
echo "=== (a) Sans verrou ===\n";
$fichier = nouvelleBase();
$a = ouvrir($fichier);
$b = ouvrir($fichier);

$libreA = (new Disponibilite($a))->estLibre(2, ARRIVEE, DEPART);
$libreB = (new Disponibilite($b))->estLibre(2, ARRIVEE, DEPART); // A n'a encore rien écrit
echo 'Client A : bungalow libre ? ' . ($libreA ? 'oui' : 'non') . "\n";
echo 'Client B : bungalow libre ? ' . ($libreB ? 'oui' : 'non') . "\n";
if ($libreA) {
    inserer($a, 'Client A');
}
if ($libreB) {
    inserer($b, 'Client B');
}
echo 'Réservations confirmées sur ces dates : ' . compter($a) . " (devrait être 1)\n";
echo compter($a) > 1 ? "=> DOUBLE RÉSERVATION : le contrôle seul ne suffit pas.\n\n" : "=> pas de doublon cette fois.\n\n";
$a = $b = null;
@unlink($fichier);

// (b) Avec BEGIN IMMEDIATE
echo "=== (b) Avec transaction verrouillée (BEGIN IMMEDIATE) ===\n";
$fichier = nouvelleBase();
$a = ouvrir($fichier);
$b = ouvrir($fichier);

$a->exec('BEGIN IMMEDIATE'); // le client A commence : il prend le verrou d'écriture
echo "A a démarré sa réservation (verrou pris).\n";
echo 'A : bungalow libre ? ' . ((new Disponibilite($a))->estLibre(2, ARRIVEE, DEPART) ? 'oui' : 'non') . "\n";

try {
    Reservations::reserver($b, $demande, JOUR);
    echo "B : réservation acceptée pendant que A travaille => PROBLÈME\n";
} catch (PDOException $e) {
    echo 'B : refusé tant que A travaille -> ' . $e->getMessage() . "\n";
}

inserer($a, 'Client A');
$a->exec('COMMIT');
echo "A a terminé (COMMIT).\n";

$reponse = Reservations::reserver($b, $demande, JOUR); // B réessaie
echo 'B réessaie : ' . ($reponse['erreurs'] === [] ? 'acceptée => PROBLÈME' : 'refusée -> ' . implode(' | ', $reponse['erreurs'])) . "\n";
echo 'Réservations confirmées sur ces dates : ' . compter($a) . " (doit être 1)\n";
$a = $b = null;
@unlink($fichier);