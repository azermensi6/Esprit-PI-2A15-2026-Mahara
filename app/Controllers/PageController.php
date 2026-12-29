<?php

namespace App\Controllers;

use App\Models\ImageRealisation;
use App\Services\ClientIA;
use App\Services\SmtpMailer;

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

    /**
     * API JSON de l'accueil (missions en direct) : index.php?page=missions-live&depuis=ID
     * Renvoie les missions ouvertes publiées après la mission ID (5 au plus) et le total des missions ouvertes.
     * Données publiques uniquement (titre, ville, budget, catégorie), comme la liste des missions.
     */
    public function missionsLive(): void
    {
        $depuis = filter_input(INPUT_GET, 'depuis', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $depuis = is_int($depuis) ? $depuis : 0;

        $stmt = $this->db->prepare(
            "SELECT m.id_mission, m.titre, m.ville, m.budget, c.nom AS categorie
             FROM mission m JOIN categorie c ON c.id_categorie = m.id_categorie
             WHERE m.statut = 'ouverte' AND m.id_mission > :depuis
             ORDER BY m.id_mission ASC LIMIT 5"
        );
        $stmt->bindValue('depuis', $depuis, \PDO::PARAM_INT);
        $stmt->execute();
        $missions = array_map(fn(array $m): array => [
            'id_mission' => (int) $m['id_mission'],
            'titre'      => (string) $m['titre'],
            'ville'      => (string) ($m['ville'] ?? ''),
            'budget'     => (float) $m['budget'],
            'categorie'  => (string) $m['categorie'],
        ], $stmt->fetchAll());

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'missions' => $missions,
            'total'    => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte'"),
        ], JSON_UNESCAPED_UNICODE);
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
                    ['missions', 'Trouver une mission', 'Parcourez les besoins des clients près de chez vous.', 'search'],
                    ['portfolio', 'Mon portfolio', 'Ajoutez vos réalisations pour convaincre les clients.', 'star'],
                    ['mes-candidatures', 'Mes candidatures', 'Suivez vos propositions et vos paiements.', 'list'],
                    ['offres', "Offres d'emploi", 'Stages et emplois proposés par les entreprises.', 'briefcase'],
                    ['formations', 'Formations', 'Montez en compétences avec nos formations.', 'book'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écrivez à l\'équipe Mahara.', 'help'],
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
                    ['publier-mission', 'Publier un besoin', 'Décrivez votre mission, les étudiants vous répondent.', 'plus'],
                    ['mes-missions', 'Mes missions', 'Modifiez, démarrez ou clôturez vos missions.', 'list'],
                    ['candidatures-recues', 'Candidatures reçues', 'Comparez les propositions et choisissez votre étudiant.', 'users'],
                    ['missions', 'Toutes les missions', 'Voyez ce qui se publie sur la plateforme.', 'search'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écrivez à l\'équipe Mahara.', 'help'],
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
                    ['publier-offre', 'Publier une offre', 'Stage ou emploi : touchez les étudiants tunisiens.', 'plus'],
                    ['mon-entreprise', 'Mon entreprise', 'Votre fiche entreprise et vos offres.', 'briefcase'],
                    ['offres', "Offres d'emploi", 'Toutes les offres publiées sur Mahara.', 'search'],
                    ['mes-reclamations', 'Réclamations', 'Un souci ? Écrivez à l\'équipe Mahara.', 'help'],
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

        // Catégories qui ont au moins une mission ouverte, les plus fournies d'abord (raccourcis de la liste)
        $moduleMissions = new MissionController();
        $nbParCategorie = $moduleMissions->nbOuvertesParCategorie();
        $categories = array_filter(array_map(
            fn(array $c): array => ['id' => (int) $c['id_categorie'], 'nom' => $c['nom'], 'nb' => $nbParCategorie[(int) $c['id_categorie']] ?? 0],
            $moduleMissions->categories()
        ), fn(array $c): bool => $c['nb'] > 0);
        usort($categories, fn(array $a, array $b): int => $b['nb'] <=> $a['nb']);

        $this->renderFront('accueil', [
            'user'        => $user,
            'missions'    => $moduleMissions->recentes(5),
            'categories'  => array_slice($categories, 0, 6),
            'galerie'     => ImageRealisation::galerie(6),
            // Formations et stages : pour les étudiants et les visiteurs
            'formations'  => in_array($user['role'] ?? null, [null, 'etudiant'], true) ? (new FormationController())->aVenir(3) : [],
            'offres'      => in_array($user['role'] ?? null, [null, 'etudiant'], true) ? (new OffreController())->recentesPubliques(3) : [],
            'derniereMission' => $this->compter("SELECT COALESCE(MAX(id_mission), 0) FROM mission WHERE statut = 'ouverte'"),
            'espace'      => $user ? $this->espaceMembre($user) : null,
            'flash'       => takeFlash(),
        ]);
    }

    /** index.php?page=confidentialite : politique de confidentialité, selon les services réellement configurés */
    public function confidentialite(): void
    {
        $config = new SmtpMailer();
        $this->renderFront('confidentialite', [
            'serviceIA' => (new ClientIA())->disponible() ? (string) parse_url($config->configValue('MAHARA_IA_URL'), PHP_URL_HOST) : null,
            'emails'    => $config->configured(),
        ]);
    }

    /** Page introuvable : utilisée par index.php quand la route ou la méthode n'existe pas */
    public function erreur(): void
    {
        http_response_code(404);
        $this->renderFront('404');
    }
}
