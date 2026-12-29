<?php

namespace App\Models;

use App\Services\FichierPrive;
use App\Services\Stockage;
use PDOException;

/**
 * Photo de profil d'un membre (utilisateur.photo). Sans photo, les pages affichent ses initiales.
 * Le fichier est renommé au hasard et son vrai type est lu dans son contenu (voir FichierPrive::recevoir).
 */
class PhotoProfil extends Model
{
    public const DOSSIER    = 'uploads/photos';
    public const TAILLE_MAX = 2097152;   // 2 Mo
    public const TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Photos déjà lues pendant cette page : [id_utilisateur => fichier ou null] */
    private static array $cache = [];

    private static function dossier(): string
    {
        return dirname(__DIR__, 2) . '/' . self::DOSSIER . '/';
    }

    /** Nom du fichier de la photo, ou null (pas de photo, fichier perdu ou colonne pas encore créée) */
    public static function pour(int $idUtilisateur): ?string
    {
        if (!array_key_exists($idUtilisateur, self::$cache)) {
            try {
                $stmt = self::db()->prepare('SELECT photo FROM utilisateur WHERE id_utilisateur = :id');
                $stmt->execute(['id' => $idUtilisateur]);
                $nom = $stmt->fetchColumn() ?: null;
            } catch (PDOException) {
                $nom = null;
            }
            self::$cache[$idUtilisateur] = $nom !== null && preg_match(FichierPrive::MOTIF_NOM, $nom) && Stockage::present(self::dossier() . $nom) ? $nom : null;
        }
        return self::$cache[$idUtilisateur];
    }

    /** Enregistre la nouvelle photo ($_FILES['photo']). Renvoie null si tout va bien, sinon le message d'erreur. */
    public static function changer(int $idUtilisateur, mixed $fichier): ?string
    {
        if (is_array($fichier) && ($fichier['error'] ?? null) === UPLOAD_ERR_OK) {
            $taille = @getimagesize($fichier['tmp_name']);
            if ($taille === false) {
                return 'La photo doit être une image JPG, PNG ou WEBP.';
            }
            if ($taille[0] < 64 || $taille[1] < 64) {
                return 'La photo est trop petite : au moins 64 × 64 pixels.';
            }
        }
        [$nom, , $erreur] = FichierPrive::recevoir($fichier, self::dossier(), self::TAILLE_MAX, self::TYPES, 'photo');
        if ($nom === null) {
            return $erreur ?? 'Choisissez une photo.';
        }
        $ancienne = self::pour($idUtilisateur);
        if (!self::enregistrer($idUtilisateur, $nom)) {
            FichierPrive::supprimer($nom, self::dossier());
            return 'La photo n\'a pas pu être enregistrée : un administrateur doit exécuter « photo-profil » dans Mise à jour de la base.';
        }
        FichierPrive::supprimer($ancienne, self::dossier());
        return null;
    }

    /** Retire la photo (retour aux initiales) */
    public static function retirer(int $idUtilisateur): void
    {
        $ancienne = self::pour($idUtilisateur);
        if (self::enregistrer($idUtilisateur, null)) {
            FichierPrive::supprimer($ancienne, self::dossier());
        }
    }

    /** Supprime seulement le fichier (le compte vient d'être supprimé de la base) */
    public static function supprimerFichier(?string $nom): void
    {
        FichierPrive::supprimer($nom, self::dossier());
    }

    private static function enregistrer(int $idUtilisateur, ?string $nom): bool
    {
        try {
            self::db()->prepare('UPDATE utilisateur SET photo = :p WHERE id_utilisateur = :id')->execute(['p' => $nom, 'id' => $idUtilisateur]);
            self::$cache[$idUtilisateur] = $nom;
            return true;
        } catch (PDOException) {
            return false;
        }
    }
}
