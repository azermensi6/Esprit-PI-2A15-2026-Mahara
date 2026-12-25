<?php

namespace App\Controllers;

/**
 * Back office : recherche globale (barre de recherche de l'en-tête).
 * Cherche le mot-clé dans les utilisateurs, missions, entreprises, offres,
 * formations et réclamations, et renvoie vers la fiche de chaque résultat.
 * Requêtes préparées ; chaque marqueur n'est utilisé qu'une fois
 * (la connexion de l'équipe utilise de vraies requêtes préparées).
 */
class RechercheController extends Controller
{
    protected string $page = 'admin-recherche';
    protected string $title = 'Recherche | Mahara Admin';

    /** Nombre maximum de résultats affichés par catégorie */
    private const LIMITE = 10;

    public function index(): void
    {
        $this->requireAdmin();

        $q       = trim((string) input($_GET, 'q'));
        $groupes = [];

        if (mb_strlen($q) >= 2) {
            // % et _ tapés par l'admin sont cherchés tels quels
            $like = '%' . addcslashes($q, '%_\\') . '%';

            $groupes = [
                'Utilisateurs' => $this->chercher(
                    "SELECT id_utilisateur AS id, CONCAT(prenom, ' ', nom) AS titre, CONCAT(email, ' · ', role, ' · ', statut) AS detail
                       FROM utilisateur
                      WHERE nom LIKE :k1 OR prenom LIKE :k2 OR email LIKE :k3 OR CONCAT(prenom, ' ', nom) LIKE :k4
                      ORDER BY nom, prenom", $like, 4,
                    fn (array $r) => 'index.php?page=admin-utilisateur-form&id=' . $r['id']),

                'Missions' => $this->chercher(
                    "SELECT id_mission AS id, titre, CONCAT(COALESCE(ville, '—'), ' · ', budget, ' TND · ', statut) AS detail
                       FROM mission
                      WHERE titre LIKE :k1 OR description LIKE :k2 OR ville LIKE :k3
                      ORDER BY date_publication DESC", $like, 3,
                    fn (array $r) => 'index.php?page=admin-mission-form&id=' . $r['id']),

                'Entreprises' => $this->chercher(
                    "SELECT id_entreprise AS id, nom AS titre, CONCAT(COALESCE(secteur, '—'), ' · ', COALESCE(ville, '—'), ' · ', statut) AS detail
                       FROM entreprise
                      WHERE nom LIKE :k1 OR secteur LIKE :k2 OR ville LIKE :k3
                      ORDER BY nom", $like, 3,
                    fn (array $r) => 'index.php?page=admin-entreprise-form&id=' . $r['id']),

                'Offres d\'emploi' => $this->chercher(
                    "SELECT o.id_offre AS id, o.titre, CONCAT(e.nom, ' · ', o.type_offre, ' · ', COALESCE(o.ville, '—')) AS detail
                       FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
                      WHERE o.titre LIKE :k1 OR o.description LIKE :k2 OR o.ville LIKE :k3 OR e.nom LIKE :k4
                      ORDER BY o.date_publication DESC", $like, 4,
                    fn (array $r) => 'index.php?page=admin-offre-form&id=' . $r['id']),

                'Formations' => $this->chercher(
                    "SELECT f.id_formation AS id, f.titre, CONCAT(c.nom, ' · ', f.niveau, ' · ', f.prix, ' TND') AS detail
                       FROM formation f JOIN categorie_formation c ON c.id_categorie_formation = f.id_categorie_formation
                      WHERE f.titre LIKE :k1 OR f.description LIKE :k2 OR c.nom LIKE :k3
                      ORDER BY f.titre", $like, 3,
                    fn (array $r) => 'index.php?page=admin-formation-form&id=' . $r['id']),

                'Réclamations' => $this->chercher(
                    "SELECT r.id_reclamation AS id, r.sujet AS titre, CONCAT(u.prenom, ' ', u.nom, ' · ', r.type_probleme, ' · ', r.statut) AS detail
                       FROM reclamation r JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                      WHERE r.sujet LIKE :k1 OR r.description LIKE :k2 OR u.nom LIKE :k3 OR u.prenom LIKE :k4
                      ORDER BY r.date_reclamation DESC", $like, 4,
                    fn (array $r) => 'index.php?page=admin-reclamation-form&id=' . $r['id']),
            ];
        }

        $this->render('recherche', [
            'q'       => $q,
            'groupes' => array_filter($groupes),
            'total'   => array_sum(array_map('count', $groupes)),
        ]);
    }

    /**
     * Exécute une recherche : les marqueurs :k1 … :kN reçoivent tous le même motif LIKE.
     * @return array<int, array{titre:string, detail:string, href:string}>
     */
    private function chercher(string $sql, string $like, int $nbMarqueurs, callable $lien): array
    {
        $params = [];
        for ($i = 1; $i <= $nbMarqueurs; $i++) {
            $params['k' . $i] = $like;
        }
        try {
            $stmt = $this->db->prepare($sql . ' LIMIT ' . self::LIMITE);
            $stmt->execute($params);
        } catch (\PDOException $e) {
            return [];   // table d'un module absente : on ignore cette catégorie
        }
        return array_map(fn (array $r) => [
            'titre'  => (string) $r['titre'],
            'detail' => (string) ($r['detail'] ?? ''),
            'href'   => $lien($r),
        ], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }
}
