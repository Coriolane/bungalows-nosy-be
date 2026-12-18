<?php
declare(strict_types=1);

namespace Bungalows;

/** Saison d'une nuit (R5) et période de fin d'année (R7). Les dates sont des textes AAAA-MM-JJ. */
final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;

    /** Coefficient de la nuit, en pourcentage : 150, 120 ou 100. */
    public static function coefficient(string $nuit): int
    {
        $md = substr($nuit, 5); // « MM-JJ »

        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return self::HAUTE;
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return self::MOYENNE;
        }
        return self::BASSE;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }

    /** Vrai pour une nuit entre le 24 décembre et le 1er janvier inclus. */
    public static function estFinDAnnee(string $nuit): bool
    {
        $md = substr($nuit, 5);
        return $md >= '12-24' || $md <= '01-01';
    }
}