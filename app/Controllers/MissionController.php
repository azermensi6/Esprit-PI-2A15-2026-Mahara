<?php

namespace App\Controllers;

use App\Models\Lieu;
use App\Models\Matching;
use App\Models\Notification;

/**
 * Front office · P2 Missions : liste publique des missions, publication et suivi par le client.
 * Requêtes préparées uniquement ; jeton CSRF vérifié à chaque envoi de formulaire.
 */
class MissionController extends Controller
{
    public const STATUTS = ['ouverte' => 'Ouverte', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
    public const TRIS    = ['recent' => 'Plus récentes', 'budget_asc' => 'Budget croissant', 'budget_desc' => 'Budget décroissant'];
    private const PAR_PAGE = 6;

    /** Métier avancé : une mission ne peut être « urgente » que si son délai est de 3 jours au plus */
    public const DELAI_URGENT_MAX = 3;
    /** Métier avancé : points proposés pour une mission citoyenne (selon l'effort demandé) */
    public const POINTS_CITOYENS = [20 => 'Petite action (20 points)', 50 => 'Demi-journée (50 points)', 100 => 'Journée ou plus (100 points)'];

    /**
     * Urgence « active » : la mission est marquée urgente ET son délai n'est pas encore écoulé.
     * Une mission urgente oubliée ne reste donc pas éternellement en tête de liste.
     */
    private const URGENTE_ACTIVE = '(m.urgente = 1 AND m.date_publication >= NOW() - INTERVAL m.delai_jours DAY)';

    // ==============================================================
    // ACCÈS AUX DONNÉES
    // ==============================================================

    public function categories(): array
    {
        return $this->db->query('SELECT id_categorie, nom FROM categorie ORDER BY nom')->fetchAll();
    }

    /** Missions ouvertes, filtrées (mot-clé, catégories, ville, budget max) et triées */
    public function rechercher(array $f): array
    {
        $sql = "SELECT m.*, c.nom AS categorie, CONCAT(u.prenom, ' ', u.nom) AS client,
                       u.nom_organisme, " . self::URGENTE_ACTIVE . " AS urgente_active
                FROM mission m
                JOIN categorie c   ON c.id_categorie = m.id_categorie
                JOIN utilisateur u ON u.id_utilisateur = m.id_client
                WHERE m.statut = 'ouverte'";
        $params = [];

        if (($f['type'] ?? '') === 'citoyenne') {                     // métier avancé : filtre missions citoyennes
            $sql .= " AND m.type_mission = 'citoyenne'";
        } elseif (($f['type'] ?? '') === 'urgente') {
            $sql .= ' AND ' . self::URGENTE_ACTIVE;
        }

        if ($f['q'] !== '') {
            $sql .= ' AND (m.titre LIKE :q1 OR m.description LIKE :q2 OR c.nom LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $f['q'] . '%';
        }
        if ($f['categories'] !== []) {
            $marques = [];
            foreach ($f['categories'] as $i => $id) {
                $marques[] = ':cat' . $i;
                $params['cat' . $i] = $id;
            }
            $sql .= ' AND m.id_categorie IN (' . implode(',', $marques) . ')';
        }
        if ($f['ville'] !== '') {
            $sql .= ' AND m.ville = :ville';
            $params['ville'] = $f['ville'];
        }
        if ($f['budget'] !== '') {
            $sql .= ' AND m.budget <= :budget';
            $params['budget'] = (float) $f['budget'];
        }
        // Métier avancé : les missions urgentes (encore dans leur délai) passent toujours en premier
        $sql .= ' ORDER BY urgente_active DESC, ' . match ($f['tri']) {
            'budget_asc'  => 'm.budget ASC',
            'budget_desc' => 'm.budget DESC',
            default       => 'm.date_publication DESC',
        };

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Les N dernières missions ouvertes (accueil) */
    public function recentes(int $n = 3): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, c.nom AS categorie, " . self::URGENTE_ACTIVE . " AS urgente_active FROM mission m
             JOIN categorie c ON c.id_categorie = m.id_categorie
             WHERE m.statut = 'ouverte' ORDER BY urgente_active DESC, m.date_publication DESC LIMIT :n"
        );
        $stmt->bindValue('n', $n, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Jointure du module : nombre de missions ouvertes par catégorie [id_categorie => nb] */
    public function nbOuvertesParCategorie(): array
    {
        $lignes = $this->db->query(
            "SELECT c.id_categorie, COUNT(m.id_mission) AS nb FROM categorie c
             LEFT JOIN mission m ON m.id_categorie = c.id_categorie AND m.statut = 'ouverte'
             GROUP BY c.id_categorie"
        )->fetchAll();
        return array_map('intval', array_column($lignes, 'nb', 'id_categorie'));
    }

    public function villes(): array
    {
        return $this->db->query(
            "SELECT DISTINCT ville FROM mission WHERE statut = 'ouverte' AND ville IS NOT NULL AND ville <> '' ORDER BY ville"
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** Missions d'un client avec le nombre de candidatures reçues */
    public function duClient(int $idClient): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nom AS categorie, COUNT(ca.id_candidature) AS nb_candidatures
             FROM mission m
             JOIN categorie c ON c.id_categorie = m.id_categorie
             LEFT JOIN candidature ca ON ca.id_mission = m.id_mission
             WHERE m.id_client = :id
             GROUP BY m.id_mission
             ORDER BY m.date_publication DESC'
        );
        $stmt->execute(['id' => $idClient]);
        return $stmt->fetchAll();
    }

    /** Mission appartenant au client (null sinon) */
    private function findDuClient(int $idMission, int $idClient): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM mission WHERE id_mission = :m AND id_client = :c');
        $stmt->execute(['m' => $idMission, 'c' => $idClient]);
        return $stmt->fetch() ?: null;
    }

    /** Ids des missions auxquelles l'étudiant a déjà postulé */
    private function missionsPostulees(int $idEtudiant): array
    {
        $stmt = $this->db->prepare('SELECT id_mission FROM candidature WHERE id_etudiant = :id');
        $stmt->execute(['id' => $idEtudiant]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Validation du formulaire de mission : [champ => message] */
    private function valider(array $d, array $idsCategories): array
    {
        $errors = [];
        $longueur = mb_strlen($d['titre']);
        if ($longueur < 5 || $longueur > 120) {
            $errors['titre'] = 'Le titre doit contenir entre 5 et 120 caractères.';
        }
        if (!in_array((int) $d['id_categorie'], $idsCategories, true)) {
            $errors['id_categorie'] = 'Choisissez une catégorie.';
        }
        if ($d['ville'] !== '' && !preg_match('/^[\p{L} \'-]{2,60}$/u', $d['ville'])) {
            $errors['ville'] = 'La ville ne doit contenir que des lettres (2 à 60).';
        }
        if ($d['type_mission'] === 'citoyenne') {
            if (!isset(self::POINTS_CITOYENS[(int) $d['points']])) {
                $errors['points'] = 'Choisissez le nombre de points de la mission citoyenne.';
            }
        } elseif (!is_numeric($d['budget']) || (float) $d['budget'] < 10 || (float) $d['budget'] > 100000) {
            $errors['budget'] = 'Le budget doit être compris entre 10 et 100 000 TND.';
        }
        if ($d['urgente'] === '1' && (int) $d['delai_jours'] > self::DELAI_URGENT_MAX) {
            $errors['urgente'] = 'Une mission urgente doit avoir un délai de ' . self::DELAI_URGENT_MAX . ' jours au plus.';
        }
        if (filter_var($d['delai_jours'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]) === false) {
            $errors['delai_jours'] = 'Le délai doit être un nombre de jours entre 1 et 365.';
        }
        if (mb_strlen($d['description']) < 20) {
            $errors['description'] = 'Décrivez votre besoin en au moins 20 caractères.';
        }
        return $errors;
    }

    /**
     * Métier avancé : à la publication, les étudiants dont le portfolio correspond à la catégorie
     * (ou tous les étudiants actifs pour une mission urgente / citoyenne) reçoivent une notification.
     */
    private function notifierEtudiants(int $idMission, array $v): void
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT r.id_etudiant FROM realisation r
             JOIN categorie_competence cc ON cc.id_competence = r.id_competence
             JOIN utilisateur u ON u.id_utilisateur = r.id_etudiant AND u.statut = 'actif'
             WHERE cc.id_categorie = :cat LIMIT 50"
        );
        $stmt->execute(['cat' => $v['cat']]);
        $ids = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        if ($v['urgente'] || $v['type'] === 'citoyenne') {
            $ids = array_unique(array_merge($ids, $this->db->query(
                "SELECT id_utilisateur FROM utilisateur WHERE role = 'etudiant' AND statut = 'actif' LIMIT 100"
            )->fetchAll(\PDO::FETCH_COLUMN)));
        }
        $prefixe = $v['type'] === 'citoyenne' ? '🏛️ Mission citoyenne' : ($v['urgente'] ? '🔥 Mission urgente' : 'Nouvelle mission pour vous');
        foreach ($ids as $idEtudiant) {
            Notification::envoyer((int) $idEtudiant, 'mission', $prefixe . ' : « ' . $v['titre'] . ' »' . ($v['ville'] ? ' à ' . $v['ville'] : ''),
                'index.php?page=postuler&id_mission=' . $idMission);
        }
    }

    // ==============================================================
    // PAGES
    // ==============================================================

    /** index.php?page=missions : toutes les missions ouvertes (page publique, un compte est demandé pour postuler) */
    public function liste(): void
    {
        if (isLoggedIn()) {                              // membre : compte relu (rôle à jour, compte suspendu déconnecté)
            $this->requireLogin('missions', $_GET);
        }

        $cats = $_GET['cat'] ?? [];
        $filtres = [
            'q'          => input($_GET, 'q'),
            'categories' => is_array($cats) ? array_values(array_filter(array_map('intval', $cats))) : [],
            'ville'      => input($_GET, 'ville'),
            'budget'     => is_numeric(input($_GET, 'budget')) ? input($_GET, 'budget') : '',
            'tri'        => isset(self::TRIS[input($_GET, 'tri')]) || input($_GET, 'tri') === 'pertinence' ? input($_GET, 'tri') : 'recent',
            'type'       => in_array(input($_GET, 'type'), ['citoyenne', 'urgente'], true) ? input($_GET, 'type') : '',
        ];
        $missions = $this->rechercher($filtres);

        // Métier avancé · matching : pour un étudiant, chaque mission reçoit un score expliqué
        $user = currentUser();
        $role = $user['role'] ?? null;                   // null = visiteur
        $scores = [];
        $recommandees = [];
        if ($role === 'etudiant') {
            $profil = Matching::profil($user['id']);
            foreach ($missions as $m) {
                $scores[(int) $m['id_mission']] = Matching::score($m, $profil);
            }
            if ($filtres['tri'] === 'pertinence') {
                usort($missions, fn($a, $b) => $scores[(int) $b['id_mission']]['score'] <=> $scores[(int) $a['id_mission']]['score']);
            }
            $postuleesIds = $this->missionsPostulees($user['id']);
            $candidates = array_filter($missions, fn($m) => !in_array((int) $m['id_mission'], $postuleesIds, true)
                && $scores[(int) $m['id_mission']]['score'] >= 40);
            usort($candidates, fn($a, $b) => $scores[(int) $b['id_mission']]['score'] <=> $scores[(int) $a['id_mission']]['score']);
            $recommandees = array_slice($candidates, 0, 3);
        }

        $total = count($missions);
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));
        $p     = min(max(1, (int) input($_GET, 'p')), $pages);

        $this->renderFront('missions', [
            'scores'       => $scores,
            'recommandees' => $recommandees,
            'villeConnue'  => isset($profil) && $profil['ville'] !== null,
            'missions'   => array_slice($missions, ($p - 1) * self::PAR_PAGE, self::PAR_PAGE),
            'total'      => $total,
            'p'          => $p,
            'pages'      => $pages,
            'filtres'    => $filtres,
            'categories' => $this->categories(),
            'nbParCategorie' => $this->nbOuvertesParCategorie(),
            'villes'     => $this->villes(),
            'tris'       => self::TRIS,
            'role'       => $role,
            'postulees'  => $role === 'etudiant' ? $this->missionsPostulees($user['id']) : [],
            'flash'      => takeFlash(),
        ]);
    }

    /** index.php?page=publier-mission (&id=3 pour modifier) : réservé aux clients */
    public function publier(): void
    {
        $this->requireFrontRole(['client'], 'publier-mission', $_GET);
        $idClient = (int) $_SESSION['user_id'];

        $id      = (int) input($_GET, 'id');
        $mission = $id > 0 ? $this->findDuClient($id, $idClient) : null;
        if ($id > 0 && ($mission === null || $mission['statut'] !== 'ouverte')) {
            setFlash('danger', 'Seule une mission ouverte qui vous appartient peut être modifiée.');
            $this->redirect('mes-missions');
        }

        $categories    = $this->categories();
        $idsCategories = array_map(fn($c) => (int) $c['id_categorie'], $categories);
        $champs = ['titre', 'id_categorie', 'ville', 'budget', 'delai_jours', 'description', 'urgente', 'type_mission', 'points'];
        $old    = array_fill_keys($champs, '');
        $old['type_mission'] = 'standard';
        // Métier avancé · Google Maps : lieu exact d'une mission sur place
        $old += ['lieu' => 'distance', 'latitude' => '', 'longitude' => '', 'adresse' => ''];
        autoriserService('cartes');
        if ($mission) {
            foreach ($champs as $c) {
                $old[$c] = (string) $mission[$c];
            }
            $old['budget'] = (string) (0 + $mission['budget']);
            if (Lieu::aUnLieu($mission)) {
                $old = ['lieu' => 'sur_place', 'latitude' => (string) (0 + $mission['latitude']),
                        'longitude' => (string) (0 + $mission['longitude']), 'adresse' => (string) $mission['adresse']] + $old;
            }
        }
        $errors = [];

        // Métier avancé · missions citoyennes : réservées aux municipalités / associations vérifiées par l'admin
        $stmt = $this->db->prepare('SELECT organisme, nom_organisme FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $idClient]);
        $organisme = $stmt->fetch() ?: ['organisme' => 'aucun', 'nom_organisme' => null];
        $estOrganisme = $organisme['organisme'] === 'verifie';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            foreach ($champs as $c) {
                $old[$c] = input($_POST, $c);
            }
            $old['urgente'] = $old['urgente'] === '1' ? '1' : '0';
            // Le type « citoyenne » n'est accepté que pour un organisme vérifié (jamais depuis le formulaire seul)
            $old['type_mission'] = $estOrganisme && $old['type_mission'] === 'citoyenne' ? 'citoyenne' : 'standard';
            if ($old['type_mission'] === 'citoyenne') {
                $old['budget'] = '0';                                  // bénévole : aucun paiement
            }
            $errors = $this->valider($old, $idsCategories);
            foreach (['lieu', 'latitude', 'longitude', 'adresse'] as $c) {
                $old[$c] = input($_POST, $c);
            }
            [$latitude, $longitude, $adresse, $erreurLieu] = Lieu::depuisFormulaire($old);
            if ($erreurLieu !== null) {
                $errors['lieu'] = $erreurLieu;
            }

            if ($errors === []) {
                $citoyenne = $old['type_mission'] === 'citoyenne';
                $valeurs = [
                    'titre' => $old['titre'], 'description' => $old['description'],
                    'budget' => $citoyenne ? 0 : (float) $old['budget'], 'delai' => (int) $old['delai_jours'],
                    'ville' => $old['ville'] !== '' ? $old['ville'] : null, 'cat' => (int) $old['id_categorie'],
                    'client' => $idClient, 'urgente' => (int) $old['urgente'],
                    'type' => $old['type_mission'], 'points' => $citoyenne ? (int) $old['points'] : 0,
                    'adresse' => $adresse, 'lat' => $latitude, 'lng' => $longitude,
                ];
                if ($mission) {
                    $stmt = $this->db->prepare(
                        'UPDATE mission SET titre = :titre, description = :description, budget = :budget,
                                delai_jours = :delai, ville = :ville, id_categorie = :cat,
                                urgente = :urgente, type_mission = :type, points = :points,
                                adresse = :adresse, latitude = :lat, longitude = :lng
                         WHERE id_mission = :id AND id_client = :client'
                    );
                    $stmt->execute($valeurs + ['id' => $id]);
                    setFlash('success', 'Mission modifiée.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO mission (titre, description, budget, delai_jours, ville, id_categorie, id_client, urgente, type_mission, points, adresse, latitude, longitude)
                         VALUES (:titre, :description, :budget, :delai, :ville, :cat, :client, :urgente, :type, :points, :adresse, :lat, :lng)'
                    );
                    $stmt->execute($valeurs);
                    $this->notifierEtudiants((int) $this->db->lastInsertId(), $valeurs);
                    setFlash('success', 'Mission publiée : les étudiants peuvent maintenant postuler.');
                }
                $this->redirect('mes-missions');
            }
        }

        $this->renderFront('publier-mission', [
            'estOrganisme'   => $estOrganisme,
            'organisme'      => $organisme,
            'pointsCitoyens' => self::POINTS_CITOYENS,
            'delaiUrgentMax' => self::DELAI_URGENT_MAX,
            'old'        => $old,
            'errors'     => $errors,
            'categories' => $categories,
            'edition'    => $mission !== null,
            'cleCartes'  => googleMapsCle(),
            'id'         => $id,
        ]);
    }

    /** index.php?page=mes-missions : missions du client + changement de statut */
    public function mesMissions(): void
    {
        $this->requireFrontRole(['client'], 'mes-missions');
        $idClient = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $mission = $this->findDuClient((int) input($_POST, 'id_mission'), $idClient);
            $action  = input($_POST, 'action');

            // Transitions autorisées : ouverte -> annulee / en_cours ; en_cours -> terminee
            $transitions = ['annuler' => ['ouverte', 'annulee'], 'demarrer' => ['ouverte', 'en_cours'], 'terminer' => ['en_cours', 'terminee']];
            if ($mission && isset($transitions[$action]) && $mission['statut'] === $transitions[$action][0]) {
                $stmt = $this->db->prepare('UPDATE mission SET statut = :s WHERE id_mission = :id AND id_client = :c');
                $stmt->execute(['s' => $transitions[$action][1], 'id' => $mission['id_mission'], 'c' => $idClient]);
                setFlash('success', 'Statut de la mission mis à jour.');
            } else {
                setFlash('danger', 'Action impossible sur cette mission.');
            }
            $this->redirect('mes-missions');
        }

        $missions = $this->duClient($idClient);
        $compte   = array_count_values(array_column($missions, 'statut'));

        $this->renderFront('mes-missions', [
            'missions' => $missions,
            'compte'   => $compte,
            'statuts'  => self::STATUTS,
            'flash'    => takeFlash(),
        ]);
    }
}
