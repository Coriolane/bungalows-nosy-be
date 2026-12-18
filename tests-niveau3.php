<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Clients;
use Bungalows\Reservations;

$echecs = 0;
$verifier = function (bool $ok, string $texte) use (&$echecs): void {
    $echecs += $ok ? 0 : 1;
    echo ($ok ? 'OK     ' : 'ERREUR ') . $texte . PHP_EOL;
};

function baseNeuve(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $db;
}

function uneDemande(int $bungalow, string $arrivee, string $depart, string $email = ''): array
{
    return ['id_bungalow' => $bungalow, 'nom_client' => '', 'email' => $email,
            'arrivee' => $arrivee, 'depart' => $depart, 'adultes' => 2, 'enfants' => 0];
}

const JOUR = '2026-12-18';

// Annulation de la réservation de Rakoto (Ylang, 10 → 14 janvier 2027)
$rakoto = [
    ['2026-12-27', 0, 137000, 0],
    ['2027-01-03', 136800, 200, 0],
    ['2027-01-05', 319200, 0, 182200],
];
foreach ($rakoto as [$jour, $penalite, $remboursement, $resteDu]) {
    $db = baseNeuve();
    $id = (int) $db->query("SELECT id FROM reservation WHERE id_bungalow = 1 AND arrivee = '2027-01-10'")->fetchColumn();
    $r = Annulation::annuler($db, $id, $jour);
    $obtenu = $r['erreurs'] === [] ? [$r['penalite'], $r['remboursement'], $r['reste_du']] : $r['erreurs'];
    $verifier($obtenu === [$penalite, $remboursement, $resteDu], "Rakoto annulé le $jour : " . implode(' / ', $obtenu));
}

// Haute saison : Vanille du 10 au 15 août 2027
$haute = [
    ['2027-07-13', 0, 438000, 0],
    ['2027-07-28', 1020600, 0, 582600],
    ['2027-08-06', 1020600, 0, 582600],
    ['2027-08-07', 1458000, 0, 1020000],
];
foreach ($haute as [$jour, $penalite, $remboursement, $resteDu]) {
    $db = baseNeuve();
    $reservation = Reservations::reserver($db, uneDemande(2, '2027-08-10', '2027-08-15'), JOUR);
    $ligne = $db->query('SELECT net, taxe, verse FROM reservation WHERE id = ' . (int) $reservation['id'])->fetch();
    $verifier(
        [(int) $ligne['net'], (int) $ligne['taxe'], (int) $ligne['verse']] === [1458000, 20000, 438000],
        "Réservation Vanille août enregistrée : net/taxe/versé = " . implode(' / ', $ligne)
    );
    $r = Annulation::annuler($db, (int) $reservation['id'], $jour);
    $obtenu = $r['erreurs'] === [] ? [$r['penalite'], $r['remboursement'], $r['reste_du']] : $r['erreurs'];
    $verifier($obtenu === [$penalite, $remboursement, $resteDu], "Vanille août annulée le $jour : " . implode(' / ', $obtenu));
}

// Refus d'annulation
$db = baseNeuve();
$verifier(Annulation::annuler($db, 999, '2026-12-27')['erreurs'] !== [], 'Réservation inconnue : refus');
$verifier(Annulation::annuler($db, 3, '2027-01-14')['erreurs'] !== [], 'Annulation le jour du départ : refus');
$verifier(Annulation::annuler($db, 3, '2027-01-20')['erreurs'] !== [], 'Annulation après le départ : refus');
$verifier(Annulation::annuler($db, 3, '2026-12-27')['erreurs'] === [], 'Première annulation : acceptée');
$verifier(Annulation::annuler($db, 3, '2026-12-28')['erreurs'] !== [], 'Annulation d\'une réservation déjà annulée : refus');

// Après annulation, la meme réservation est de nouveau possible
$verifier(Reservations::reserver($db, uneDemande(1, '2027-01-10', '2027-01-14'), JOUR)['erreurs'] === [], 'Recréer le séjour annulé : accepté');

// 2 réservations de suite sur le meme séjour
$db = baseNeuve();
$premiere = Reservations::reserver($db, uneDemande(2, '2027-04-10', '2027-04-13'), JOUR);
$seconde = Reservations::reserver($db, uneDemande(2, '2027-04-10', '2027-04-13'), JOUR);
$verifier($premiere['erreurs'] === [], 'Première réservation : acceptée');
$verifier($seconde['erreurs'] !== [], 'Seconde réservation identique : refusée (' . implode(' | ', $seconde['erreurs']) . ')');

// R9 : un séjour futur ou annulé ne compte pas comme terminé
$db = baseNeuve();
$verifier(Clients::sejoursTermines($db, 'faly@exemple.mg', JOUR) === 5, 'Faly : 5 séjours terminés (le séjour futur ne compte pas)');
$id = (int) $db->query("SELECT id FROM reservation WHERE arrivee = '2026-09-07'")->fetchColumn();
Annulation::annuler($db, $id, '2026-09-01');
$verifier(Clients::sejoursTermines($db, 'faly@exemple.mg', JOUR) === 4, 'Faly : 4 séjours terminés après annulation de l\'un d\'eux');

echo $echecs === 0 ? "\nTout est bon.\n" : "\n$echecs cas en échec.\n";