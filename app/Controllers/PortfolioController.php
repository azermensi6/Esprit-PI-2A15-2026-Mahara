<?php

namespace App\Controllers;

use App\Models\ImageRealisation;
use App\Models\Recompense;

/**
 * Front office · P1 Portfolio : réalisations de l'étudiant connecté (ajout, modification, suppression).
 * Chaque réalisation est rattachée à une compétence (jointure realisation -> competence).
 */
class PortfolioController extends Controller
{
    public function competences(): array
    {
        return $this->db->query('SELECT id_competence, nom FROM competence ORDER BY nom')->fetchAll();
    }

    public function realisationsDe(int $idEtudiant): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, c.nom AS competence FROM realisation r
             JOIN competence c ON c.id_competence = r.id_competence
             WHERE r.id_etudiant = :id
             ORDER BY r.date_realisation DESC, r.id_realisation DESC'
        );
        $stmt->execute(['id' => $idEtudiant]);
        return $stmt->fetchAll();
    }

    /** Compteurs d'activité de l'étudiant, pour calculer ses points et ses badges */
    public function statsRecompenses(int $idEtudiant): array
    {
        $id = ['id' => $idEtudiant];
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS realisations,
                    COUNT(DISTINCT id_competence) AS competences,
                    COALESCE(SUM(lien IS NOT NULL AND lien <> ''), 0) AS avec_lien,
                    COALESCE(SUM(CHAR_LENGTH(COALESCE(description, '')) >= 50), 0) AS avec_description
             FROM realisation WHERE id_etudiant = :id"
        );
        $stmt->execute($id);
        $s = array_map('intval', $stmt->fetch());

        // Compétence la plus travaillée (badge « Spécialiste … »)
        $stmt = $this->db->prepare(
            'SELECT c.nom, COUNT(*) AS nb FROM realisation r JOIN competence c ON c.id_competence = r.id_competence
             WHERE r.id_etudiant = :id GROUP BY c.id_competence ORDER BY nb DESC, c.nom LIMIT 1'
        );
        $stmt->execute($id);
        $top = $stmt->fetch();
        $s['max_par_competence'] = $top ? (int) $top['nb'] : 0;
        $s['competence_max']     = $top ? $top['nom'] : null;

        $compter = function (string $sql) use ($id): int {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($id);
            return (int) $stmt->fetchColumn();
        };
        $s['verifie']   = $compter("SELECT COUNT(*) FROM verification_etudiant WHERE id_etudiant = :id AND statut = 'verifiee'") > 0;
        $s['acceptees'] = $compter("SELECT COUNT(*) FROM candidature WHERE id_etudiant = :id AND statut IN ('acceptee','livree')");
        $s['payees']    = $compter(
            "SELECT COUNT(*) FROM paiement p JOIN candidature c ON c.id_candidature = p.id_candidature
             WHERE c.id_etudiant = :id AND p.statut = 'libere'"
        );
        // Métier avancé · missions citoyennes validées par un organisme : nombre et points gagnés
        try {
            $s['citoyennes']      = $compter("SELECT COUNT(*) FROM candidature c JOIN mission m ON m.id_mission = c.id_mission WHERE c.id_etudiant = :id AND c.statut = 'livree' AND m.type_mission = 'citoyenne'");
            $s['points_citoyens'] = $compter("SELECT COALESCE(SUM(m.points), 0) FROM candidature c JOIN mission m ON m.id_mission = c.id_mission WHERE c.id_etudiant = :id AND c.statut = 'livree' AND m.type_mission = 'citoyenne'");
        } catch (\PDOException) {
            $s['citoyennes'] = $s['points_citoyens'] = 0;            // base pas encore mise à jour
        }
        return $s;
    }

    /** Points, niveau et badges de l'étudiant */
    public function recompenses(int $idEtudiant): array
    {
        return Recompense::calculer($this->statsRecompenses($idEtudiant));
    }

    private function findDe(int $idRealisation, int $idEtudiant): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM realisation WHERE id_realisation = :r AND id_etudiant = :e');
        $stmt->execute(['r' => $idRealisation, 'e' => $idEtudiant]);
        return $stmt->fetch() ?: null;
    }

    private function valider(array $d, array $idsCompetences): array
    {
        $errors = [];
        $n = mb_strlen($d['titre']);
        if ($n < 3 || $n > 120) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 120 caractères.';
        }
        if (!in_array((int) $d['id_competence'], $idsCompetences, true)) {
            $errors['id_competence'] = 'Choisissez une compétence.';
        }
        if ($d['lien'] !== '' && (!filter_var($d['lien'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $d['lien']) || mb_strlen($d['lien']) > 255)) {
            $errors['lien'] = 'Le lien doit commencer par http:// ou https://.';
        }
        if ($d['date_realisation'] !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $d['date_realisation']);
            if (!$date || $date->format('Y-m-d') !== $d['date_realisation']) {
                $errors['date_realisation'] = 'Date invalide.';
            } elseif ($d['date_realisation'] > date('Y-m-d')) {
                $errors['date_realisation'] = 'La date ne peut pas être dans le futur.';
            }
        }
        if (mb_strlen($d['description']) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }
        return $errors;
    }

    /** index.php?page=portfolio : liste + suppression (POST) */
    public function index(): void
    {
        $this->requireFrontRole(['etudiant'], 'portfolio');
        $idEtudiant = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $stmt = $this->db->prepare('DELETE FROM realisation WHERE id_realisation = :r AND id_etudiant = :e');
            $idRea = (int) input($_POST, 'id_realisation');
            $image = ImageRealisation::deLEtudiant($idEtudiant)[$idRea] ?? null;
            $stmt->execute(['r' => $idRea, 'e' => $idEtudiant]);
            if ($stmt->rowCount()) {
                ImageRealisation::supprimerFichier($image);
            }
            setFlash($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Réalisation supprimée.' : 'Réalisation introuvable.');
            $this->redirect('portfolio');
        }

        $realisations = $this->realisationsDe($idEtudiant);
        $nouveaux     = $_SESSION['nouveaux_badges'] ?? [];   // badges débloqués par la dernière action (animation)
        unset($_SESSION['nouveaux_badges']);

        // Jointure du module : nombre de réalisations par compétence [id => ['nom', 'nb']]
        $parCompetence = [];
        foreach ($realisations as $r) {
            $idComp = (int) $r['id_competence'];
            $parCompetence[$idComp] ??= ['nom' => $r['competence'], 'nb' => 0];
            $parCompetence[$idComp]['nb']++;
        }
        // Clic sur une compétence : seules ses réalisations sont affichées
        $filtre = (int) input($_GET, 'competence');
        if (!isset($parCompetence[$filtre])) {
            $filtre = 0;
        }

        $this->renderFront('portfolio', [
            'realisations'     => $filtre > 0 ? array_values(array_filter($realisations, fn($r) => (int) $r['id_competence'] === $filtre)) : $realisations,
            'nbTotal'          => count($realisations),
            'parCompetence'    => $parCompetence,
            'filtreCompetence' => $filtre,
            'recompenses'   => $this->recompenses($idEtudiant),
            'points'        => Recompense::POINTS,
            'verification'  => (new VerificationController())->findByEtudiant($idEtudiant),
            'nouveaux'      => $nouveaux,
            'flash'         => takeFlash(),
        ]);
    }

    /** index.php?page=ajouter-realisation (&id=3 pour modifier) */
    public function formulaire(): void
    {
        $this->requireFrontRole(['etudiant'], 'ajouter-realisation', $_GET);
        $idEtudiant = (int) $_SESSION['user_id'];

        $id  = (int) input($_GET, 'id');
        $rea = $id > 0 ? $this->findDe($id, $idEtudiant) : null;
        if ($id > 0 && $rea === null) {
            setFlash('danger', 'Réalisation introuvable.');
            $this->redirect('portfolio');
        }

        $competences = $this->competences();
        $champs = ['titre', 'id_competence', 'date_realisation', 'lien', 'description'];
        $old = array_fill_keys($champs, '');
        if ($rea) {
            foreach ($champs as $c) {
                $old[$c] = (string) $rea[$c];
            }
        }
        $errors  = [];
        $image   = $rea['image'] ?? null;                                // image déjà enregistrée
        $visible = !empty($rea['visible_accueil']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $visible = input($_POST, 'visible_accueil') === '1';
            foreach ($champs as $c) {
                $old[$c] = input($_POST, $c);
            }
            $errors = $this->valider($old, array_map(fn($c) => (int) $c['id_competence'], $competences));

            // L'image n'est rangée que si le reste du formulaire est correct
            $nouvelle = null;
            if ($errors === []) {
                [$nouvelle, $erreurImage] = ImageRealisation::recevoir($_FILES['image'] ?? null);
                if ($erreurImage !== null) {
                    $errors['image'] = $erreurImage;
                }
            }
            $garder = $nouvelle ?? (input($_POST, 'retirer_image') === '1' ? null : $image);
            if ($errors === [] && $visible && $garder === null) {
                $errors['image'] = 'Ajoutez une image pour afficher ce travail sur l\'accueil.';
            }

            if ($errors === []) {
                $v = [
                    'titre' => $old['titre'], 'description' => $old['description'] !== '' ? $old['description'] : null,
                    'lien' => $old['lien'] !== '' ? $old['lien'] : null,
                    'date' => $old['date_realisation'] !== '' ? $old['date_realisation'] : null,
                    'comp' => (int) $old['id_competence'], 'etu' => $idEtudiant,
                ];
                $avant = Recompense::calculer($this->statsRecompenses($idEtudiant));
                if ($rea) {
                    $this->db->prepare(
                        'UPDATE realisation SET titre = :titre, description = :description, lien = :lien,
                                date_realisation = :date, id_competence = :comp
                         WHERE id_realisation = :id AND id_etudiant = :etu'
                    )->execute($v + ['id' => $id]);
                } else {
                    $this->db->prepare(
                        'INSERT INTO realisation (titre, description, lien, date_realisation, id_competence, id_etudiant)
                         VALUES (:titre, :description, :lien, :date, :comp, :etu)'
                    )->execute($v);
                    $id = (int) $this->db->lastInsertId();
                }
                $imageOk = ImageRealisation::enregistrer($id, $garder, $visible);
                ImageRealisation::supprimerFichier($imageOk ? ($garder !== $image ? $image : null) : $nouvelle);

                // Récompense : points gagnés et badges débloqués par cette réalisation
                $apres    = Recompense::calculer($this->statsRecompenses($idEtudiant));
                $gain     = $apres['points'] - $avant['points'];
                $nouveaux = array_values(array_diff_key(Recompense::codesObtenus($apres), Recompense::codesObtenus($avant)));
                $message  = $rea ? 'Réalisation modifiée.' : 'Réalisation ajoutée à votre portfolio.';
                if (!$imageOk && $nouvelle !== null) {
                    $message .= ' L\'image n\'a pas pu être enregistrée : un administrateur doit exécuter « realisation-image » dans Mise à jour de la base.';
                }
                if ($gain > 0) {
                    $message .= ' +' . $gain . ' points !';
                }
                if ($nouveaux !== []) {
                    $message .= ' Nouveau badge : ' . implode(', ', $nouveaux) . '.';
                    $_SESSION['nouveaux_badges'] = $nouveaux;
                }
                if ($apres['niveau'] !== $avant['niveau']) {
                    $message .= ' Vous passez au niveau ' . $apres['niveau'] . ' !';
                }
                setFlash('success', $message);
                $this->redirect('portfolio');
            }
        }

        $this->renderFront('ajouter-realisation', [
            'old' => $old, 'errors' => $errors, 'competences' => $competences,
            'edition' => $rea !== null, 'id' => $id,
            'image' => ImageRealisation::url($image), 'visible' => $visible,
        ]);
    }
}
