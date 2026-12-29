<?php

namespace App\Models;

use App\Services\FichierPrive;
use App\Services\Stockage;
use PDOException;

/**
 * Image d'une réalisation du portfolio (realisation.image) et galerie de la page d'accueil.
 * La galerie est publique : une image n'y apparaît que si l'étudiant l'a demandé (visible_accueil),
 * que son compte est actif, et son nom n'est jamais affiché.
 */
class ImageRealisation extends Model
{
    public const DOSSIER    = 'uploads/realisations';
    public const TAILLE_MAX = 4194304;   // 4 Mo
    public const TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private static function dossier(): string
    {
        return dirname(__DIR__, 2) . '/' . self::DOSSIER . '/';
    }

    /** Adresse de l'image, ou null (pas d'image ou fichier perdu) */
    public static function url(?string $nom): ?string
    {
        return $nom !== null && preg_match(FichierPrive::MOTIF_NOM, $nom) && Stockage::present(self::dossier() . $nom) ? self::DOSSIER . '/' . $nom : null;
    }

    /** Vérifie et range l'image envoyée. Renvoie [nom du fichier ou null, message d'erreur ou null] */
    public static function recevoir(mixed $fichier): array
    {
        if (is_array($fichier) && ($fichier['error'] ?? null) === UPLOAD_ERR_OK) {
            $taille = @getimagesize($fichier['tmp_name']);
            if ($taille === false) {
                return [null, 'Choisissez une image JPG, PNG ou WEBP.'];
            }
            if ($taille[0] < 400 || $taille[1] < 300) {
                return [null, 'L\'image est trop petite : au moins 400 × 300 pixels.'];
            }
            // Le navigateur retire déjà la position GPS (realisation-image.js) ; sans JavaScript, on refuse la photo
            if ($taille[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') && !empty((@exif_read_data($fichier['tmp_name']) ?: [])['GPSLatitude'])) {
                return [null, 'Cette photo contient votre position GPS : retirez-la ou envoyez une capture d\'écran.'];
            }
        }
        [$nom, , $erreur] = FichierPrive::recevoir($fichier, self::dossier(), self::TAILLE_MAX, self::TYPES, 'image');
        return [$nom, $erreur];
    }

    /** Enregistre l'image et le choix d'affichage ; false si la base n'est pas à jour (database/realisation-image.sql) */
    public static function enregistrer(int $idRealisation, ?string $nom, bool $visible): bool
    {
        try {
            return self::db()->prepare('UPDATE realisation SET image = :i, visible_accueil = :v WHERE id_realisation = :id')
                ->execute(['i' => $nom, 'v' => $nom !== null && $visible ? 1 : 0, 'id' => $idRealisation]);
        } catch (PDOException) {
            return false;
        }
    }

    /** Modération : l'image quitte la page d'accueil mais reste dans le portfolio */
    public static function retirerAccueil(int $idRealisation): void
    {
        self::db()->prepare('UPDATE realisation SET visible_accueil = 0 WHERE id_realisation = :id')->execute(['id' => $idRealisation]);
    }

    public static function supprimerFichier(?string $nom): void
    {
        FichierPrive::supprimer($nom, self::dossier());
    }

    /** Images d'un étudiant : [id_realisation => fichier] */
    public static function deLEtudiant(int $idEtudiant): array
    {
        try {
            $stmt = self::db()->prepare('SELECT id_realisation, image FROM realisation WHERE id_etudiant = :id AND image IS NOT NULL');
            $stmt->execute(['id' => $idEtudiant]);
            return $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
        } catch (PDOException) {
            return [];
        }
    }

    public static function de(int $idRealisation): ?string
    {
        try {
            $stmt = self::db()->prepare('SELECT image FROM realisation WHERE id_realisation = :id');
            $stmt->execute(['id' => $idRealisation]);
            return $stmt->fetchColumn() ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    /** Galerie de l'accueil : titre, compétence, image et proportions, jamais l'auteur */
    public static function galerie(int $nombre = 6): array
    {
        try {
            $lignes = self::db()->query(
                "SELECT r.titre, r.image, c.nom AS competence FROM realisation r
                 JOIN competence c  ON c.id_competence = r.id_competence
                 JOIN utilisateur u ON u.id_utilisateur = r.id_etudiant
                 WHERE r.visible_accueil = 1 AND r.image IS NOT NULL AND u.statut = 'actif'
                 ORDER BY r.id_realisation DESC LIMIT 24"
            )->fetchAll();
        } catch (PDOException) {
            return [];
        }
        $galerie = [];
        foreach ($lignes as $l) {
            $url    = self::url($l['image']);
            $taille = $url !== null ? @getimagesize(self::dossier() . $l['image']) : false;
            if ($taille === false) {
                continue;
            }
            $galerie[] = ['titre' => $l['titre'], 'competence' => $l['competence'], 'url' => $url,
                          'largeur' => $taille[0], 'hauteur' => $taille[1],
                          'ratio' => round(max(0.7, min(1.9, $taille[0] / $taille[1])), 2)];
            if (count($galerie) === $nombre) {
                break;
            }
        }
        return $galerie;
    }
}
