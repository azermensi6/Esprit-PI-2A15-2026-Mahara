<?php

namespace App\Controllers;

/**
 * Module P1 · métier avancé : vérification de la carte étudiante par OCR.
 *
 * 1. L'étudiant envoie une photo de sa carte. Tesseract.js lit le texte DANS LE NAVIGATEUR
 *    (aucune image envoyée à un service extérieur).
 * 2. Le serveur analyse ce texte : prénom et nom du compte, établissement, mention « étudiant »,
 *    année universitaire -> score sur 100.
 * 3. Score suffisant (prénom + nom reconnus, 80 ou plus) -> validation automatique.
 *    Sinon -> en attente : l'administrateur compare la photo et le compte dans le back office.
 *    L'administrateur peut toujours annuler une validation automatique (le texte OCR vient du navigateur).
 *
 * L'image est rangée dans uploads/cartes (interdit au public) et n'est servie que par carte-etudiant.
 */
class VerificationController extends Controller
{
    public const STATUTS     = ['en_attente' => 'En attente', 'verifiee' => 'Vérifiée', 'refusee' => 'Refusée'];
    private const DOSSIER    = __DIR__ . '/../../uploads/cartes/';
    private const TAILLE_MAX = 4 * 1024 * 1024;   // 4 Mo
    private const TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const SEUIL_AUTO = 80;

    /** Mots qui désignent un établissement d'enseignement supérieur tunisien */
    private const ETABLISSEMENTS = [
        'universite', 'university', 'faculte', 'institut', 'ecole', 'esprit', 'iset', 'enit', 'insat', 'isg', 'ihec',
        'fst', 'fseg', 'ensi', 'supcom', 'isi', 'enis', 'enig', 'issat', 'isamm', 'polytech', 'tekup', 'superieur',
    ];

    // ==============================================================
    // ACCÈS AUX DONNÉES
    // ==============================================================

    public function findByEtudiant(int $idEtudiant): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM verification_etudiant WHERE id_etudiant = :id');
        $stmt->execute(['id' => $idEtudiant]);
        return $stmt->fetch() ?: null;
    }

    private function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT v.*, u.nom, u.prenom, u.email, u.telephone, u.statut AS statut_compte, u.date_inscription,
                    CONCAT(a.prenom, ' ', a.nom) AS admin
             FROM verification_etudiant v
             JOIN utilisateur u ON u.id_utilisateur = v.id_etudiant
             LEFT JOIN utilisateur a ON a.id_utilisateur = v.id_admin
             WHERE v.id_verification = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** true si l'étudiant a une carte vérifiée (utilisé par le portfolio et les candidatures) */
    public function estVerifie(int $idEtudiant): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM verification_etudiant WHERE id_etudiant = :id AND statut = 'verifiee'");
        $stmt->execute(['id' => $idEtudiant]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ==============================================================
    // ANALYSE DU TEXTE OCR (règles métier)
    // ==============================================================

    /** minuscules sans accents, ponctuation remplacée par des espaces */
    private static function normaliser(string $texte): string
    {
        $texte = mb_strtolower($texte, 'UTF-8');
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y',
        ]);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $texte));
    }

    /**
     * Le nom (un ou plusieurs mots, ex : « Ben Ali ») apparaît-il dans les mots lus ?
     * L'OCR se trompe parfois d'une lettre : on tolère 1 erreur pour les mots de 5 lettres ou plus.
     */
    private static function nomPresent(string $nom, array $mots): bool
    {
        $parties = array_filter(explode(' ', self::normaliser($nom)), fn($p) => strlen($p) >= 2);
        if ($parties === []) {
            return false;
        }
        foreach ($parties as $partie) {
            $trouve = false;
            foreach ($mots as $mot) {
                if ($mot === $partie || (strlen($partie) >= 5 && abs(strlen($mot) - strlen($partie)) <= 1 && levenshtein($mot, $partie) <= 1)) {
                    $trouve = true;
                    break;
                }
            }
            if (!$trouve) {
                return false;
            }
        }
        return true;
    }

    /** Analyse le texte lu sur la carte : ['score' => 0..100, 'criteres' => [libellé => bool], 'auto' => bool] */
    public static function analyser(string $texteOcr, string $prenom, string $nom): array
    {
        $texte = self::normaliser($texteOcr);
        $mots  = $texte === '' ? [] : explode(' ', $texte);

        $criteres = [
            'Prénom du compte'       => [30, self::nomPresent($prenom, $mots)],
            'Nom du compte'          => [30, self::nomPresent($nom, $mots)],
            'Établissement'          => [20, array_intersect(self::ETABLISSEMENTS, $mots) !== []],
            'Mention « étudiant »'   => [10, (bool) preg_match('/\b(etudiant|etudiante|student|carte)\b/', $texte)],
            'Année universitaire'    => [10, (bool) preg_match('/\b20\d{2}\s+20\d{2}\b|\bannee universitaire\b/', $texte)],
        ];

        $score = 0;
        foreach ($criteres as [$points, $ok]) {
            $score += $ok ? $points : 0;
        }
        $resultat = array_map(fn($c) => $c[1], $criteres);

        return [
            'score'    => $score,
            'criteres' => $resultat,
            'auto'     => $score >= self::SEUIL_AUTO && $resultat['Prénom du compte'] && $resultat['Nom du compte'],
        ];
    }

    /** « Prénom du compte, Établissement » : critères reconnus, pour la colonne details */
    private static function resumeCriteres(array $criteres): string
    {
        $ok = array_keys(array_filter($criteres));
        return $ok === [] ? 'Aucun élément reconnu' : implode(', ', $ok);
    }

    /** Vérifie le fichier envoyé et l'enregistre : [nom du fichier, null] ou [null, message d'erreur] */
    private function enregistrerImage(mixed $fichier): array
    {
        if (!is_array($fichier) || !isset($fichier['error']) || is_array($fichier['error'])) {
            return [null, 'Choisissez une photo de votre carte étudiante.'];
        }
        if ($fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, 'Choisissez une photo de votre carte étudiante.'];
        }
        if ($fichier['error'] === UPLOAD_ERR_INI_SIZE || $fichier['error'] === UPLOAD_ERR_FORM_SIZE || $fichier['size'] > self::TAILLE_MAX) {
            return [null, 'La photo ne doit pas dépasser 4 Mo.'];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return [null, 'L\'envoi de la photo a échoué. Réessayez.'];
        }

        // Le type est lu dans le contenu du fichier (jamais dans son nom ni dans ce qu'annonce le navigateur)
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset(self::TYPES[$type])) {
            return [null, 'Formats acceptés : JPG, PNG ou WEBP.'];
        }
        $dimensions = @getimagesize($fichier['tmp_name']);
        if ($dimensions === false || $dimensions[0] < 300 || $dimensions[1] < 200) {
            return [null, 'Image trop petite ou illisible : prenez une photo plus nette (au moins 300 × 200 pixels).'];
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
        if (!is_dir(self::DOSSIER) || !move_uploaded_file($fichier['tmp_name'], self::DOSSIER . $nom)) {
            return [null, 'Impossible d\'enregistrer la photo sur le serveur.'];
        }
        return [$nom, null];
    }

    private function supprimerImage(?string $fichier): void
    {
        if ($fichier && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fichier) && is_file(self::DOSSIER . $fichier)) {
            unlink(self::DOSSIER . $fichier);
        }
    }

    // ==============================================================
    // FRONT OFFICE : index.php?page=verification-etudiant (étudiant)
    // ==============================================================

    public function formulaire(): void
    {
        $this->requireFrontRole(['etudiant'], 'verification-etudiant');
        $user         = currentUser();
        $verification = $this->findByEtudiant($user['id']);
        $erreur       = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();

            if ($verification !== null && $verification['statut'] === 'verifiee') {
                setFlash('success', 'Votre carte est déjà vérifiée.');
                $this->redirect('portfolio');
            }

            $texte = mb_substr(input($_POST, 'texte_ocr'), 0, 5000);
            [$fichier, $erreur] = $this->enregistrerImage($_FILES['carte'] ?? null);

            if ($fichier !== null) {
                $analyse = self::analyser($texte, $user['prenom'], $user['nom']);
                $valeurs = [
                    'fichier' => $fichier, 'texte' => $texte !== '' ? $texte : null, 'score' => $analyse['score'],
                    'details' => self::resumeCriteres($analyse['criteres']),
                    'statut'  => $analyse['auto'] ? 'verifiee' : 'en_attente', 'auto' => $analyse['auto'] ? 1 : 0,
                    'traite'  => $analyse['auto'] ? date('Y-m-d H:i:s') : null, 'etu' => $user['id'],
                ];

                if ($verification === null) {
                    $this->db->prepare(
                        'INSERT INTO verification_etudiant (fichier, texte_ocr, score, details, statut, validation_auto, date_traitement, id_etudiant)
                         VALUES (:fichier, :texte, :score, :details, :statut, :auto, :traite, :etu)'
                    )->execute($valeurs);
                } else {
                    // Nouvel envoi après un refus (ou pour remplacer une photo en attente)
                    $this->db->prepare(
                        'UPDATE verification_etudiant SET fichier = :fichier, texte_ocr = :texte, score = :score, details = :details,
                                statut = :statut, validation_auto = :auto, date_traitement = :traite, motif_refus = NULL,
                                id_admin = NULL, date_envoi = NOW()
                         WHERE id_etudiant = :etu'
                    )->execute($valeurs);
                    $this->supprimerImage($verification['fichier']);
                }

                setFlash('success', $analyse['auto']
                    ? 'Carte vérifiée automatiquement (score ' . $analyse['score'] . '/100) : badge « Étudiant vérifié » débloqué, +25 points !'
                    : 'Carte envoyée (score ' . $analyse['score'] . '/100) : un administrateur va la vérifier rapidement.');
                if ($analyse['auto']) {
                    $_SESSION['nouveaux_badges'] = ['Étudiant vérifié'];
                }
                $this->redirect('portfolio');
            }
        }

        $this->renderFront('verification-etudiant', [
            'verification' => $verification,
            'statuts'      => self::STATUTS,
            'erreur'       => $erreur,
            'seuil'        => self::SEUIL_AUTO,
        ]);
    }

    /** index.php?page=carte-etudiant(&id=) : image de la carte, pour son propriétaire ou un administrateur */
    public function image(): void
    {
        AuthController::requireAuth('accueil');
        $id = (int) input($_GET, 'id');

        if (isAdmin() && $id > 0) {
            $stmt = $this->db->prepare('SELECT fichier FROM verification_etudiant WHERE id_verification = :id');
            $stmt->execute(['id' => $id]);
        } else {
            $stmt = $this->db->prepare('SELECT fichier FROM verification_etudiant WHERE id_etudiant = :id');
            $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        }
        $fichier = $stmt->fetchColumn();

        if (!$fichier || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fichier, $m) || !is_file(self::DOSSIER . $fichier)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . array_search($m[1], self::TYPES, true));
        header('Content-Length: ' . filesize(self::DOSSIER . $fichier));
        header('Cache-Control: private, no-store');
        readfile(self::DOSSIER . $fichier);
        exit;
    }

    // ==============================================================
    // BACK OFFICE : index.php?page=admin-verifications
    // ==============================================================

    public function liste(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-verifications';
        $this->title = 'Vérifications étudiantes | Mahara Admin';

        $statut = input($_GET, 'statut');
        $sql = "SELECT v.id_verification, v.score, v.details, v.statut, v.validation_auto, v.date_envoi,
                       u.nom, u.prenom, u.email
                FROM verification_etudiant v JOIN utilisateur u ON u.id_utilisateur = v.id_etudiant";
        $params = [];
        if (isset(self::STATUTS[$statut])) {
            $sql .= ' WHERE v.statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . " ORDER BY v.statut = 'en_attente' DESC, v.date_envoi DESC");
        $stmt->execute($params);

        $this->render('verifications', [
            'verifications' => $stmt->fetchAll(),
            'statuts'       => self::STATUTS,
            'statut'        => $statut,
            'flash'         => takeFlash(),
        ]);
    }

    /** index.php?page=admin-verification-form&id=3 : comparer la carte au compte, valider ou refuser */
    public function traitement(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-verification-form';
        $this->title = 'Vérifier une carte étudiante | Mahara Admin';

        $id = (int) input($_GET, 'id');
        $v  = $this->findById($id);
        if ($v === null) {
            setFlash('danger', 'Vérification introuvable.');
            $this->redirect('admin-verifications');
        }

        $erreur = '';
        $motif  = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $action = input($_POST, 'action');
            $motif  = input($_POST, 'motif_refus');

            if ($action === 'valider') {
                $this->db->prepare(
                    "UPDATE verification_etudiant SET statut = 'verifiee', validation_auto = 0, motif_refus = NULL,
                            id_admin = :admin, date_traitement = NOW() WHERE id_verification = :id"
                )->execute(['admin' => $_SESSION['user_id'], 'id' => $id]);
                setFlash('success', 'Carte de ' . $v['prenom'] . ' ' . $v['nom'] . ' validée.');
                $this->redirect('admin-verifications');
            }
            if ($action === 'refuser') {
                if (mb_strlen($motif) < 5 || mb_strlen($motif) > 255) {
                    $erreur = 'Indiquez le motif du refus (5 à 255 caractères) : il sera affiché à l\'étudiant.';
                } else {
                    $this->db->prepare(
                        "UPDATE verification_etudiant SET statut = 'refusee', validation_auto = 0, motif_refus = :motif,
                                id_admin = :admin, date_traitement = NOW() WHERE id_verification = :id"
                    )->execute(['motif' => $motif, 'admin' => $_SESSION['user_id'], 'id' => $id]);
                    setFlash('success', 'Carte refusée : l\'étudiant peut envoyer une nouvelle photo.');
                    $this->redirect('admin-verifications');
                }
            }
        }

        $this->render('verification-form', [
            'v'        => $v,
            'analyse'  => self::analyser((string) $v['texte_ocr'], $v['prenom'], $v['nom']),
            'statuts'  => self::STATUTS,
            'erreur'   => $erreur,
            'motif'    => $motif,
        ]);
    }
}
