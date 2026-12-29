<?php

namespace App\Services;

/**
 * Fichier privé envoyé par un membre (pièce jointe d'une réclamation…) : réception, envoi protégé, suppression.
 *
 * Règles de sécurité (les mêmes que pour les livrables P4) :
 *   - le type est lu dans le CONTENU du fichier (finfo), jamais dans son nom ni dans ce qu'annonce le navigateur ;
 *   - le fichier est renommé au hasard (32 caractères hexadécimaux + extension autorisée) : aucun chemin choisi par l'utilisateur ;
 *   - le dossier est fermé par un .htaccess (Require all denied, PHP désactivé) : on ne passe que par un contrôleur
 *     qui vérifie les droits, puis appelle envoyer().
 */
final class FichierPrive
{
    /** Types acceptés par défaut : PDF et images => extension enregistrée */
    public const TYPES_DOCUMENTS = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];
    public const MOTIF_NOM = '/^[a-f0-9]{32}\.(pdf|jpg|png|webp|zip)$/';

    /**
     * Vérifie et enregistre $fichier ($_FILES['champ']) dans $dossier.
     * Renvoie [nom enregistré, nom d'origine, null], [null, null, null] si aucun fichier, ou [null, null, message d'erreur].
     */
    public static function recevoir(mixed $fichier, string $dossier, int $tailleMax, array $types = self::TYPES_DOCUMENTS, string $nomParDefaut = 'document'): array
    {
        if (!is_array($fichier) || !isset($fichier['error']) || is_array($fichier['error'])
            || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null, null];                                 // pièce jointe facultative
        }
        $mo = (int) round($tailleMax / 1048576);
        if ($fichier['error'] === UPLOAD_ERR_INI_SIZE || $fichier['error'] === UPLOAD_ERR_FORM_SIZE || $fichier['size'] > $tailleMax) {
            return [null, null, 'Le fichier ne doit pas dépasser ' . $mo . ' Mo.'];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return [null, null, 'L\'envoi du fichier a échoué. Réessayez.'];
        }

        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset($types[$type])) {
            return [null, null, 'Formats acceptés : ' . strtoupper(implode(', ', array_unique($types))) . '.'];
        }

        $nom = bin2hex(random_bytes(16)) . '.' . $types[$type];
        if (!is_dir($dossier) || !move_uploaded_file($fichier['tmp_name'], $dossier . $nom)) {
            return [null, null, 'Impossible d\'enregistrer le fichier sur le serveur.'];
        }

        // Nom d'origine nettoyé : affiché et proposé au téléchargement, jamais utilisé comme chemin
        $original = trim((string) preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) ($fichier['name'] ?? ''))), ' .');
        if ($original === '') {
            $original = $nomParDefaut . '.' . $types[$type];
        }
        return [$nom, mb_substr($original, 0, 150), null];
    }

    public static function supprimer(?string $nom, string $dossier): void
    {
        if ($nom !== null && preg_match(self::MOTIF_NOM, $nom) && is_file($dossier . $nom)) {
            unlink($dossier . $nom);
        }
    }

    /**
     * Envoie le fichier au navigateur (après vérification des droits par le contrôleur).
     * Images et PDF s'ouvrent dans le navigateur (inline) ; le type envoyé est celui vérifié à la réception.
     */
    public static function envoyer(?string $nom, string $dossier, string $nomAffiche, array $types = self::TYPES_DOCUMENTS): never
    {
        if ($nom === null || !preg_match(self::MOTIF_NOM, $nom, $m) || !is_file($dossier . $nom) || !in_array($m[1], $types, true)) {
            http_response_code(404);
            exit('Fichier introuvable ou accès non autorisé.');
        }
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nomAffiche);   // nom de secours pour les anciens navigateurs
        header('Content-Type: ' . array_search($m[1], $types, true));
        header('Content-Length: ' . filesize($dossier . $nom));
        // Image : affichée dans le navigateur (aperçu) ; PDF / ZIP : téléchargé (le lecteur PDF de Chrome refuse un document « sandbox »)
        $image = in_array($m[1], ['jpg', 'png', 'webp'], true);
        header('Content-Disposition: ' . ($image ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nomAffiche));
        header('Cache-Control: private, no-store');
        if ($image) {
            header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        }
        readfile($dossier . $nom);
        exit;
    }

    /** Taille lisible : « 1,2 Mo » / « 350 Ko » ('' si le fichier n'existe plus) */
    public static function taille(?string $nom, string $dossier): string
    {
        if ($nom === null || !preg_match(self::MOTIF_NOM, $nom) || !is_file($dossier . $nom)) {
            return '';
        }
        $octets = filesize($dossier . $nom);
        return $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($octets / 1024)) . ' Ko';
    }
}
