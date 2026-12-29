<?php

namespace App\Models;

use App\Services\Stockage;
use PDO;
use PDOException;

/**
 * P4 · Livrable : preuve de livraison déposée par l'étudiant quand il clique « J'ai livré ».
 *   candidature 1 ---- 0,1 livrable
 * La description est obligatoire, le fichier facultatif. Les fichiers sont rangés dans uploads/livrables
 * (dossier fermé par .htaccess) et envoyés uniquement par index.php?page=livrable :
 * à l'étudiant qui l'a déposé, au client de la mission ou à un administrateur.
 */
class Livrable extends Model
{
    public const DOSSIER    = __DIR__ . '/../../uploads/livrables/';
    public const TAILLE_MAX = 4 * 1024 * 1024;                  // 4 Mo (Vercel refuse les envois de plus de 4,5 Mo)
    /** Types acceptés, lus dans le CONTENU du fichier (finfo) => extension enregistrée */
    public const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/zip' => 'zip',
    ];
    /** Nom de fichier généré par Mahara : 32 caractères hexadécimaux + extension autorisée */
    public const MOTIF_FICHIER = '/^[a-f0-9]{32}\.(pdf|jpg|png|webp|zip)$/';

    /** Enregistre le livrable d'une candidature ; faux si la table manque ou si un livrable existe déjà */
    public static function enregistrer(int $idCandidature, string $description, ?string $fichier, ?string $nomOriginal): bool
    {
        try {
            $stmt = self::db()->prepare(
                'INSERT INTO livrable (id_candidature, description, fichier, nom_original)
                 VALUES (:candidature, :description, :fichier, :nom)'
            );
            return $stmt->execute([
                'candidature' => $idCandidature,
                'description' => mb_substr($description, 0, 1000),
                'fichier'     => $fichier,
                'nom'         => $nomOriginal !== null ? mb_substr($nomOriginal, 0, 150) : null,
            ]);
        } catch (PDOException) {
            return false;
        }
    }

    /** Livrables de plusieurs candidatures : [id_candidature => livrable] (liste déjà filtrée par le contrôleur) */
    public static function pourCandidatures(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        try {
            $stmt = self::db()->prepare(
                'SELECT * FROM livrable WHERE id_candidature IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'
            );
            $stmt->execute($ids);
        } catch (PDOException) {
            return [];
        }
        $resultat = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $resultat[(int) $ligne['id_candidature']] = $ligne;
        }
        return $resultat;
    }

    /**
     * Livrable téléchargeable par cet utilisateur : l'étudiant de la candidature, le client de la mission, ou un admin.
     * Renvoie null dans tous les autres cas (même réponse si le livrable n'existe pas : on ne révèle rien).
     */
    public static function accessible(int $idLivrable, int $idUtilisateur, bool $admin): ?array
    {
        try {
            $stmt = self::db()->prepare(
                'SELECT l.*, c.id_etudiant, m.id_client
                 FROM livrable l
                 JOIN candidature c ON c.id_candidature = l.id_candidature
                 JOIN mission m ON m.id_mission = c.id_mission
                 WHERE l.id_livrable = :id'
            );
            $stmt->execute(['id' => $idLivrable]);
            $livrable = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return null;
        }
        if (!$livrable) {
            return null;
        }
        if ($admin || (int) $livrable['id_etudiant'] === $idUtilisateur || (int) $livrable['id_client'] === $idUtilisateur) {
            return $livrable;
        }
        return null;
    }

    /**
     * Vérifie le fichier envoyé et l'enregistre dans uploads/livrables.
     * Renvoie [nom enregistré, nom d'origine, null], [null, null, null] si aucun fichier, ou [null, null, message d'erreur].
     */
    public static function recevoirFichier(mixed $fichier): array
    {
        if (!is_array($fichier) || !isset($fichier['error']) || is_array($fichier['error'])
            || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null, null];                             // le fichier est facultatif
        }
        if ($fichier['error'] === UPLOAD_ERR_INI_SIZE || $fichier['error'] === UPLOAD_ERR_FORM_SIZE || $fichier['size'] > self::TAILLE_MAX) {
            return [null, null, 'Le fichier ne doit pas dépasser 4 Mo.'];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return [null, null, 'L\'envoi du fichier a échoué. Réessayez.'];
        }

        // Le type est lu dans le contenu du fichier (jamais dans son nom ni dans ce qu'annonce le navigateur)
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset(self::TYPES[$type])) {
            return [null, null, 'Formats acceptés : PDF, JPG, PNG, WEBP ou ZIP.'];
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
        if (!Stockage::recevoir($fichier['tmp_name'], self::DOSSIER . $nom)) {
            return [null, null, 'Impossible d\'enregistrer le fichier sur le serveur.'];
        }

        // Nom d'origine nettoyé (affiché et proposé au téléchargement, jamais utilisé comme chemin)
        $original = preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) ($fichier['name'] ?? '')));
        $original = trim((string) $original, ' .');
        if ($original === '') {
            $original = 'livrable.' . self::TYPES[$type];
        }
        return [$nom, mb_substr($original, 0, 150), null];
    }

    /** Supprime un fichier déposé (ex : la livraison a été refusée par le modèle après l'envoi) */
    public static function supprimerFichier(?string $nom): void
    {
        if ($nom !== null && preg_match(self::MOTIF_FICHIER, $nom)) {
            Stockage::supprimer(self::DOSSIER . $nom);
        }
    }

    /** Taille lisible : « 1,2 Mo » / « 350 Ko » */
    public static function taille(?string $nom): string
    {
        if ($nom === null || !preg_match(self::MOTIF_FICHIER, $nom) || !Stockage::present(self::DOSSIER . $nom)) {
            return '';
        }
        $octets = filesize(self::DOSSIER . $nom);
        return $octets >= 1048576
            ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo'
            : max(1, (int) round($octets / 1024)) . ' Ko';
    }
}
