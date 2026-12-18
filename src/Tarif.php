<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

//Prix un séjour : nuits R6, séjour minimal R7, remises R8 à R10, taxe R11, acompte R12
final class Tarif
{
    private const TAXE_PAR_ADULTE_ET_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;

    //R6 : prix d'une nuit en ariary entiers arrondi : 0,5 vers le haut
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $jourSemaine = (int) Dates::lire($nuit)->format('N'); // 5 = vendredi, 6 = samedi
        $weekEnd = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;

        return intdiv($prixBase * Saison::coefficient($nuit) * $weekEnd + 5000, 10000);
    }

     //R7 : 5 nuits si UNE nuit tombe en fin d'année ou sinon 3 si UNE nuit est de haute saison ou sinon 1
    public static function sejourMinimal(array $nuits): int
    {
        foreach ($nuits as $nuit) {
            if (Saison::estFinDAnnee($nuit)) {
                return 5;
            }
        }
        foreach ($nuits as $nuit) {
            if (Saison::estHaute($nuit)) {
                return 3;
            }
        }
        return 1;
    }

    // Calcule le devis d'une demande deja pris comme valide ;  $jour est la date du jour (paramètre)
    public static function calculer(PDO $db, array $bungalow, array $demande, string $jour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $nbNuits = count($nuits);

        // R5 + R6 : prix de chaque nuit, et présence d'une nuit de haute saison
        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $prix = self::prixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            $hauteSaison = $hauteSaison || Saison::estHaute($nuit);
        }

        // R8 : une remise de longue durée
        $pctDuree = $nbNuits >= 14 ? 15 : ($nbNuits >= 7 ? 10 : 0);

        // R9 : remise de fidélité, qui est non applicable en haute saison
        $pctFidelite = 0;
        if (!$hauteSaison) {
            $termines = Clients::sejoursTermines($db, $demande['email'], $jour);
            $pctFidelite = $termines >= 5 ? 8 : ($termines >= 2 ? 5 : 0);
        }

        // R10 : pas de cumul, on garde la plus forte (égalité : longue durée)
        if ($pctDuree >= $pctFidelite) {
            $pct = $pctDuree;
            $type = 'longue durée';
        } else {
            $pct = $pctFidelite;
            $type = 'fidélité';
        }
        $remise = intdiv($sousTotal * $pct + 50, 100);
        $net = $sousTotal - $remise;

        // R11 : taxe de séjour, adulte slmt, 7 premiers nuits
        $taxe = self::TAXE_PAR_ADULTE_ET_NUIT * $demande['adultes'] * min($nbNuits, self::NUITS_TAXEES_MAX);
        $total = $net + $taxe;

        // R12 : acompte de 30 % du net arrondi au millier sup, ou net entier si arrivé dans -7j
        if (Dates::ecartJours($jour, $demande['arrivee']) < 7) {
            $acompte = $net;
        } else {
            $acompte = min($net, intdiv($net * 30 + 99999, 100000) * 1000);
        }

        $libelleRemise = $pct > 0 ? "Remise ($type $pct %)" : 'Remise (aucune)';

        return [
            'nb_nuits' => $nbNuits,
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'detail' => $detail,
            'lignes' => [
                ['Nombre de nuits', (string) $nbNuits],
                ['Sous-total des nuits', $sousTotal],
                [$libelleRemise, $remise],
                ['Net (nuits après remise)', $net],
                ['Taxe de séjour (payée sur place)', $taxe],
                ['Total du séjour', $total],
                ['Acompte à verser en ligne', $acompte],
            ],
        ];
    }
}