<?php

namespace App\Models;

/**
 * Métier avancé · Double authentification : codes à 6 chiffres de Google Authenticator / Microsoft Authenticator.
 * Norme TOTP (RFC 6238) : code = HMAC-SHA1(clé secrète, nombre de périodes de 30 s depuis 1970), tronqué à 6 chiffres.
 * Fonctionne hors ligne : ni SMS ni email (impossibles sur un serveur XAMPP local).
 */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';   // base32 (RFC 4648)
    private const PERIODE  = 30;
    private const CHIFFRES = 6;

    /** Nouvelle clé secrète aléatoire (160 bits -> 32 caractères base32) */
    public static function nouveauSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** Code valable à l'instant $temps (par défaut maintenant) */
    public static function code(string $secret, ?int $temps = null): string
    {
        $compteur = intdiv($temps ?? time(), self::PERIODE);
        $hash = hash_hmac('sha1', pack('J', $compteur), self::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;                               // troncature dynamique (RFC 4226)
        $nombre = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
                | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($nombre % 10 ** self::CHIFFRES), self::CHIFFRES, '0', STR_PAD_LEFT);
    }

    /** Vérifie un code saisi, en tolérant ±30 s de décalage d'horloge entre le téléphone et le serveur */
    public static function verifier(string $secret, string $saisie): bool
    {
        $saisie = preg_replace('/\s+/', '', $saisie);
        if (!preg_match('/^\d{6}$/', $saisie)) {
            return false;
        }
        foreach ([-1, 0, 1] as $decalage) {
            if (hash_equals(self::code($secret, time() + $decalage * self::PERIODE), $saisie)) {
                return true;
            }
        }
        return false;
    }

    /** Lien otpauth:// : sur téléphone, il ouvre directement l'application d'authentification */
    public static function lienApplication(string $secret, string $email): string
    {
        return 'otpauth://totp/' . rawurlencode('Mahara:' . $email)
             . '?secret=' . $secret . '&issuer=Mahara&digits=' . self::CHIFFRES . '&period=' . self::PERIODE;
    }

    /** Clé affichée par groupes de 4 pour être recopiée facilement */
    public static function formater(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    private static function base32Encode(string $donnees): string
    {
        $bits = '';
        foreach (str_split($donnees) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $sortie = '';
        foreach (str_split($bits, 5) as $bloc) {
            $sortie .= self::ALPHABET[bindec(str_pad($bloc, 5, '0'))];
        }
        return $sortie;
    }

    private static function base32Decode(string $texte): string
    {
        $texte = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $texte));
        $bits = '';
        foreach (str_split($texte) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $sortie = '';
        foreach (str_split($bits, 8) as $octet) {
            if (strlen($octet) === 8) {
                $sortie .= chr(bindec($octet));
            }
        }
        return $sortie;
    }
}
