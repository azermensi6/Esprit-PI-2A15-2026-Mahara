<?php

namespace App\Controllers;

use App\Models\Notification;

/**
 * Back office · P2 métier avancé : vérification des organismes (municipalités, associations).
 * Un client vérifié peut publier des missions citoyennes bénévoles (points + badge « Citoyen engagé »).
 */
class OrganismeController extends Controller
{
    public function liste(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-organismes';
        $this->title = 'Organismes (missions citoyennes) | Mahara Admin';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $id = (int) input($_POST, 'id_utilisateur');
            $decision = input($_POST, 'decision');
            if (in_array($decision, ['verifie', 'refuse'], true)) {
                $stmt = $this->db->prepare("UPDATE utilisateur SET organisme = :d WHERE id_utilisateur = :id AND role = 'client' AND organisme <> 'aucun'");
                $stmt->execute(['d' => $decision, 'id' => $id]);
                if ($stmt->rowCount() > 0) {
                    Notification::envoyer($id, 'info', $decision === 'verifie'
                        ? '🏛️ Votre organisme est vérifié : vous pouvez publier des missions citoyennes.'
                        : 'Votre demande de statut organisme a été refusée. Vous pouvez la refaire avec plus de précisions.',
                        $decision === 'verifie' ? 'index.php?page=publier-mission' : 'index.php?page=parametres');
                    setFlash('success', $decision === 'verifie' ? 'Organisme vérifié.' : 'Demande refusée.');
                }
            }
            $this->redirect('admin-organismes');
        }

        $organismes = $this->db->query(
            "SELECT u.id_utilisateur, u.prenom, u.nom, u.email, u.organisme, u.nom_organisme,
                    (SELECT COUNT(*) FROM mission m WHERE m.id_client = u.id_utilisateur AND m.type_mission = 'citoyenne') AS nb_citoyennes
             FROM utilisateur u WHERE u.role = 'client' AND u.organisme <> 'aucun'
             ORDER BY FIELD(u.organisme, 'demande', 'verifie', 'refuse'), u.nom_organisme"
        )->fetchAll();

        $this->render('organismes', ['organismes' => $organismes, 'flash' => takeFlash()]);
    }
}
