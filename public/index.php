<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Controle;
use Bungalows\Tarif;
use Bungalows\Annulation;
use Bungalows\Reservations;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $demande = demande();
    $jour = jourDuFormulaire();

    $erreurs = Controle::erreurs($db, $demande, $jour);
   $resultat = ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => $erreurs === []];

    if ($erreurs === []) {
        $bungalow = Controle::bungalow($db, $demande['id_bungalow']);
        $devis = Tarif::calculer($db, $bungalow, $demande, $jour);
        $resultat['lignes'] = $devis['lignes'];
        $resultat['detail'] = $devis['detail'];
    }

    page(['saisie' => $demande, 'resultat' => $resultat]);
});

Flight::route('POST /reserver', function () {
    $demande = demande();

    try {
        $reponse = Reservations::reserver(Base::ouvrir(), $demande, jourDuFormulaire());
    } catch (PDOException $e) {
        page(['saisie' => $demande, 'message' => [
            'type' => 'erreur',
            'texte' => 'Réservation impossible pour le moment, réessayez dans un instant.',
        ]]);
        return;
    }

    if ($reponse['erreurs'] !== []) {
        page(['saisie' => $demande, 'resultat' => [
            'erreurs' => $reponse['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false,
        ]]);
        return;
    }

    $acompte = number_format($reponse['devis']['acompte'], 0, ',', ' ');
    page(['message' => [
        'type' => 'ok',
        'texte' => 'Réservation n° ' . $reponse['id'] . ' enregistrée. Acompte versé : ' . $acompte . ' Ar.',
    ]]);
});

Flight::route('POST /annuler/@id', function ($id) {
    $reponse = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());

    if ($reponse['erreurs'] !== []) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $reponse['erreurs'])]]);
        return;
    }

    $ar = fn (int $n): string => number_format($n, 0, ',', ' ') . ' Ar';
    page(['message' => [
        'type' => 'ok',
        'texte' => 'Réservation n° ' . $id . ' annulée. Pénalité : ' . $ar($reponse['penalite'])
            . ', remboursement : ' . $ar($reponse['remboursement'])
            . ', reste dû : ' . $ar($reponse['reste_du']) . '.',
    ]]);
});

Flight::start();
