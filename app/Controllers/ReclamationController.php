<?php

namespace App\Controllers;

use App\Models\Reclamation;
use App\Models\Remboursement;
use App\Services\FichierPrive;

/**
 * Réclamations (communes à tous les modules) :
 *  - front office : déposer, modifier, retirer et suivre ses réclamations ;
 *  - back office  : liste filtrée, traitement (statut + réponse), suppression.
 * Jointures : reclamation.id_utilisateur -> utilisateur (auteur), reclamation.id_admin -> utilisateur (admin).
 * Adaptée à chaque module : l'utilisateur choisit un module proposé selon son rôle, puis (facultatif)
 * l'élément précis concerné (sa mission, son offre, son paiement…) : id_element + libelle_element.
 */
class ReclamationController extends Controller
{
    /** Valeurs autorisées par la base (ENUM) => libellé affiché */
    public const TYPES = [
        'compte' => 'Mon compte', 'portfolio' => 'Portfolio', 'mission' => 'Missions', 'recrutement' => 'Recrutement',
        'paiement' => 'Paiements', 'formation' => 'Formations', 'autre' => 'Autre',
    ];
    public const STATUTS = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'resolue' => 'Résolue', 'rejetee' => 'Rejetée'];

    /** Modules proposés selon le rôle : un recruteur n'a pas de portfolio, un client ne suit pas de formation… */
    public const TYPES_PAR_ROLE = [
        'etudiant'  => ['compte', 'portfolio', 'mission', 'recrutement', 'paiement', 'formation', 'autre'],
        'client'    => ['compte', 'mission', 'paiement', 'autre'],
        'recruteur' => ['compte', 'recrutement', 'autre'],
        'admin'     => ['compte', 'portfolio', 'mission', 'recrutement', 'paiement', 'formation', 'autre'],
    ];

    /** Élément précis de chaque module : libellé affiché et page du back office qui l'ouvre (&id=...) */
    public const ELEMENTS = [
        'portfolio'   => ['libelle' => 'Réalisation',      'page_admin' => 'admin-realisation-form'],
        'mission'     => ['libelle' => 'Mission',          'page_admin' => 'admin-mission-form'],
        'recrutement' => ['libelle' => 'Offre d\'emploi', 'page_admin' => 'admin-offre-form'],
        'paiement'    => ['libelle' => 'Paiement',         'page_admin' => 'admin-paiement-form'],
        'formation'   => ['libelle' => 'Formation',        'page_admin' => 'admin-formation-form'],
    ];

    /**
     * P4 · « Remboursement » dans la liste des modules (client uniquement, nouvelle demande uniquement).
     * Correction de conception :
     *   - Mahara n'a pas de « solde » client : chaque paiement est bloqué séparément (séquestre). On rembourse donc
     *     UN paiement précis, encore bloqué — jamais un solde global ;
     *   - un remboursement déplace de l'argent : ce n'est pas une réclamation. Ce choix crée une vraie demande dans le
     *     circuit des remboursements (Remboursement::demander, décision de l'admin dans « Remboursements »),
     *     au lieu d'une réclamation que l'admin devrait recopier à la main ;
     *   - le paiement est obligatoire et ne peut être que l'un de SES paiements bloqués sans demande en cours.
     * Ce n'est pas une valeur de reclamation.type_probleme (aucune ligne de réclamation n'est créée).
     */
    public const TYPE_REMBOURSEMENT = 'remboursement';

    /** Statuts que l'admin peut choisir : une réclamation prise en charge ne revient pas « en attente » */
    private const STATUTS_TRAITEMENT = ['en_cours', 'resolue', 'rejetee'];

    /** Pièce jointe facultative (capture d'écran, facture, PDF) : dossier privé et taille maximale */
    public const DOSSIER_PIECES = __DIR__ . '/../../uploads/reclamations/';
    public const TAILLE_PIECE   = 4 * 1024 * 1024;                // 4 Mo (Vercel refuse les envois de plus de 4,5 Mo)

    /** Règle métier anti-spam : nombre maximum de réclamations en attente par utilisateur */
    public const MAX_EN_ATTENTE = 3;

    /** Partie commune des requêtes : réclamation + auteur (JOIN) + admin (LEFT JOIN, peut être NULL) */
    private const SELECT = "SELECT r.*,
                CONCAT(u.prenom, ' ', u.nom) AS auteur, u.email AS auteur_email, u.role AS auteur_role,
                CONCAT(a.prenom, ' ', a.nom) AS admin
            FROM reclamation r
            JOIN      utilisateur u ON r.id_utilisateur = u.id_utilisateur
            LEFT JOIN utilisateur a ON r.id_admin       = a.id_utilisateur";

    // ==============================================================
    // ACCÈS AUX DONNÉES (requêtes préparées)
    // ==============================================================

    /** @return Reclamation[] toutes les réclamations, filtrées (mot-clé, statut, module, rôle de l'auteur) */
    public function search(string $q = '', string $statut = '', string $type = '', string $role = ''): array
    {
        $sql    = self::SELECT . ' WHERE 1 = 1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (r.sujet LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3 OR u.email LIKE :q4 OR r.libelle_element LIKE :q5)';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = $params['q5'] = '%' . $q . '%';
        }
        if (isset(UtilisateurController::ROLES[$role])) {
            $sql .= ' AND u.role = :role';
            $params['role'] = $role;
        }
        if (isset(self::STATUTS[$statut])) {
            $sql .= ' AND r.statut = :statut';
            $params['statut'] = $statut;
        }
        if (isset(self::TYPES[$type])) {
            $sql .= ' AND r.type_probleme = :type';
            $params['type'] = $type;
        }
        // Les réclamations à traiter d'abord, puis les plus récentes
        $sql .= " ORDER BY FIELD(r.statut, 'en_attente', 'en_cours', 'resolue', 'rejetee'), r.date_reclamation DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => Reclamation::fromArray($row), $stmt->fetchAll());
    }

    /** @return Reclamation[] les réclamations d'un utilisateur */
    public function byUtilisateur(int $idUtilisateur): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.id_utilisateur = :id ORDER BY r.date_reclamation DESC');
        $stmt->execute(['id' => $idUtilisateur]);
        return array_map(fn(array $row) => Reclamation::fromArray($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?Reclamation
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.id_reclamation = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Reclamation::fromArray($row) : null;
    }

    public function insert(Reclamation $r): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reclamation (sujet, description, type_probleme, id_element, libelle_element, id_utilisateur, piece_jointe, nom_piece_jointe)
             VALUES (:sujet, :description, :type, :element, :libelle, :id, :piece, :nom_piece)'
        );
        return $stmt->execute([
            'sujet'       => $r->getSujet(),
            'description' => $r->getDescription(),
            'type'        => $r->getTypeProbleme(),
            'element'     => $r->getIdElement(),
            'libelle'     => $r->getLibelleElement(),
            'id'          => $r->getIdUtilisateur(),
            'piece'       => $r->getPieceJointe(),
            'nom_piece'   => $r->getNomPieceJointe(),
        ]);
    }

    /** UPDATE par l'auteur : seulement tant qu'elle est « en attente » (condition aussi dans le SQL) */
    public function updateParAuteur(Reclamation $r): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE reclamation SET sujet = :sujet, description = :description, type_probleme = :type,
                    id_element = :element, libelle_element = :libelle, piece_jointe = :piece, nom_piece_jointe = :nom_piece
             WHERE id_reclamation = :id AND id_utilisateur = :auteur AND statut = 'en_attente'"
        );
        return $stmt->execute([
            'sujet'       => $r->getSujet(),
            'description' => $r->getDescription(),
            'type'        => $r->getTypeProbleme(),
            'element'     => $r->getIdElement(),
            'libelle'     => $r->getLibelleElement(),
            'piece'       => $r->getPieceJointe(),
            'nom_piece'   => $r->getNomPieceJointe(),
            'id'          => $r->getId(),
            'auteur'      => $r->getIdUtilisateur(),
        ]);
    }

    /** UPDATE par l'admin : statut, réponse, admin qui traite ; date remplie à la clôture */
    public function enregistrerTraitement(Reclamation $r): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE reclamation
             SET statut = :statut, reponse = :reponse, id_admin = :admin,
                 date_traitement = IF(:statut2 IN ('resolue', 'rejetee'), NOW(), NULL)
             WHERE id_reclamation = :id"
        );
        return $stmt->execute([
            'statut'  => $r->getStatut(),
            'statut2' => $r->getStatut(),
            'reponse' => $r->getReponse(),
            'admin'   => $r->getIdAdmin(),
            'id'      => $r->getId(),
        ]);
    }

    /** Supprime la réclamation et sa pièce jointe (le fichier ne doit pas rester orphelin sur le serveur) */
    public function delete(int $id): bool
    {
        $piece = $this->findById($id)?->getPieceJointe();
        $stmt = $this->db->prepare('DELETE FROM reclamation WHERE id_reclamation = :id');
        $ok = $stmt->execute(['id' => $id]);
        if ($ok) {
            FichierPrive::supprimer($piece, self::DOSSIER_PIECES);
        }
        return $ok;
    }

    public function countEnAttente(int $idUtilisateur): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reclamation WHERE id_utilisateur = :id AND statut = 'en_attente'"
        );
        $stmt->execute(['id' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    /** Compteurs par statut : ['en_attente' => 2, ...] (de tout le monde, ou d'un utilisateur) */
    public function countParStatut(?int $idUtilisateur = null): array
    {
        $sql    = 'SELECT statut, COUNT(*) AS nb FROM reclamation';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' WHERE id_utilisateur = :id';
            $params['id'] = $idUtilisateur;
        }
        $stmt = $this->db->prepare($sql . ' GROUP BY statut');
        $stmt->execute($params);

        $stats = array_fill_keys(array_keys(self::STATUTS), 0);
        foreach ($stmt->fetchAll() as $ligne) {
            $stats[$ligne['statut']] = (int) $ligne['nb'];
        }
        return $stats;
    }

    /** Compteurs par module : ['mission' => 2, ...] (back office : filtre « Module ») */
    public function countParType(): array
    {
        $stats = array_fill_keys(array_keys(self::TYPES), 0);
        foreach ($this->db->query('SELECT type_probleme, COUNT(*) AS nb FROM reclamation GROUP BY type_probleme')->fetchAll() as $ligne) {
            $stats[$ligne['type_probleme']] = (int) $ligne['nb'];
        }
        return $stats;
    }

    /** Modules proposés à ce rôle : [valeur => libellé] */
    public static function typesPour(string $role): array
    {
        $cles = self::TYPES_PAR_ROLE[$role] ?? ['compte', 'autre'];
        return array_intersect_key(self::TYPES, array_flip($cles));
    }

    /**
     * Éléments que CET utilisateur peut signaler, par module : ['mission' => [id => titre], ...].
     * Chaque liste ne contient que ce qui le concerne (ses réalisations, ses missions, ses paiements…).
     */
    public function elementsPour(string $role, int $idUser): array
    {
        $requetes = match ($role) {
            'etudiant' => [
                'portfolio'   => 'SELECT id_realisation, titre FROM realisation WHERE id_etudiant = :id ORDER BY titre',
                'mission'     => 'SELECT m.id_mission, m.titre FROM candidature c JOIN mission m ON m.id_mission = c.id_mission
                                  WHERE c.id_etudiant = :id ORDER BY m.titre',
                'recrutement' => "SELECT o.id_offre, CONCAT(o.titre, ' · ', e.nom) FROM offre_emploi o
                                  JOIN entreprise e ON e.id_entreprise = o.id_entreprise
                                  WHERE e.statut = 'verifiee' ORDER BY o.titre",
                'paiement'    => "SELECT p.id_paiement, CONCAT(m.titre, ' · ', p.montant, ' TND') FROM paiement p
                                  JOIN candidature c ON c.id_candidature = p.id_candidature
                                  JOIN mission m ON m.id_mission = c.id_mission
                                  WHERE c.id_etudiant = :id ORDER BY p.date_paiement DESC",
                'formation'   => 'SELECT id_formation, titre FROM formation ORDER BY titre',
            ],
            'client' => [
                'mission'  => 'SELECT id_mission, titre FROM mission WHERE id_client = :id ORDER BY date_publication DESC',
                'paiement' => "SELECT p.id_paiement, CONCAT(m.titre, ' · ', p.montant, ' TND') FROM paiement p
                               JOIN candidature c ON c.id_candidature = p.id_candidature
                               JOIN mission m ON m.id_mission = c.id_mission
                               WHERE m.id_client = :id ORDER BY p.date_paiement DESC",
            ],
            'recruteur' => [
                'recrutement' => 'SELECT o.id_offre, o.titre FROM offre_emploi o
                                  JOIN entreprise e ON e.id_entreprise = o.id_entreprise
                                  WHERE e.id_recruteur = :id ORDER BY o.date_publication DESC',
            ],
            default => [],
        };

        if ($role === 'client') {
            // P4 · paiements remboursables : bloqués chez Mahara et sans demande de remboursement
            $requetes[self::TYPE_REMBOURSEMENT] = "SELECT p.id_paiement, CONCAT(m.titre, ' · ', p.montant, ' TND bloqués') FROM paiement p
                               JOIN candidature c ON c.id_candidature = p.id_candidature
                               JOIN mission m ON m.id_mission = c.id_mission
                               LEFT JOIN remboursement r ON r.id_paiement = p.id_paiement
                               WHERE m.id_client = :id AND p.statut = 'bloque' AND r.id_remboursement IS NULL
                               ORDER BY p.date_paiement DESC";
        }

        $elements = [];
        foreach ($requetes as $type => $sql) {
            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute(str_contains($sql, ':id') ? ['id' => $idUser] : []);   // offres et formations : liste publique
                $liste = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);    // [id => libellé]
            } catch (\PDOException) {
                $liste = [];                                       // table remboursement absente : base pas à jour
            }
            if ($liste !== []) {
                $elements[$type] = $liste;
            }
        }
        return $elements;
    }

    /** Validation (auteur) : renvoie [champ => message] */
    private function valider(array $d, array $types, array $elements): array
    {
        $errors = [];
        if (mb_strlen($d['sujet']) < 5 || mb_strlen($d['sujet']) > 150) {
            $errors['sujet'] = 'Le sujet doit contenir entre 5 et 150 caractères.';
        }
        if (!isset($types[$d['type_probleme']])) {
            $errors['type_probleme'] = 'Choisissez le module concerné.';
        } elseif ($d['id_element'] !== '' && !isset($elements[$d['type_probleme']][(int) $d['id_element']])) {
            // Règle métier : on ne signale que ses propres éléments, et dans le bon module
            $errors['id_element'] = 'Choisissez un élément de la liste (ou « Aucun en particulier »).';
        }
        if (mb_strlen($d['description']) < 20 || mb_strlen($d['description']) > 2000) {
            $errors['description'] = 'La description doit contenir entre 20 et 2000 caractères.';
        }
        return $errors;
    }

    // ==============================================================
    // FRONT OFFICE : index.php?page=mes-reclamations
    // ==============================================================

    public function mesReclamations(): void
    {
        $this->requireLogin('mes-reclamations');
        $idUser = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $this->verifierCsrf();
            $r = $this->findById((int) input($_POST, 'delete_id'));

            // Règles métiers : uniquement SA réclamation, et seulement si elle n'est pas encore prise en charge
            if ($r === null || $r->getIdUtilisateur() !== $idUser) {
                setFlash('danger', 'Réclamation introuvable.');
            } elseif ($r->getStatut() !== 'en_attente') {
                setFlash('danger', 'Cette réclamation est déjà prise en charge : elle ne peut plus être retirée.');
            } else {
                $this->delete($r->getId());
                setFlash('success', 'Réclamation retirée.');
            }
            $this->redirect('mes-reclamations');
        }

        $this->renderFront('mes-reclamations', [
            'reclamations' => $this->byUtilisateur($idUser),
            'stats'        => $this->countParStatut($idUser),
            'peutDeposer'  => $this->countEnAttente($idUser) < self::MAX_EN_ATTENTE,
            'maxEnAttente' => self::MAX_EN_ATTENTE,
            'types'        => self::TYPES,
            'statuts'      => self::STATUTS,
            'elements'     => self::ELEMENTS,
            'flash'        => takeFlash(),
        ]);
    }

    // ==============================================================
    // FRONT OFFICE : index.php?page=reclamation-form (&id=3 pour modifier)
    // Raccourci possible depuis une autre page : &type=mission&element=4
    // ==============================================================

    public function formulaire(): void
    {
        $this->requireLogin('reclamation-form');
        $idUser = (int) $_SESSION['user_id'];
        $role   = (string) ($_SESSION['role'] ?? '');

        // Adapté au rôle : modules proposés + éléments que l'utilisateur peut signaler
        $types    = self::typesPour($role);
        $elements = $this->elementsPour($role, $idUser);

        $id  = (int) input($_GET, 'id');
        // P4 · remboursement : client seulement, et seulement pour une nouvelle demande (une réclamation ne devient pas un remboursement)
        $avecRemboursement = $role === 'client' && $id === 0;
        if ($avecRemboursement) {
            $types[self::TYPE_REMBOURSEMENT] = 'Remboursement d\'un paiement';
        } else {
            unset($elements[self::TYPE_REMBOURSEMENT]);
        }
        $old = ['sujet' => '', 'type_probleme' => input($_GET, 'type'), 'id_element' => input($_GET, 'element'), 'description' => '', 'motif' => ''];

        if ($id > 0) {
            $r = $this->findById($id);
            if ($r === null || $r->getIdUtilisateur() !== $idUser) {
                setFlash('danger', 'Réclamation introuvable.');
                $this->redirect('mes-reclamations');
            }
            if ($r->getStatut() !== 'en_attente') {
                setFlash('danger', 'Cette réclamation est déjà prise en charge : elle ne peut plus être modifiée.');
                $this->redirect('mes-reclamations');
            }
            $existante = $r;                                   // pièce jointe actuelle (gardée, remplacée ou retirée)
            $old = [
                'sujet' => $r->getSujet(), 'type_probleme' => $r->getTypeProbleme(),
                'id_element' => (string) ($r->getIdElement() ?? ''), 'description' => $r->getDescription(), 'motif' => '',
            ];
        } elseif ($this->countEnAttente($idUser) >= self::MAX_EN_ATTENTE) {
            setFlash('danger', 'Vous avez déjà ' . self::MAX_EN_ATTENTE . ' réclamations en attente : attendez qu\'elles soient traitées.');
            $this->redirect('mes-reclamations');
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $this->verifierCsrf();
            foreach ($old as $champ => $_) {
                $old[$champ] = input($_POST, $champ);
            }
            if (!isset($elements[$old['type_probleme']])) {
                $old['id_element'] = '';                         // module sans élément à choisir (compte, autre…)
            }
            $errors = $this->valider($old, $types, $elements);

            if ($old['type_probleme'] === self::TYPE_REMBOURSEMENT && $avecRemboursement) {
                $this->demanderRemboursement($old, $errors, $idUser);   // redirige si la demande est enregistrée
            } elseif ($errors === []) {
                // Pièce jointe facultative : reçue seulement quand le reste du formulaire est valide
                [$piece, $nomPiece, $erreurPiece] = FichierPrive::recevoir($_FILES['piece_jointe'] ?? null,
                    self::DOSSIER_PIECES, self::TAILLE_PIECE, FichierPrive::TYPES_DOCUMENTS, 'piece-jointe');
                if ($erreurPiece !== null) {
                    $errors['piece_jointe'] = $erreurPiece;
                }
            }

            if ($errors === [] && $old['type_probleme'] !== self::TYPE_REMBOURSEMENT) {
                $idElement = $old['id_element'] !== '' ? (int) $old['id_element'] : null;

                // Modification : nouveau fichier = remplace l'ancien ; case cochée = retire ; sinon on garde l'actuel
                $ancienne = isset($existante) ? $existante->getPieceJointe() : null;
                if ($piece === null && isset($existante) && !isset($_POST['retirer_piece'])) {
                    [$piece, $nomPiece] = [$existante->getPieceJointe(), $existante->getNomPieceJointe()];
                }

                $r = new Reclamation();
                $r->setId($id);
                $r->setSujet($old['sujet']);
                $r->setTypeProbleme($old['type_probleme']);
                $r->setIdElement($idElement);
                // Le titre vient de la base (liste de l'utilisateur), jamais du formulaire
                $r->setLibelleElement($idElement !== null ? mb_substr($elements[$old['type_probleme']][$idElement], 0, 150) : null);
                $r->setDescription($old['description']);
                $r->setIdUtilisateur($idUser);                 // l'auteur vient de la session, jamais du formulaire
                $r->setPieceJointe($piece, $nomPiece);

                try {
                    $enregistre = $id > 0 ? $this->updateParAuteur($r) : $this->insert($r);
                } catch (\PDOException) {
                    $enregistre = false;                       // ex : colonnes absentes (reclamation-piece-jointe.sql pas exécuté)
                }
                if (!$enregistre) {
                    if ($piece !== $ancienne) {
                        FichierPrive::supprimer($piece, self::DOSSIER_PIECES);   // rien n'est enregistré : pas de fichier orphelin
                    }
                    setFlash('danger', 'La réclamation n\'a pas pu être enregistrée. Réessayez.');
                } else {
                    if ($ancienne !== null && $ancienne !== $piece) {
                        FichierPrive::supprimer($ancienne, self::DOSSIER_PIECES);  // ancien fichier remplacé ou retiré
                    }
                    setFlash('success', $id > 0 ? 'Réclamation modifiée.' : 'Réclamation envoyée : l\'équipe Mahara va la traiter.');
                }
                $this->redirect('mes-reclamations');
            }
        }

        $this->renderFront('reclamation-form', [
            'pieceActuelle'   => isset($existante) && $existante->getPieceJointe() !== null ? $existante : null,
            'taillePieceMax'  => self::TAILLE_PIECE,
            'motifsRemboursement' => $avecRemboursement ? Remboursement::MOTIFS : [],
            'id'              => $id,
            'old'             => $old,
            'errors'          => $errors,
            'types'           => $types,
            'elements'        => $elements,
            'libellesElement' => array_map(fn(array $e) => $e['libelle'], self::ELEMENTS)
                                 + [self::TYPE_REMBOURSEMENT => 'Paiement bloqué chez Mahara'],
        ]);
    }

    /**
     * Pièce jointe d'une réclamation : index.php?page=reclamation-piece&id=3
     * Uniquement l'auteur de la réclamation ou un administrateur ; jamais par l'URL du fichier (uploads/reclamations/.htaccess).
     */
    public function piece(): void
    {
        $id = (int) input($_GET, 'id');
        $this->requireLogin('mes-reclamations');
        $r = $id > 0 ? $this->findById($id) : null;
        if ($r === null || ($r->getIdUtilisateur() !== (int) $_SESSION['user_id'] && !isAdmin())) {
            $r = null;                                         // même réponse que « introuvable » : on ne révèle rien
        }
        FichierPrive::envoyer($r?->getPieceJointe(), self::DOSSIER_PIECES, (string) ($r?->getNomPieceJointe() ?? 'piece-jointe'));
    }

    /**
     * P4 · « Remboursement » choisi dans le formulaire : crée une demande dans le circuit des remboursements.
     * $errors reçoit les erreurs de saisie ; en cas de succès, redirection vers « Mes paiements » (suivi de la demande).
     */
    private function demanderRemboursement(array $old, array &$errors, int $idUser): void
    {
        if ($old['id_element'] === '') {
            $errors['id_element'] = 'Choisissez le paiement à rembourser (seuls vos paiements encore bloqués chez Mahara peuvent l\'être).';
        }
        if (!isset(Remboursement::MOTIFS[$old['motif']])) {
            $errors['motif'] = 'Choisissez le motif du remboursement.';
        }
        if ($errors !== []) {
            return;
        }

        // Le sujet complète l'explication : la demande de remboursement n'a pas de champ « sujet »
        $erreur = Remboursement::demander((int) $old['id_element'], $idUser, $old['motif'],
            'Sujet : ' . $old['sujet'] . "\n\n" . $old['description']);
        if ($erreur !== null) {
            $errors['id_element'] = $erreur;
            return;
        }
        setFlash('success', 'Demande de remboursement envoyée : le paiement reste bloqué chez Mahara jusqu\'à la décision d\'un administrateur. Suivez-la ici.');
        $this->redirect('mes-paiements');
    }

    // ==============================================================
    // BACK OFFICE : index.php?page=admin-reclamations
    // ==============================================================

    public function liste(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-reclamations';
        $this->title = 'Réclamations | Mahara Admin';

        $filtres = [
            'q' => input($_GET, 'q'), 'statut' => input($_GET, 'statut'),
            'type' => input($_GET, 'type'), 'role' => input($_GET, 'role'),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $this->verifierCsrf();
            $id = (int) input($_POST, 'delete_id');
            if ($this->findById($id) === null) {
                setFlash('danger', 'Réclamation introuvable.');
            } else {
                $this->delete($id);
                setFlash('success', 'Réclamation supprimée.');
            }
            $this->redirect('admin-reclamations', array_filter($filtres));
        }

        $this->render('reclamations', [
            'reclamations' => $this->search($filtres['q'], $filtres['statut'], $filtres['type'], $filtres['role']),
            'stats'        => $this->countParStatut(),
            'parType'      => $this->countParType(),
            'filtres'      => $filtres,
            'types'        => self::TYPES,
            'elements'     => self::ELEMENTS,
            'statuts'      => self::STATUTS,
            'roles'        => UtilisateurController::ROLES,
            'flash'        => takeFlash(),
        ]);
    }

    // ==============================================================
    // BACK OFFICE : index.php?page=admin-reclamation-form&id=3
    // Règle du MCD : « Traiter » concerne uniquement les administrateurs
    // ==============================================================

    public function traitement(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-reclamation-form';
        $this->title = 'Traiter une réclamation | Mahara Admin';

        $reclamation = $this->findById((int) input($_GET, 'id'));
        if ($reclamation === null) {
            setFlash('danger', 'Réclamation introuvable.');
            $this->redirect('admin-reclamations');
        }

        $old = [
            'statut'  => $reclamation->getStatut() === 'en_attente' ? 'en_cours' : $reclamation->getStatut(),
            'reponse' => (string) $reclamation->getReponse(),
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $this->verifierCsrf();
            $old = ['statut' => input($_POST, 'statut'), 'reponse' => input($_POST, 'reponse')];

            if (!in_array($old['statut'], self::STATUTS_TRAITEMENT, true)) {
                $errors['statut'] = 'Choisissez un statut.';
            }
            // Règle métier : on ne clôture pas une réclamation sans répondre à l'utilisateur
            if (in_array($old['statut'], ['resolue', 'rejetee'], true) && mb_strlen($old['reponse']) < 10) {
                $errors['reponse'] = 'Une réponse d\'au moins 10 caractères est obligatoire pour clôturer la réclamation.';
            } elseif (mb_strlen($old['reponse']) > 2000) {
                $errors['reponse'] = 'La réponse ne doit pas dépasser 2000 caractères.';
            }

            if ($errors === []) {
                $reclamation->setStatut($old['statut']);
                $reclamation->setReponse($old['reponse'] !== '' ? $old['reponse'] : null);
                $reclamation->setIdAdmin((int) $_SESSION['user_id']);   // l'admin connecté
                $this->enregistrerTraitement($reclamation);
                setFlash('success', 'Réclamation mise à jour.');
                $this->redirect('admin-reclamations');
            }
        }

        $this->render('reclamation-form', [
            'reclamation'       => $reclamation,
            'old'               => $old,
            'errors'            => $errors,
            'types'             => self::TYPES,
            'elements'          => self::ELEMENTS,
            'statuts'           => self::STATUTS,
            'statutsTraitement' => self::STATUTS_TRAITEMENT,
            'roles'             => UtilisateurController::ROLES,
        ]);
    }
}
