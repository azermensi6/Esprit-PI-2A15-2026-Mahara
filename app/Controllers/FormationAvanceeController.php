<?php

namespace App\Controllers;

use App\Models\InscriptionFormation;

/**
 * Métier avancé · P5 Formations : actions autour du détail d'une formation.
 *   formation-action    (POST) : s'inscrire, terminer la formation, publier dans le forum
 *   forum-fragment      (GET)  : HTML du forum (rafraîchi toutes les 10 s par assets/js/metiers.js)
 *   certificat&code=…          : certificat imprimable (PDF via « Imprimer > Enregistrer en PDF »)
 *   verifier-certificat&code=… : vérification publique d'un certificat (anti-fraude)
 */
class FormationAvanceeController extends Controller
{
    private function formation(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id_formation, titre, duree_heures, date_debut FROM formation WHERE id_formation = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Accès au forum : étudiant inscrit ou administrateur */
    public static function peutParticiper(int $idFormation): bool
    {
        $user = currentUser();
        if ($user === null) {
            return false;
        }
        return $user['role'] === 'admin'
            || ($user['role'] === 'etudiant' && InscriptionFormation::trouver($idFormation, $user['id']) !== null);
    }

    public function action(): void
    {
        $id = (int) input($_POST, 'id_formation');
        $this->requireLogin('formation-detail', ['id' => $id]);
        $this->verifierCsrf();
        $user = currentUser();
        $formation = $this->formation($id);
        if ($formation === null) {
            $this->redirect('formations');
        }

        switch (input($_POST, 'action')) {
            case 'inscrire':
                if ($user['role'] !== 'etudiant') {
                    setFlash('danger', 'Seuls les étudiants peuvent s\'inscrire à une formation.');
                } elseif (InscriptionFormation::inscrire($id, $user['id'])) {
                    setFlash('success', 'Inscription confirmée : le forum de la formation vous est ouvert.');
                }
                break;

            case 'terminer':
                [$code, $erreur] = InscriptionFormation::terminer($id, $user['id'], $formation['date_debut'], (int) $formation['duree_heures'], $formation['titre']);
                if ($erreur !== null) {
                    setFlash('danger', $erreur);
                } else {
                    $this->redirect('certificat', ['code' => $code]);
                }
                break;

            case 'forum':
                if (!self::peutParticiper($id)) {
                    setFlash('danger', 'Inscrivez-vous à la formation pour participer au forum.');
                } else {
                    $parent = filter_var($_POST['id_parent'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $erreur = InscriptionFormation::publier($id, $user['id'], input($_POST, 'contenu'), $parent === false ? null : $parent);
                    setFlash($erreur === null ? 'success' : 'danger', $erreur ?? 'Message publié dans le forum.');
                }
                header('Location: index.php?page=formation-detail&id=' . $id . '#forum');
                exit;
        }
        $this->redirect('formation-detail', ['id' => $id]);
    }

    public function fragment(): void
    {
        $id = (int) input($_GET, 'id');
        if (!self::peutParticiper($id)) {
            http_response_code(403);
            exit;
        }
        header('Cache-Control: no-store');
        $sujets = InscriptionFormation::forum($id);
        $idFormation = $id;
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../Views/front/includes/forum.php';
    }

    public function certificat(): void
    {
        $code = strtoupper(input($_GET, 'code'));
        $this->requireLogin('certificat', []);
        $certificat = InscriptionFormation::certificat($code);
        $user = currentUser();
        if ($certificat === null || ((int) $certificat['id_etudiant'] !== $user['id'] && $user['role'] !== 'admin')) {
            setFlash('danger', 'Certificat introuvable.');
            $this->redirect('formations');
        }
        $this->renderFront('certificat', ['c' => $certificat]);
    }

    public function verifier(): void
    {
        $code = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', input($_GET, 'code')));
        $this->renderFront('verifier-certificat', [
            'code'       => $code,
            'certificat' => $code !== '' ? InscriptionFormation::certificat($code) : null,
        ]);
    }
}
