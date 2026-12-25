<?php

namespace App\Models;

use RuntimeException;

/**
 * Métier avancé · Paiement par Face ID / empreinte / Windows Hello (norme WebAuthn, « clés d'accès »).
 *
 * Correction de conception : un site web ne voit JAMAIS le visage ni l'empreinte.
 * C'est l'appareil qui reconnaît la personne ; il signe ensuite un défi aléatoire avec une clé privée
 * qui ne quitte jamais l'appareil. Le serveur ne stocke que la clé PUBLIQUE (table cle_acces)
 * et vérifie la signature avec OpenSSL. Aucune donnée biométrique n'est transmise ni stockée.
 *
 * Algorithmes acceptés : ES256 (-7, la plupart des téléphones) et RS256 (-257, Windows Hello).
 * Fonctionne en HTTPS ou sur http://localhost (contexte sécurisé pour le navigateur).
 */
class WebAuthn extends Model
{
    private const DUREE_DEFI = 300;   // un défi est valable 5 minutes

    // ==============================================================
    // Enregistrement d'une clé (Paramètres > Face ID / empreinte)
    // ==============================================================

    /** Options pour navigator.credentials.create() (le défi est gardé en session) */
    public static function optionsCreation(array $user): array
    {
        $defi = random_bytes(32);
        $_SESSION['webauthn_defi'] = ['valeur' => self::b64($defi), 'type' => 'create', 'temps' => time()];

        return [
            'challenge' => self::b64($defi),
            'rp'        => ['name' => 'Mahara', 'id' => self::rpId()],
            'user'      => [
                'id'          => self::b64('mahara-' . $user['id']),
                'name'        => $user['email'],
                'displayName' => trim($user['prenom'] . ' ' . $user['nom']),
            ],
            'pubKeyCredParams'       => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
            'authenticatorSelection' => ['authenticatorAttachment' => 'platform', 'userVerification' => 'required', 'residentKey' => 'preferred'],
            'timeout'                => 60000,
            'attestation'            => 'none',
            'excludeCredentials'     => array_map(fn($c) => ['type' => 'public-key', 'id' => $c], self::identifiants($user['id'])),
        ];
    }

    /** Vérifie la réponse de l'appareil puis enregistre la clé publique. Lance une exception si invalide. */
    public static function enregistrer(int $idUtilisateur, string $id, string $clientDataB64, string $attestationB64, string $nom): void
    {
        $clientData = self::verifierClientData($clientDataB64, 'webauthn.create');

        $attestation = Cbor::decoder(self::deb64($attestationB64));
        $authData = $attestation['authData'] ?? null;
        if (!is_string($authData) || strlen($authData) < 55) {
            throw new RuntimeException('Réponse de l\'appareil incomplète.');
        }
        self::verifierAuthData($authData);
        if (!(ord($authData[32]) & 0x40)) {                               // bit AT : clé jointe
            throw new RuntimeException('Aucune clé fournie par l\'appareil.');
        }

        $longueurId = unpack('n', substr($authData, 53, 2))[1];
        $credentialId = substr($authData, 55, $longueurId);
        if (self::b64($credentialId) !== $id) {
            throw new RuntimeException('Identifiant de clé incohérent.');
        }
        $cleCose = Cbor::decoder(substr($authData, 55 + $longueurId));
        $pem = self::coseVersPem($cleCose);
        $compteur = unpack('N', substr($authData, 33, 4))[1];

        $stmt = self::db()->prepare(
            'INSERT INTO cle_acces (credential_id, cle_publique, compteur, nom, id_utilisateur) VALUES (:id, :pem, :c, :nom, :u)'
        );
        $stmt->execute(['id' => $id, 'pem' => $pem, 'c' => $compteur, 'nom' => mb_substr($nom ?: 'Mon appareil', 0, 60), 'u' => $idUtilisateur]);
        unset($_SESSION['webauthn_defi'], $clientData);
    }

    // ==============================================================
    // Vérification (au moment du paiement)
    // ==============================================================

    /** Options pour navigator.credentials.get() : seules les clés de cet utilisateur sont acceptées */
    public static function optionsVerification(int $idUtilisateur, string $motif): array
    {
        $defi = random_bytes(32);
        $_SESSION['webauthn_defi'] = ['valeur' => self::b64($defi), 'type' => 'get', 'temps' => time(), 'motif' => $motif];
        return [
            'challenge'        => self::b64($defi),
            'rpId'             => self::rpId(),
            'timeout'          => 60000,
            'userVerification' => 'required',
            'allowCredentials' => array_map(fn($c) => ['type' => 'public-key', 'id' => $c], self::identifiants($idUtilisateur)),
        ];
    }

    /** Vérifie la signature ; renvoie le motif (ex : « paiement-12 ») confirmé par l'utilisateur */
    public static function verifier(int $idUtilisateur, string $id, string $clientDataB64, string $authDataB64, string $signatureB64): string
    {
        $motif = $_SESSION['webauthn_defi']['motif'] ?? '';
        self::verifierClientData($clientDataB64, 'webauthn.get');

        $stmt = self::db()->prepare('SELECT id_cle, cle_publique, compteur FROM cle_acces WHERE credential_id = :id AND id_utilisateur = :u');
        $stmt->execute(['id' => $id, 'u' => $idUtilisateur]);
        $cle = $stmt->fetch();
        if (!$cle) {
            throw new RuntimeException('Cette clé n\'appartient pas à votre compte.');
        }

        $authData = self::deb64($authDataB64);
        self::verifierAuthData($authData);

        // La signature porte sur authData + SHA-256(clientDataJSON)
        $signe = $authData . hash('sha256', self::deb64($clientDataB64), true);
        if (openssl_verify($signe, self::deb64($signatureB64), $cle['cle_publique'], OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Signature invalide.');
        }

        // Compteur de signatures : s'il recule, la clé a peut-être été copiée
        $compteur = unpack('N', substr($authData, 33, 4))[1];
        if ($compteur !== 0 && $compteur <= (int) $cle['compteur']) {
            throw new RuntimeException('Compteur de la clé incohérent : utilisez un autre appareil.');
        }
        self::db()->prepare('UPDATE cle_acces SET compteur = :c WHERE id_cle = :id')->execute(['c' => $compteur, 'id' => $cle['id_cle']]);

        unset($_SESSION['webauthn_defi']);
        return $motif;
    }

    // ==============================================================
    // Gestion des clés
    // ==============================================================

    public static function liste(int $idUtilisateur): array
    {
        $stmt = self::db()->prepare('SELECT id_cle, nom, date_creation FROM cle_acces WHERE id_utilisateur = :u ORDER BY id_cle');
        $stmt->execute(['u' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    public static function aDesCles(int $idUtilisateur): bool
    {
        return self::identifiants($idUtilisateur) !== [];
    }

    public static function supprimer(int $idUtilisateur, int $idCle): void
    {
        self::db()->prepare('DELETE FROM cle_acces WHERE id_cle = :id AND id_utilisateur = :u')->execute(['id' => $idCle, 'u' => $idUtilisateur]);
    }

    private static function identifiants(int $idUtilisateur): array
    {
        try {
            $stmt = self::db()->prepare('SELECT credential_id FROM cle_acces WHERE id_utilisateur = :u');
            $stmt->execute(['u' => $idUtilisateur]);
            return $stmt->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\PDOException) {
            return [];                                       // base pas encore mise à jour
        }
    }

    // ==============================================================
    // Contrôles communs
    // ==============================================================

    /** clientDataJSON : bon type d'opération, bon défi (non expiré), bonne origine (ce site) */
    private static function verifierClientData(string $clientDataB64, string $type): array
    {
        $defi = $_SESSION['webauthn_defi'] ?? null;
        if (!$defi || time() - $defi['temps'] > self::DUREE_DEFI) {
            throw new RuntimeException('Délai dépassé : recommencez.');
        }
        $data = json_decode(self::deb64($clientDataB64), true);
        if (!is_array($data) || ($data['type'] ?? '') !== $type) {
            throw new RuntimeException('Type d\'opération invalide.');
        }
        if (!hash_equals($defi['valeur'], (string) ($data['challenge'] ?? ''))) {
            throw new RuntimeException('Défi de sécurité invalide.');
        }
        if (($data['origin'] ?? '') !== self::origine()) {
            throw new RuntimeException('Origine invalide.');
        }
        return $data;
    }

    /** authenticatorData : bon site (hash du domaine), présence (UP) et vérification de l'utilisateur (UV : visage, empreinte, code) */
    private static function verifierAuthData(string $authData): void
    {
        if (strlen($authData) < 37 || !hash_equals(hash('sha256', self::rpId(), true), substr($authData, 0, 32))) {
            throw new RuntimeException('Clé créée pour un autre site.');
        }
        $flags = ord($authData[32]);
        if (!($flags & 0x01) || !($flags & 0x04)) {
            throw new RuntimeException('Vérification biométrique non effectuée.');
        }
    }

    /** Clé publique COSE (EC2 P-256 ou RSA) -> PEM lisible par OpenSSL */
    private static function coseVersPem(array $cle): string
    {
        $type = $cle[1] ?? null;
        $alg  = $cle[3] ?? null;
        if ($type === 2 && $alg === -7 && ($cle[-1] ?? null) === 1) {            // EC2, ES256, courbe P-256
            $x = $cle[-2]; $y = $cle[-3];
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Clé EC invalide.');
            }
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . "\x04" . $x . $y;
        } elseif ($type === 3 && $alg === -257) {                                  // RSA, RS256
            $rsa = self::derSequence(self::derEntier($cle[-1]) . self::derEntier($cle[-2]));
            $algo = hex2bin('300d06092a864886f70d0101010500');
            $der = self::derSequence($algo . "\x03" . self::derLongueur(strlen($rsa) + 1) . "\x00" . $rsa);
        } else {
            throw new RuntimeException('Type de clé non pris en charge.');
        }
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function derLongueur(int $n): string
    {
        if ($n < 0x80) {
            return chr($n);
        }
        $octets = ltrim(pack('N', $n), "\x00");
        return chr(0x80 | strlen($octets)) . $octets;
    }

    private static function derEntier(string $octets): string
    {
        $octets = ltrim($octets, "\x00");
        if ($octets === '' || ord($octets[0]) & 0x80) {
            $octets = "\x00" . $octets;                                            // entier positif
        }
        return "\x02" . self::derLongueur(strlen($octets)) . $octets;
    }

    private static function derSequence(string $contenu): string
    {
        return "\x30" . self::derLongueur(strlen($contenu)) . $contenu;
    }

    private static function rpId(): string
    {
        return strtolower(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost');
    }

    private static function origine(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    public static function b64(string $binaire): string
    {
        return rtrim(strtr(base64_encode($binaire), '+/', '-_'), '=');
    }

    public static function deb64(string $texte): string
    {
        $decode = base64_decode(strtr($texte, '-_', '+/'), true);
        if ($decode === false) {
            throw new RuntimeException('Donnée mal encodée.');
        }
        return $decode;
    }
}

/**
 * Décodeur CBOR minimal (RFC 8949) : juste ce que renvoie WebAuthn
 * (entiers, octets, textes, tableaux, dictionnaires, booléens).
 */
class Cbor
{
    public static function decoder(string $donnees): mixed
    {
        $pos = 0;
        return self::lire($donnees, $pos);
    }

    private static function lire(string $d, int &$pos): mixed
    {
        if ($pos >= strlen($d)) {
            throw new RuntimeException('CBOR tronqué.');
        }
        $octet = ord($d[$pos++]);
        $type = $octet >> 5;
        $info = $octet & 0x1F;
        $valeur = self::longueur($d, $pos, $info);

        switch ($type) {
            case 0: return $valeur;                                    // entier positif
            case 1: return -1 - $valeur;                               // entier négatif
            case 2:                                                    // octets
            case 3:                                                    // texte
                $s = substr($d, $pos, $valeur);
                $pos += $valeur;
                return $s;
            case 4:                                                    // tableau
                $t = [];
                for ($i = 0; $i < $valeur; $i++) {
                    $t[] = self::lire($d, $pos);
                }
                return $t;
            case 5:                                                    // dictionnaire
                $m = [];
                for ($i = 0; $i < $valeur; $i++) {
                    $cle = self::lire($d, $pos);
                    $m[$cle] = self::lire($d, $pos);
                }
                return $m;
            case 7:                                                    // valeurs simples
                return match ($info) { 20 => false, 21 => true, 22, 23 => null, default => $valeur };
        }
        throw new RuntimeException('Type CBOR non pris en charge.');
    }

    private static function longueur(string $d, int &$pos, int $info): int
    {
        if ($info < 24) {
            return $info;
        }
        $taille = [24 => 1, 25 => 2, 26 => 4, 27 => 8][$info] ?? null;
        if ($taille === null) {
            throw new RuntimeException('Longueur CBOR non prise en charge.');
        }
        $octets = substr($d, $pos, $taille);
        $pos += $taille;
        return match ($taille) {
            1 => ord($octets),
            2 => unpack('n', $octets)[1],
            4 => unpack('N', $octets)[1],
            8 => unpack('J', $octets)[1],
        };
    }
}
