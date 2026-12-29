<?php

namespace App\Controllers;

use App\Models\Livrable;

/**
 * P4 · Téléchargement protégé d'un livrable : index.php?page=livrable&id=...
 * Seuls l'étudiant qui l'a déposé, le client de la mission et les administrateurs y ont accès.
 * Le fichier n'est jamais accessible directement par son URL (uploads/livrables/.htaccess).
 */
class LivrableController extends Controller
{
    public function telecharger(): void
    {
        AuthController::requireAuth('mes-candidatures');

        $id = (int) input($_GET, 'id');
        $livrable = $id > 0 ? Livrable::accessible($id, (int) $_SESSION['user_id'], isAdmin()) : null;
        $fichier  = $livrable['fichier'] ?? null;

        if (!$fichier || !preg_match(Livrable::MOTIF_FICHIER, $fichier, $m) || !\App\Services\Stockage::present(Livrable::DOSSIER . $fichier)) {
            http_response_code(404);
            exit('Fichier introuvable ou accès non autorisé.');
        }

        $nom = (string) ($livrable['nom_original'] ?: 'livrable.' . $m[1]);
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nom);            // nom de secours pour les anciens navigateurs

        header('Content-Type: ' . array_search($m[1], Livrable::TYPES, true));
        header('Content-Length: ' . filesize(Livrable::DOSSIER . $fichier));
        header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nom));
        header('Cache-Control: private, no-store');
        readfile(Livrable::DOSSIER . $fichier);
        exit;
    }
}
