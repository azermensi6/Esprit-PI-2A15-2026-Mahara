<?php

namespace App\Controllers;

use App\Models\ImageRealisation;
use App\Models\Confiance;
use App\Models\Tunisie;

/**
 * Métier avancé (P3 recrutement / P4) · Note de confiance des freelances visible par les recruteurs et clients.
 *   index.php?page=talents              annuaire des étudiants, triés par note de confiance (filtres compétence, ville)
 *   index.php?page=profil-etudiant&id=  profil public : note de confiance détaillée, avis, réalisations, badges
 * Correction de conception : les offres d'emploi n'ont pas de candidatures dans la base ; le recruteur
 * repère donc les talents ici, à partir de signaux vérifiés (avis après paiement, missions réussies, carte vérifiée).
 */
class TalentController extends Controller
{
    public function annuaire(): void
    {
        $this->requireFrontRole(['recruteur', 'client', 'admin'], 'talents');

        $competence = (int) input($_GET, 'competence');
        $ville = input($_GET, 'ville');
        $sql = "SELECT u.id_utilisateur, u.prenom, u.nom, u.ville,
                       GROUP_CONCAT(DISTINCT c.nom ORDER BY c.nom SEPARATOR ', ') AS competences,
                       COUNT(DISTINCT r.id_realisation) AS nb_realisations
                FROM utilisateur u
                LEFT JOIN realisation r ON r.id_etudiant = u.id_utilisateur
                LEFT JOIN competence c ON c.id_competence = r.id_competence
                WHERE u.role = 'etudiant' AND u.statut = 'actif'";
        $params = [];
        if ($competence > 0) {
            $sql .= ' AND EXISTS (SELECT 1 FROM realisation r2 WHERE r2.id_etudiant = u.id_utilisateur AND r2.id_competence = :comp)';
            $params['comp'] = $competence;
        }
        if ($ville !== '' && isset(Tunisie::VILLES[$ville])) {
            $sql .= ' AND u.ville = :ville';
            $params['ville'] = Tunisie::VILLES[$ville][0];
        }
        $sql .= ' GROUP BY u.id_utilisateur LIMIT 60';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $talents = $stmt->fetchAll();

        foreach ($talents as &$t) {
            $t['confiance'] = Confiance::pour((int) $t['id_utilisateur']);
        }
        unset($t);
        usort($talents, fn($a, $b) => $b['confiance']['score'] <=> $a['confiance']['score']);

        $this->renderFront('talents', [
            'talents'     => $talents,
            'competences' => $this->db->query('SELECT id_competence, nom FROM competence ORDER BY nom')->fetchAll(),
            'villes'      => Tunisie::listeVilles(),
            'filtres'     => ['competence' => $competence, 'ville' => $ville],
        ]);
    }

    public function profil(): void
    {
        $id = (int) input($_GET, 'id');
        $this->requireLogin('profil-etudiant', ['id' => $id]);
        $user = currentUser();
        if ($user['role'] === 'etudiant' && $user['id'] !== $id) {
            setFlash('danger', 'Vous pouvez seulement voir votre propre profil public.');
            $this->redirect('portfolio');
        }

        $stmt = $this->db->prepare("SELECT id_utilisateur, prenom, nom, ville, date_inscription FROM utilisateur WHERE id_utilisateur = :id AND role = 'etudiant'");
        $stmt->execute(['id' => $id]);
        $etudiant = $stmt->fetch();
        if (!$etudiant) {
            setFlash('danger', 'Profil introuvable.');
            $this->redirect('accueil');
        }

        $stmt = $this->db->prepare(
            'SELECT r.id_realisation, r.titre, r.lien, r.date_realisation, c.nom AS competence FROM realisation r
             JOIN competence c ON c.id_competence = r.id_competence WHERE r.id_etudiant = :id ORDER BY r.date_realisation DESC, r.id_realisation DESC LIMIT 12'
        );
        $stmt->execute(['id' => $id]);

        $this->renderFront('profil-etudiant', [
            'etudiant'     => $etudiant,
            'confiance'    => Confiance::pour($id),
            'avis'         => Confiance::avis($id),
            'realisations' => $stmt->fetchAll(),
            'images'       => ImageRealisation::deLEtudiant($id),
            'recompenses'  => (new PortfolioController())->recompenses($id),
            'estMoi'       => $user['id'] === $id,
        ]);
    }
}
