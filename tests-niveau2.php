<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Controle;
use Bungalows\Tarif;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$echecs = 0;

$verifier = function (bool $ok, string $texte) use (&$echecs): void {
    $echecs += $ok ? 0 : 1;
    echo ($ok ? 'OK     ' : 'ERREUR ') . $texte . PHP_EOL;
};

// Prix d'une nuit (Vanille, 180 000 Ar)
$verifier(Tarif::prixNuit(180000, '2027-02-04') === 180000, 'Jeudi 4 février 2027 : 180 000');
$verifier(Tarif::prixNuit(180000, '2027-02-05') === 216000, 'Vendredi 5 février 2027 : 216 000');
$verifier(Tarif::prixNuit(180000, '2027-07-16') === 324000, 'Vendredi 16 juillet 2027 : 324 000');

// Séjour minimal (Vanille, client inconnu)
$minimal = [
    ['2027-12-24', '2027-12-27', false, '24 → 27 décembre 2027 : refus (5 nuits)'],
    ['2027-07-14', '2027-07-16', false, '14 → 16 juillet 2027 : refus (3 nuits)'],
    ['2027-12-20', '2027-12-23', true,  '20 → 23 décembre 2027 : accepté'],
];
foreach ($minimal as [$a, $d, $attendu, $nom]) {
    $demande = ['id_bungalow' => 2, 'nom_client' => '', 'email' => '', 'arrivee' => $a, 'depart' => $d, 'adultes' => 2, 'enfants' => 0];
    $verifier((Controle::erreurs($db, $demande, '2026-12-18') === []) === $attendu, $nom);
}

// Devis : [nom, bungalow, arrivée, départ, adultes, enfants, courriel, jour,
//          [nuits, sous-total, remise, net, taxe, acompte]]
$devis = [
    ['A',  2, '2027-02-04', '2027-02-07', 2, 0, 'inconnu@exemple.mg', '2026-12-18', [3, 612000, 0, 612000, 12000, 184000]],
    ['B',  2, '2027-02-08', '2027-02-15', 2, 0, 'inconnu@exemple.mg', '2026-12-18', [7, 1332000, 133200, 1198800, 28000, 360000]],
    ['C',  2, '2027-02-08', '2027-02-15', 2, 0, 'faly@exemple.mg',    '2026-12-18', [7, 1332000, 133200, 1198800, 28000, 360000]],
    ['D',  2, '2027-02-08', '2027-02-13', 3, 1, 'faly@exemple.mg',    '2026-12-18', [5, 936000, 74880, 861120, 30000, 259000]],
    ['D2', 2, '2027-02-08', '2027-02-13', 2, 0, 'rakoto@exemple.mg',  '2026-12-18', [5, 936000, 46800, 889200, 20000, 267000]],
    ['E',  2, '2027-07-13', '2027-07-18', 2, 0, 'faly@exemple.mg',    '2026-12-18', [5, 1350000, 0, 1350000, 20000, 405000]],
    ['F',  3, '2027-03-01', '2027-03-15', 2, 0, 'inconnu@exemple.mg', '2026-12-18', [14, 3700000, 555000, 3145000, 28000, 944000]],
    ['G',  3, '2027-03-01', '2027-03-11', 2, 0, 'inconnu@exemple.mg', '2027-02-26', [10, 2600000, 260000, 2340000, 28000, 2340000]],
    ['H',  2, '2027-12-28', '2028-01-03', 2, 2, 'inconnu@exemple.mg', '2026-12-18', [6, 1728000, 0, 1728000, 24000, 519000]],
];
foreach ($devis as [$nom, $b, $a, $d, $adultes, $enfants, $email, $jour, $attendu]) {
    $demande = ['id_bungalow' => $b, 'nom_client' => '', 'email' => $email, 'arrivee' => $a, 'depart' => $d, 'adultes' => $adultes, 'enfants' => $enfants];
    $erreurs = Controle::erreurs($db, $demande, $jour);
    if ($erreurs !== []) {
        $verifier(false, "Exemple $nom : refus inattendu -> " . implode(' | ', $erreurs));
        continue;
    }
    $r = Tarif::calculer($db, Controle::bungalow($db, $b), $demande, $jour);
    $obtenu = [$r['nb_nuits'], $r['sous_total'], $r['remise'], $r['net'], $r['taxe'], $r['acompte']];
    $verifier($obtenu === $attendu, "Exemple $nom : " . implode(' / ', $obtenu) . ($obtenu === $attendu ? '' : '  (attendu : ' . implode(' / ', $attendu) . ')'));
}

echo $echecs === 0 ? "\nTout est bon.\n" : "\n$echecs cas en échec.\n";