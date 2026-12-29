<?php

namespace App\Services;

/**
 * QR code en SVG, sans bibliothèque (la CSP bloque les scripts extérieurs).
 * Versions 1 à 5, correction d'erreurs L, mode octet : 106 caractères au plus, assez pour une adresse Mahara.
 */
final class CodeQr
{
    /** version => [côté, octets de données, octets de correction, centre du motif d'alignement] */
    private const VERSIONS = [1 => [21, 19, 7, 0], [25, 34, 10, 18], [29, 55, 15, 22], [33, 80, 20, 26], [37, 108, 26, 30]];
    /** Informations de format : correction L, masque 0 (valeur fixée par la norme) */
    private const FORMAT = '111011111000100';

    /** Matrice de modules (true = noir) ou null si le texte est trop long */
    public static function matrice(string $texte): ?array
    {
        foreach (self::VERSIONS as [$n, $nbDonnees, $nbCorrection, $alignement]) {
            if (strlen($texte) <= $nbDonnees - 2) {
                return self::dessiner($n, self::octets($texte, $nbDonnees, $nbCorrection), $alignement);
            }
        }
        return null;
    }

    public static function svg(string $texte, string $libelle): ?string
    {
        $m = self::matrice($texte);
        if ($m === null) {
            return null;
        }
        $d = '';
        foreach ($m as $y => $ligne) {
            foreach ($ligne as $x => $noir) {
                $d .= $noir ? 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z' : '';
            }
        }
        $c = count($m) + 8;                                    // marge blanche de 4 modules, exigée par la norme
        return '<svg viewBox="0 0 ' . $c . ' ' . $c . '" role="img" aria-label="' . e($libelle) . '" shape-rendering="crispEdges">'
             . '<path fill="#fff" d="M0 0h' . $c . 'v' . $c . 'H0z"/><path fill="#14213d" d="' . $d . '"/></svg>';
    }

    /** Données puis correction d'erreurs, en une suite de bits */
    private static function octets(string $texte, int $nbDonnees, int $nbCorrection): string
    {
        $bits = '0100' . sprintf('%08b', strlen($texte));      // mode octet + longueur
        foreach (str_split($texte) as $c) {
            $bits .= sprintf('%08b', ord($c));
        }
        $bits .= '0000';
        $donnees = array_map('bindec', str_split($bits, 8));
        for ($i = 0; count($donnees) < $nbDonnees; $i++) {
            $donnees[] = $i % 2 === 0 ? 0xEC : 0x11;           // remplissage
        }
        $tout = '';
        foreach ([...$donnees, ...self::correction($donnees, $nbCorrection)] as $o) {
            $tout .= sprintf('%08b', $o);
        }
        return $tout;
    }

    /** Reed-Solomon sur GF(256), polynôme 0x11D */
    private static function correction(array $donnees, int $nb): array
    {
        $exp = [];
        for ($i = 0, $x = 1; $i < 255; $i++) {
            $exp[$i] = $x;
            $x = ($x << 1) ^ ($x & 128 ? 0x11D : 0);
        }
        $log = array_flip($exp);
        $mul = fn(int $a, int $b): int => $a && $b ? $exp[($log[$a] + $log[$b]) % 255] : 0;

        $gen = [1];
        for ($i = 0; $i < $nb; $i++) {
            $suivant = [...$gen, 0];
            foreach ($gen as $j => $g) {
                $suivant[$j + 1] ^= $mul($g, $exp[$i]);
            }
            $gen = $suivant;
        }
        $reste = [...$donnees, ...array_fill(0, $nb, 0)];
        foreach (array_keys($donnees) as $i) {
            $f = $reste[$i];
            foreach ($gen as $j => $g) {
                $reste[$i + $j] ^= $mul($g, $f);
            }
        }
        return array_slice($reste, -$nb);
    }

    private static function dessiner(int $n, string $bits, int $alignement): array
    {
        $m = array_fill(0, $n, array_fill(0, $n, null));       // null = module encore libre
        // Trois repères avec leur bordure blanche
        foreach ([[0, 0], [0, $n - 7], [$n - 7, 0]] as [$l, $c]) {
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    if (isset($m[$l + $y]) && array_key_exists($c + $x, $m[$l + $y])) {
                        $anneau = max(abs($y - 3), abs($x - 3));
                        $m[$l + $y][$c + $x] = $anneau !== 2 && $anneau !== 4;
                    }
                }
            }
        }
        for ($i = 8; $i < $n - 8; $i++) {                      // pointillés de synchronisation
            $m[6][$i] = $m[$i][6] = $i % 2 === 0;
        }
        for ($y = -2; $alignement && $y <= 2; $y++) {
            for ($x = -2; $x <= 2; $x++) {
                $m[$alignement + $y][$alignement + $x] = max(abs($y), abs($x)) !== 1;
            }
        }
        $f = array_map(fn($b) => $b === '1', str_split(self::FORMAT));
        for ($i = 0; $i < 15; $i++) {
            [$y, $x] = $i < 8 ? [8, $i < 6 ? $i : $i + 1] : [$i === 8 ? 7 : 14 - $i, 8];
            $m[$y][$x] = $f[$i];
            [$y, $x] = $i < 7 ? [$n - 1 - $i, 8] : [8, $n - 15 + $i];
            $m[$y][$x] = $f[$i];
        }
        $m[$n - 8][8] = true;

        // Données en zigzag, de droite à gauche ; masque 0 : inversé si (ligne + colonne) est pair
        $i = 0;
        $monte = true;
        for ($col = $n - 1; $col > 0; $col -= 2) {
            $col -= $col === 6 ? 1 : 0;
            for ($k = 0; $k < $n; $k++) {
                $y = $monte ? $n - 1 - $k : $k;
                foreach ([$col, $col - 1] as $x) {
                    if ($m[$y][$x] === null) {
                        $m[$y][$x] = (($bits[$i++] ?? '0') === '1') !== (($y + $x) % 2 === 0);
                    }
                }
            }
            $monte = !$monte;
        }
        return $m;
    }
}
