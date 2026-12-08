<?php

namespace App\Controllers;

/**
 * Back office : tableau de bord + modules P1 (compétences, réalisations) et P2 (catégories, missions).
 * Les autres modules ont leur propre contrôleur (voir app/routes.php).
 * Toutes les requêtes sont préparées ; chaque formulaire POST vérifie le jeton CSRF.
 */
class AdminController extends Controller
{
    /** Définit la page active (sidebar) et le titre de l'onglet */
    private function page(string $page, string $title): void
    {
        $this->requireAdmin();
        $this->page  = $page;
        $this->title = $title . ' | Mahara Admin';
    }

    private function compter(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    // TABLEAU DE BORD : chiffres réels de la base
    // ==============================================================

    public function dashboard(): void
    {
        $this->page('dashboard', 'Tableau de bord');

        $stats = [
            'etudiants'  => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role = 'etudiant'"),
            'clients'    => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role = 'client'"),
            'recruteurs' => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role = 'recruteur'"),
            'pros'       => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE role IN ('client','recruteur')"),
            'ouvertes'   => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte'"),
            'en_cours'   => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'en_cours'"),
            'terminees'  => $this->compter("SELECT COUNT(*) FROM mission WHERE statut = 'terminee'"),
            'verse'      => (float) $this->db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE mode_test = 0 AND statut = 'libere'")->fetchColumn(),
            'bloque'     => (float) $this->db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE mode_test = 0 AND statut = 'bloque'")->fetchColumn(),
            'offres'     => $this->compter('SELECT COUNT(*) FROM offre_emploi'),
            'formations' => $this->compter('SELECT COUNT(*) FROM formation'),
            'reclamations' => $this->compter("SELECT COUNT(*) FROM reclamation WHERE statut IN ('en_attente','en_cours')"),
            'commandes'   => $this->compter('SELECT COUNT(*) FROM commande'),
            'retard'      => $this->compter("SELECT COUNT(*) FROM commande WHERE statut = 'litige'"),
            'reclamationsAutomatiques' => $this->compter('SELECT COUNT(*) FROM reclamation_automatique'),
            'services' => $this->compter("SELECT COUNT(*) FROM service_etudiant WHERE statut='publie'"),
            'candidatures' => $this->compter('SELECT COUNT(*) FROM candidature'),
            'candidaturesAcceptees' => $this->compter("SELECT COUNT(*) FROM candidature WHERE statut='acceptee'"),
            'candidaturesRefusees' => $this->compter("SELECT COUNT(*) FROM candidature WHERE statut='refusee'"),
            'candidaturesEnAttente' => $this->compter("SELECT COUNT(*) FROM candidature WHERE statut='en_attente'"),
            'paiements' => $this->compter('SELECT COUNT(*) FROM paiement'),
            'paiementsAttente' => $this->compter("SELECT COUNT(*) FROM paiement WHERE mode_test=0 AND statut='bloque'"),
            'commissions' => (float)$this->db->query("SELECT COALESCE(SUM(montant_commission),0) FROM paiement WHERE mode_test=0 AND statut IN ('bloque','libere')")->fetchColumn(),
            'commissionsMois' => (float)$this->db->query("SELECT COALESCE(SUM(montant_commission),0) FROM paiement WHERE mode_test=0 AND statut IN ('bloque','libere') AND date_paiement>=DATE_FORMAT(CURRENT_DATE,'%Y-%m-01')")->fetchColumn(),
            'remboursements' => $this->compter("SELECT COUNT(*) FROM remboursement WHERE statut IN ('demande','examen')"),
            'alertesSecurite' => $this->compter("SELECT COUNT(*) FROM evenement_securite WHERE date_creation>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 30 DAY)"),
        ];

        $comptes = $this->db->query(
            "SELECT id_utilisateur, nom, prenom, email, role, date_inscription FROM utilisateur
             WHERE statut = 'en_attente' ORDER BY date_inscription DESC LIMIT 5"
        )->fetchAll();

        $parCategorie = $this->db->query(
            'SELECT c.nom, COUNT(m.id_mission) AS nb FROM categorie c
             LEFT JOIN mission m ON m.id_categorie = c.id_categorie
             GROUP BY c.id_categorie ORDER BY nb DESC, c.nom'
        )->fetchAll();

        $dernieresMissions = $this->db->query(
            "SELECT m.id_mission, m.titre, m.budget, m.ville, m.statut, CONCAT(u.prenom, ' ', u.nom) AS client
             FROM mission m JOIN utilisateur u ON u.id_utilisateur = m.id_client
             ORDER BY m.date_publication DESC LIMIT 4"
        )->fetchAll();

        $entreprises = $this->db->query(
            "SELECT e.id_entreprise, e.nom, e.secteur, e.ville, COUNT(o.id_offre) AS nb_offres
             FROM entreprise e LEFT JOIN offre_emploi o ON o.id_entreprise = e.id_entreprise
             WHERE e.statut = 'en_attente' GROUP BY e.id_entreprise ORDER BY e.id_entreprise DESC LIMIT 4"
        )->fetchAll();

        $this->render('dashboard', [
            'stats'             => $stats,
            'comptes'           => $comptes,
            'nbComptes'         => $this->compter("SELECT COUNT(*) FROM utilisateur WHERE statut = 'en_attente'"),
            'parCategorie'      => $parCategorie,
            'dernieresMissions' => $dernieresMissions,
            'entreprises'       => $entreprises,
            'nbEntreprises'     => $this->compter("SELECT COUNT(*) FROM entreprise WHERE statut = 'en_attente'"),
            'statutsMission'    => MissionController::STATUTS,
        ]);
    }

    public function historiqueCandidatures(): void
    {
        $this->page('admin-historique-candidatures', 'Historique des candidatures');
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $perPage = 50;
        $stmt = $this->db->prepare(
            'SELECT h.*, c.id_mission, m.titre AS mission,
                    CONCAT(et.prenom, " ", et.nom) AS etudiant,
                    CONCAT(a.prenom, " ", a.nom) AS acteur
             FROM historique_candidature h
             JOIN candidature c ON c.id_candidature = h.id_candidature
             JOIN mission m ON m.id_mission = c.id_mission
             JOIN utilisateur et ON et.id_utilisateur = c.id_etudiant
             LEFT JOIN utilisateur a ON a.id_utilisateur = h.id_acteur
             ORDER BY h.date_action DESC, h.id_historique DESC
             LIMIT :limite OFFSET :decalage'
        );
        $stmt->bindValue('limite', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue('decalage', ($page - 1) * $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        $historique = $stmt->fetchAll();
        $total = $this->compter('SELECT COUNT(*) FROM historique_candidature');
        $this->render('historique-candidatures', compact('historique', 'page', 'perPage', 'total'));
    }

    // ==============================================================
    // RÉFÉRENTIELS (P1 compétences, P2 catégories) : même structure nom + description
    // ==============================================================

    /** Configuration des deux référentiels */
    private const REFERENTIELS = [
        'competence' => [
            'table' => 'competence', 'cle' => 'id_competence', 'enfant' => 'realisation', 'max' => 60,
            'liste' => 'admin-competences', 'form' => 'admin-competence-form',
            'titre' => 'Compétences', 'singulier' => 'compétence', 'enfants' => 'Réalisations',
            'module' => 'P1 · Portfolio', 'exemple' => 'Ex. Montage vidéo',
            'onglets' => ['admin-competences' => 'Compétences', 'admin-realisations' => 'Réalisations'],
        ],
        'categorie' => [
            'table' => 'categorie', 'cle' => 'id_categorie', 'enfant' => 'mission', 'max' => 60,
            'liste' => 'admin-categories', 'form' => 'admin-categorie-form',
            'titre' => 'Catégories de mission', 'singulier' => 'catégorie', 'enfants' => 'Missions',
            'module' => 'P2 · Missions', 'exemple' => 'Ex. Rédaction',
            'onglets' => ['admin-categories' => 'Catégories', 'admin-missions' => 'Missions'],
        ],
    ];

    private function referentielListe(string $type): void
    {
        $r = self::REFERENTIELS[$type];
        $this->page($r['liste'], $r['titre']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $id = (int) input($_POST, 'delete_id');
            // Règle métier : on ne supprime pas un élément encore utilisé (clé étrangère)
            if ($this->compter("SELECT COUNT(*) FROM {$r['enfant']} WHERE {$r['cle']} = :id", ['id' => $id]) > 0) {
                setFlash('danger', 'Suppression impossible : cette ' . $r['singulier'] . ' est encore utilisée.');
            } else {
                $this->db->prepare("DELETE FROM {$r['table']} WHERE {$r['cle']} = :id")->execute(['id' => $id]);
                setFlash('success', ucfirst($r['singulier']) . ' supprimée.');
            }
            $this->redirect($r['liste']);
        }

        $lignes = $this->db->query(
            "SELECT t.{$r['cle']} AS id, t.nom, t.description, COUNT(e.{$r['cle']}) AS nb
             FROM {$r['table']} t LEFT JOIN {$r['enfant']} e ON e.{$r['cle']} = t.{$r['cle']}
             GROUP BY t.{$r['cle']} ORDER BY t.nom"
        )->fetchAll();

        $this->render('referentiel', ['r' => $r, 'lignes' => $lignes, 'flash' => takeFlash()]);
    }

    private function referentielForm(string $type): void
    {
        $r = self::REFERENTIELS[$type];
        $id = (int) input($_GET, 'id');
        $this->page($r['form'], ($id > 0 ? 'Modifier' : 'Ajouter') . ' une ' . $r['singulier']);

        $old = ['nom' => '', 'description' => ''];
        if ($id > 0) {
            $stmt = $this->db->prepare("SELECT nom, description FROM {$r['table']} WHERE {$r['cle']} = :id");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                $this->redirect($r['liste']);
            }
            $old = ['nom' => $row['nom'], 'description' => (string) $row['description']];
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $old = ['nom' => input($_POST, 'nom'), 'description' => input($_POST, 'description')];

            if (mb_strlen($old['nom']) < 2 || mb_strlen($old['nom']) > $r['max']) {
                $errors['nom'] = 'Le nom doit contenir entre 2 et ' . $r['max'] . ' caractères.';
            } elseif ($this->compter("SELECT COUNT(*) FROM {$r['table']} WHERE nom = :nom AND {$r['cle']} <> :id", ['nom' => $old['nom'], 'id' => $id]) > 0) {
                $errors['nom'] = 'Ce nom existe déjà.';
            }
            if (mb_strlen($old['description']) > 255) {
                $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
            }

            if ($errors === []) {
                $v = ['nom' => $old['nom'], 'description' => $old['description'] !== '' ? $old['description'] : null];
                if ($id > 0) {
                    $this->db->prepare("UPDATE {$r['table']} SET nom = :nom, description = :description WHERE {$r['cle']} = :id")->execute($v + ['id' => $id]);
                    setFlash('success', ucfirst($r['singulier']) . ' modifiée.');
                } else {
                    $this->db->prepare("INSERT INTO {$r['table']} (nom, description) VALUES (:nom, :description)")->execute($v);
                    setFlash('success', ucfirst($r['singulier']) . ' ajoutée.');
                }
                $this->redirect($r['liste']);
            }
        }

        $this->render('referentiel-form', ['r' => $r, 'id' => $id, 'old' => $old, 'errors' => $errors]);
    }

    public function competences(): void   { $this->referentielListe('competence'); }
    public function competenceForm(): void { $this->referentielForm('competence'); }
    public function categories(): void    { $this->referentielListe('categorie'); }
    public function categorieForm(): void  { $this->referentielForm('categorie'); }

    // ==============================================================
    // P1 · RÉALISATIONS (modération : modifier / supprimer)
    // ==============================================================

    public function realisations(): void
    {
        $this->page('admin-realisations', 'Réalisations');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $this->db->prepare('DELETE FROM realisation WHERE id_realisation = :id')->execute(['id' => (int) input($_POST, 'delete_id')]);
            setFlash('success', 'Réalisation supprimée.');
            $this->redirect('admin-realisations');
        }

        $realisations = $this->db->query(
            "SELECT r.*, c.nom AS competence, CONCAT(u.prenom, ' ', u.nom) AS etudiant
             FROM realisation r
             JOIN competence c  ON c.id_competence = r.id_competence
             JOIN utilisateur u ON u.id_utilisateur = r.id_etudiant
             ORDER BY r.date_realisation DESC, r.id_realisation DESC"
        )->fetchAll();

        $this->render('realisations', [
            'realisations' => $realisations,
            'competences'  => (new PortfolioController())->competences(),
            'flash'        => takeFlash(),
        ]);
    }

    public function realisationForm(): void
    {
        $this->page('admin-realisation-form', 'Modifier une réalisation');

        $id   = (int) input($_GET, 'id');
        $stmt = $this->db->prepare(
            "SELECT r.*, CONCAT(u.prenom, ' ', u.nom) AS etudiant FROM realisation r
             JOIN utilisateur u ON u.id_utilisateur = r.id_etudiant WHERE r.id_realisation = :id"
        );
        $stmt->execute(['id' => $id]);
        $rea = $stmt->fetch();
        if (!$rea) {
            setFlash('danger', 'Réalisation introuvable.');
            $this->redirect('admin-realisations');
        }

        $competences = (new PortfolioController())->competences();
        $champs = ['titre', 'id_competence', 'date_realisation', 'lien', 'description'];
        $old = [];
        foreach ($champs as $c) {
            $old[$c] = (string) $rea[$c];
        }
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            foreach ($champs as $c) {
                $old[$c] = input($_POST, $c);
            }
            if (mb_strlen($old['titre']) < 3 || mb_strlen($old['titre']) > 120) {
                $errors['titre'] = 'Le titre doit contenir entre 3 et 120 caractères.';
            }
            if (!in_array((int) $old['id_competence'], array_map(fn($c) => (int) $c['id_competence'], $competences), true)) {
                $errors['id_competence'] = 'Choisissez une compétence.';
            }
            if ($old['lien'] !== '' && (!filter_var($old['lien'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $old['lien']))) {
                $errors['lien'] = 'Le lien doit commencer par http:// ou https://.';
            }
            if ($old['date_realisation'] !== '' && (\DateTime::createFromFormat('Y-m-d', $old['date_realisation']) === false || $old['date_realisation'] > date('Y-m-d'))) {
                $errors['date_realisation'] = 'Date invalide ou dans le futur.';
            }
            if (mb_strlen($old['description']) > 2000) {
                $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
            }

            if ($errors === []) {
                $this->db->prepare(
                    'UPDATE realisation SET titre = :titre, id_competence = :comp, date_realisation = :date,
                            lien = :lien, description = :description WHERE id_realisation = :id'
                )->execute([
                    'titre' => $old['titre'], 'comp' => (int) $old['id_competence'],
                    'date' => $old['date_realisation'] !== '' ? $old['date_realisation'] : null,
                    'lien' => $old['lien'] !== '' ? $old['lien'] : null,
                    'description' => $old['description'] !== '' ? $old['description'] : null, 'id' => $id,
                ]);
                setFlash('success', 'Réalisation modifiée.');
                $this->redirect('admin-realisations');
            }
        }

        $this->render('realisation-form', [
            'id' => $id, 'old' => $old, 'errors' => $errors, 'competences' => $competences, 'etudiant' => $rea['etudiant'],
        ]);
    }

    // ==============================================================
    // P2 · MISSIONS
    // ==============================================================

    public function missions(): void
    {
        $this->page('admin-missions', 'Missions');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $id = (int) input($_POST, 'delete_id');
            // Règle métier : une mission avec un paiement ne peut pas être supprimée (historique financier)
            if ($this->compter('SELECT COUNT(*) FROM paiement p JOIN candidature c ON c.id_candidature = p.id_candidature WHERE c.id_mission = :id', ['id' => $id]) > 0) {
                setFlash('danger', 'Suppression impossible : un paiement est lié à cette mission. Passez-la plutôt en « Annulée ».');
            } else {
                $this->db->prepare('DELETE FROM mission WHERE id_mission = :id')->execute(['id' => $id]);
                setFlash('success', 'Mission supprimée.');
            }
            $this->redirect('admin-missions');
        }

        $statut = input($_GET, 'statut');
        $sql = "SELECT m.*, c.nom AS categorie, CONCAT(u.prenom, ' ', u.nom) AS client,
                       (SELECT COUNT(*) FROM candidature ca WHERE ca.id_mission = m.id_mission) AS nb_candidatures
                FROM mission m
                JOIN categorie c   ON c.id_categorie = m.id_categorie
                JOIN utilisateur u ON u.id_utilisateur = m.id_client";
        $params = [];
        if (isset(MissionController::STATUTS[$statut])) {
            $sql .= ' WHERE m.statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY m.date_publication DESC');
        $stmt->execute($params);

        $this->render('missions', [
            'missions' => $stmt->fetchAll(),
            'statuts'  => MissionController::STATUTS,
            'statut'   => $statut,
            'flash'    => takeFlash(),
        ]);
    }

    public function missionForm(): void
    {
        $id = (int) input($_GET, 'id');
        $this->page('admin-mission-form', ($id > 0 ? 'Modifier' : 'Ajouter') . ' une mission');

        $champs = ['titre', 'id_categorie', 'id_client', 'budget', 'delai_jours', 'ville', 'statut', 'description'];
        $old = array_fill_keys($champs, '');
        $old['statut'] = 'ouverte';
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT * FROM mission WHERE id_mission = :id');
            $stmt->execute(['id' => $id]);
            $mission = $stmt->fetch();
            if (!$mission) {
                $this->redirect('admin-missions');
            }
            foreach ($champs as $c) {
                $old[$c] = (string) $mission[$c];
            }
            $old['budget'] = (string) (0 + $mission['budget']);
        }

        $categories = (new MissionController())->categories();
        $clients    = $this->db->query(
            "SELECT id_utilisateur, CONCAT(prenom, ' ', nom) AS nom, email FROM utilisateur WHERE role = 'client' ORDER BY prenom, nom"
        )->fetchAll();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            foreach ($champs as $c) {
                $old[$c] = input($_POST, $c);
            }
            if (mb_strlen($old['titre']) < 5 || mb_strlen($old['titre']) > 120) {
                $errors['titre'] = 'Le titre doit contenir entre 5 et 120 caractères.';
            }
            if (!in_array((int) $old['id_categorie'], array_map(fn($c) => (int) $c['id_categorie'], $categories), true)) {
                $errors['id_categorie'] = 'Choisissez une catégorie.';
            }
            if (!in_array((int) $old['id_client'], array_map(fn($c) => (int) $c['id_utilisateur'], $clients), true)) {
                $errors['id_client'] = 'Choisissez un client.';
            }
            if (!is_numeric($old['budget']) || (float) $old['budget'] < 10 || (float) $old['budget'] > 100000) {
                $errors['budget'] = 'Le budget doit être compris entre 10 et 100 000 TND.';
            }
            if (filter_var($old['delai_jours'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]) === false) {
                $errors['delai_jours'] = 'Le délai doit être compris entre 1 et 365 jours.';
            }
            if ($old['ville'] !== '' && !preg_match('/^[\p{L} \'-]{2,60}$/u', $old['ville'])) {
                $errors['ville'] = 'La ville ne doit contenir que des lettres (2 à 60).';
            }
            if (!isset(MissionController::STATUTS[$old['statut']])) {
                $errors['statut'] = 'Statut invalide.';
            }
            if (mb_strlen($old['description']) < 20) {
                $errors['description'] = 'La description doit contenir au moins 20 caractères.';
            }

            if ($errors === []) {
                $v = [
                    'titre' => $old['titre'], 'cat' => (int) $old['id_categorie'], 'client' => (int) $old['id_client'],
                    'budget' => (float) $old['budget'], 'delai' => (int) $old['delai_jours'],
                    'ville' => $old['ville'] !== '' ? $old['ville'] : null, 'statut' => $old['statut'],
                    'description' => $old['description'],
                ];
                if ($id > 0) {
                    $this->db->prepare(
                        'UPDATE mission SET titre = :titre, id_categorie = :cat, id_client = :client, budget = :budget,
                                delai_jours = :delai, ville = :ville, statut = :statut, description = :description
                         WHERE id_mission = :id'
                    )->execute($v + ['id' => $id]);
                    setFlash('success', 'Mission modifiée.');
                } else {
                    $this->db->prepare(
                        'INSERT INTO mission (titre, id_categorie, id_client, budget, delai_jours, ville, statut, description)
                         VALUES (:titre, :cat, :client, :budget, :delai, :ville, :statut, :description)'
                    )->execute($v);
                    setFlash('success', 'Mission ajoutée.');
                }
                $this->redirect('admin-missions');
            }
        }

        $this->render('mission-form', [
            'id' => $id, 'old' => $old, 'errors' => $errors,
            'categories' => $categories, 'clients' => $clients, 'statuts' => MissionController::STATUTS,
        ]);
    }
}
