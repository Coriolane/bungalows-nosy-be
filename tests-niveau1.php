<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Controle;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$jour = '2026-12-18';

// [bungalow, arrivée, départ, adultes, enfants, accepté ?, description]
$cas = [
    [1, '2027-02-10', '2027-02-13', 2, 1, false, 'Ylang 2+1 : capacité'],
    [2, '2027-02-10', '2027-02-13', 2, 4, true,  'Vanille 2+4 : accepté'],
    [2, '2027-02-10', '2027-02-13', 2, 5, false, 'Vanille 2+5 : capacité'],
    [2, '2027-02-10', '2027-02-13', 0, 1, false, 'Vanille 0 adulte'],
    [2, '2027-02-30', '2027-03-04', 2, 0, false, 'Date invalide'],
    [2, '2027-02-10', '2027-02-10', 2, 0, false, 'Départ = arrivée'],
    [2, '2027-02-10', '2027-03-13', 2, 0, false, 'Plus de 30 nuits'],
    [1, '2026-12-10', '2026-12-12', 2, 0, false, 'Arrivée dans le passé'],
    [1, '2027-01-14', '2027-01-16', 2, 0, false, 'Occupé (Rasoa)'],
    [1, '2027-01-13', '2027-01-15', 2, 0, false, 'Occupé (une nuit en commun)'],
    [1, '2027-01-12', '2027-01-16', 2, 0, false, 'Occupé'],
    [1, '2027-01-16', '2027-01-18', 2, 0, true,  "Arrivée le jour d'un départ"],
    [2, '2027-03-02', '2027-03-04', 2, 0, false, 'Fermeture'],
    [2, '2027-02-27', '2027-03-01', 2, 0, true,  'Départ le jour de la fermeture'],
    [2, '2027-03-08', '2027-03-10', 2, 0, true,  'Arrivée le jour de la réouverture'],
];

$echecs = 0;
foreach ($cas as [$b, $a, $d, $adultes, $enfants, $attendu, $nom]) {
    $demande = [
        'id_bungalow' => $b, 'nom_client' => '', 'email' => '',
        'arrivee' => $a, 'depart' => $d, 'adultes' => $adultes, 'enfants' => $enfants,
    ];
    $erreurs = Controle::erreurs($db, $demande, $jour);
    $accepte = $erreurs === [];
    $ok = $accepte === $attendu;
    $echecs += $ok ? 0 : 1;
    echo ($ok ? 'OK     ' : 'ERREUR ') . $nom . ($accepte ? '' : ' -> ' . implode(' | ', $erreurs)) . PHP_EOL;
}
echo $echecs === 0 ? "\nTout est bon.\n" : "\n$echecs cas en échec.\n";