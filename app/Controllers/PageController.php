<?php

namespace App\Controllers;

/**
 * Front office : pages simples (accueil, erreur 404).
 * L'accueil s'adapte au visiteur : présentation des 3 espaces pour un visiteur,
 * tableau de bord de SON espace pour un membre connecté (jamais le choix d'un autre rôle).
 */
class PageController extends Controller
{
    /** Exécute un COUNT(*) préparé et renvoie l'entier */
    private function compter(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Chiffres publics affichés dans le bandeau de l'accueil */
    private function statsPubliques(): array
    {
        return [
            'etudiants'  => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role = 'etudiant' AND statut = 'actif'"),
            'missions'   => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte'"),
            'offres'     => $this->compter(
                "SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
                 WHERE e.statut = 'verifiee' AND (o.date_limite IS NULL OR o.date_limite >= CURDATE())"
            ),
            'formations' => $this->compter('SELECT COUNT(*) FROM formation'),
        ];
    }

    /** Tableau de bord de l'espace du membre connecté : [libellé => valeur] + raccourcis */
    private function espaceMembre(array $user): array
    {
        $id = ['id' => $user['id']];

        return match ($user['role']) {
            'etudiant' => [
                'stats' => [
                    'Candidatures envoyées' => $this->compter('SELECT COUNT(*) FROM candidature WHERE id_etudiant = :id', $id),
                    'En attente de réponse' => $this->compter("SELECT COUNT(*) FROM candidature WHERE id_etudiant = :id AND statut = 'en_attente'", $id),
                    'Candidatures acceptées' => $this->compter("SELECT COUNT(*) FROM candidature WHERE id_etudiant = :id AND statut IN ('acceptee','livree')", $id),
                    'Réalisations au portfolio' => $this->compter('SELECT COUNT(*) FROM realisation WHERE id_etudiant = :id', $id),
                ],
                'actions' => [
                    ['missions', 'Trouver une mission', 'Parcours les besoins des clients près de chez toi.', 'search'],
                    ['portfolio', 'Mon portfolio', 'Ajoute tes réalisations pour convaincre les clients.', 'star'],
                    ['mes-candidatures', 'Mes candidatures', 'Suis tes propositions et tes paiements.', 'list'],
                    ['offres', "Offres d'emploi", 'Stages et emplois proposés par les entreprises.', 'briefcase'],
                    ['formations', 'Formations', 'Monte en compétences avec nos formations.', 'book'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écris à l\'équipe Mahara.', 'help'],
                ],
            ],
            'client' => [
                'stats' => [
                    'Missions ouvertes' => $this->compter("SELECT COUNT(*) FROM mission WHERE id_client = :id AND statut = 'ouverte'", $id),
                    'Missions en cours' => $this->compter("SELECT COUNT(*) FROM mission WHERE id_client = :id AND statut = 'en_cours'", $id),
                    'Candidatures à traiter' => $this->compter(
                        "SELECT COUNT(*) FROM candidature c JOIN mission m ON m.id_mission = c.id_mission
                         WHERE m.id_client = :id AND c.statut = 'en_attente'", $id),
                    'Missions terminées' => $this->compter("SELECT COUNT(*) FROM mission WHERE id_client = :id AND statut = 'terminee'", $id),
                ],
                'actions' => [
                    ['publier-mission', 'Publier un besoin', 'Décris ta mission, les étudiants te répondent.', 'plus'],
                    ['mes-missions', 'Mes missions', 'Modifie, démarre ou clôture tes missions.', 'list'],
                    ['candidatures-recues', 'Candidatures reçues', 'Compare les propositions et choisis ton étudiant.', 'users'],
                    ['missions', 'Toutes les missions', 'Vois ce qui se publie sur la plateforme.', 'search'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écris à l\'équipe Mahara.', 'help'],
                ],
            ],
            'recruteur' => [
                'stats' => [
                    'Offres publiées' => $this->compter(
                        'SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise WHERE e.id_recruteur = :id', $id),
                    'Offres actives' => $this->compter(
                        "SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
                         WHERE e.id_recruteur = :id AND (o.date_limite IS NULL OR o.date_limite >= CURDATE())", $id),
                    'Étudiants actifs' => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role = 'etudiant' AND statut = 'actif'"),
                ],
                'actions' => [
                    ['publier-offre', 'Publier une offre', 'Stage ou emploi : touche les étudiants tunisiens.', 'plus'],
                    ['mon-entreprise', 'Mon entreprise', 'Ta fiche entreprise et tes offres.', 'briefcase'],
                    ['offres', "Offres d'emploi", 'Toutes les offres publiées sur Mahara.', 'search'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écris à l\'équipe Mahara.', 'help'],
                ],
                'entreprise' => $this->statutEntreprise($user['id']),
            ],
            'admin' => [
                'stats' => [
                    'Comptes à valider' => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE statut = 'en_attente'"),
                    'Réclamations ouvertes' => $this->compter("SELECT COUNT(*) FROM reclamation WHERE statut IN ('en_attente','en_cours')"),
                    'Entreprises à vérifier' => $this->compter("SELECT COUNT(*) FROM entreprise WHERE statut = 'en_attente'"),
                    'Missions ouvertes' => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte'"),
                ],
                'actions' => [
                    ['dashboard', 'Back office', 'Tableau de bord d\'administration.', 'grid'],
                    ['admin-utilisateurs', 'Utilisateurs', 'Valider, suspendre ou modifier les comptes.', 'users'],
                    ['admin-reclamations', 'Réclamations', 'Répondre aux membres.', 'help'],
                    ['missions', 'Missions', 'Les missions ouvertes côté front.', 'search'],
                ],
            ],
            default => ['stats' => [], 'actions' => []],
        };
    }

    /** Statut de l'entreprise du recruteur : null (aucune), 'en_attente', 'verifiee', 'refusee' */
    private function statutEntreprise(int $idRecruteur): ?string
    {
        $stmt = $this->db->prepare('SELECT statut FROM entreprise WHERE id_recruteur = :id LIMIT 1');
        $stmt->execute(['id' => $idRecruteur]);
        $statut = $stmt->fetchColumn();
        return $statut === false ? null : (string) $statut;
    }

    // ---------- Pages publiques ----------

    public function accueil(): void
    {
        // Membre connecté : on relit son compte (rôle à jour, compte suspendu déconnecté)
        if (isLoggedIn()) {
            AuthController::requireAuth('accueil');
        }
        $user = currentUser();

        $this->renderFront('accueil', [
            'user'        => $user,
            'stats'       => $this->statsPubliques(),
            'missions'    => (new MissionController())->recentes(3),
            'espace'      => $user ? $this->espaceMembre($user) : null,
            'flash'       => takeFlash(),
        ]);
    }

    /** Page introuvable : utilisée par index.php quand la route ou la méthode n'existe pas */
    public function erreur(): void
    {
        http_response_code(404);
        $this->renderFront('404');
    }
}
