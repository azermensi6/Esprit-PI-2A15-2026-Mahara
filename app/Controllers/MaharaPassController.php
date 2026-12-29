<?php

namespace App\Controllers;

use App\Models\Confiance;
use App\Models\ImageRealisation;
use App\Models\MaharaPass;
use App\Services\CodeQr;
use PDOException;

/**
 * Mahara Pass : le passeport de compétences d'un étudiant, à ouvrir et à feuilleter.
 *   index.php?page=mahara-pass          étudiant connecté : son propre passeport et ses réglages ; sinon le passeport spécimen
 *   index.php?page=mahara-pass&c=CODE   passeport public d'un étudiant qui l'a activé (QR code, carte NFC), sans connexion
 *   index.php?page=mahara-pass&demo=1   toujours le spécimen
 *   …&fragment=1                        le passeport seul, chargé par mahara-pass.js dans une fenêtre
 *   index.php?page=mahara-pass-reglage  (POST) activer, désactiver, changer le code
 */
class MaharaPassController extends Controller
{
    public function index(): void
    {
        $user  = currentUser();
        $code  = input($_GET, 'c');
        $etat  = 'specimen';
        $pass  = null;
        $lien  = self::adresse(['demo' => 1]);

        if ($code !== '') {
            header('X-Robots-Tag: noindex, nofollow');         // jamais dans Google
            header('Referrer-Policy: no-referrer');            // le code ne fuit pas vers un autre site
            $id   = MaharaPass::etudiantDuCode($code);
            $etat = $id === null ? 'introuvable' : 'public';
            if ($id === null) {
                http_response_code(404);
            } else {
                $pass = $this->pour($id);
                $lien = self::adresse(['c' => $code]);
            }
        } elseif (!isset($_GET['demo']) && $user !== null && $user['role'] === 'etudiant') {
            $pass  = $this->pour($user['id']);
            $perso = MaharaPass::de($user['id']);
            $etat  = !MaharaPass::compteValide($user['id']) ? 'attente' : ($perso !== null && (int) $perso['actif'] === 1 ? 'actif' : 'inactif');
            $lien  = $etat === 'actif' ? self::adresse(['c' => $perso['code']]) : null;
        } else {
            $pass = self::specimen();
        }

        $this->renderFront(isset($_GET['fragment']) ? 'includes/passeport' : 'mahara-pass', [
            'pass'   => $pass,
            'etat'   => $etat,
            'lien'   => $lien,
            'qr'     => $pass !== null && $lien !== null ? CodeQr::svg($lien, 'QR code du Mahara Pass') : null,
            'depart' => input($_GET, 'voir') === 'code' ? 6 : 1,
            'flash'  => isset($_GET['fragment']) ? null : takeFlash(),
        ]);
    }

    /** Réglages du Pass par l'étudiant (formulaires de la dernière page du passeport) */
    public function reglage(): void
    {
        $this->requireFrontRole(['etudiant'], 'mahara-pass');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $id = currentUser()['id'];
            if (input($_POST, 'action') !== 'desactiver' && !MaharaPass::compteValide($id)) {
                setFlash('danger', 'Votre compte doit d\'abord être validé par un administrateur.');
                $this->redirect('mahara-pass', ['voir' => 'code']);
            }
            [$ok, $message] = match (input($_POST, 'action')) {
                'activer'    => [MaharaPass::activer($id), 'Votre Pass est actif : toute personne qui a le lien peut le voir.'],
                'changer'    => [MaharaPass::activer($id, true), 'Nouveau code créé. L\'ancien QR code et l\'ancienne carte NFC ne marchent plus.'],
                'desactiver' => [MaharaPass::desactiver($id), 'Votre Pass est désactivé : plus personne ne peut le voir.'],
                default      => [false, ''],
            };
            setFlash($ok ? 'success' : 'danger', $ok ? $message : 'Action impossible : un administrateur doit exécuter « pass-etudiant » dans Mise à jour de la base.');
        }
        $this->redirect('mahara-pass', ['voir' => 'code']);
    }

    /** Contenu du passeport d'un étudiant, à partir de son activité réelle */
    private function pour(int $id): array
    {
        $lire = function (string $sql) use ($id): array {
            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute(['id' => $id]);
                return $stmt->fetchAll();
            } catch (PDOException) {
                return [];                                     // base pas encore mise à jour
            }
        };
        $u = $lire('SELECT prenom, nom, ville, date_inscription FROM utilisateur WHERE id_utilisateur = :id')[0];
        $confiance = Confiance::pour($id);

        $images = ImageRealisation::deLEtudiant($id);
        $realisations = array_map(
            fn(array $r): array => ['titre' => $r['titre'], 'competence' => $r['competence'], 'image' => ImageRealisation::url($images[$r['id_realisation']] ?? null)],
            $lire('SELECT r.id_realisation, r.titre, c.nom AS competence FROM realisation r JOIN competence c ON c.id_competence = r.id_competence
                   WHERE r.id_etudiant = :id ORDER BY r.image IS NULL, r.date_realisation DESC LIMIT 3')
        );

        $tampons = [];
        foreach ($lire("SELECT m.titre, m.type_mission, COALESCE(c.date_livraison, p.date_paiement, c.date_candidature) AS date
                        FROM candidature c JOIN mission m ON m.id_mission = c.id_mission LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                        WHERE c.id_etudiant = :id AND (p.statut = 'libere' OR (c.statut = 'livree' AND m.type_mission = 'citoyenne'))
                        ORDER BY date DESC LIMIT 5") as $m) {
            $tampons[] = ['type' => $m['type_mission'] === 'citoyenne' ? 'citoyenne' : 'mission', 'titre' => $m['titre'], 'date' => $m['date']];
        }
        foreach ($lire("SELECT f.titre, i.date_fin AS date FROM inscription_formation i JOIN formation f ON f.id_formation = i.id_formation
                        WHERE i.id_etudiant = :id AND i.statut = 'terminee' ORDER BY i.date_fin DESC LIMIT 2") as $f) {
            $tampons[] = ['type' => 'certificat', 'titre' => $f['titre'], 'date' => $f['date']];
        }
        usort($tampons, fn($a, $b) => strcmp((string) $b['date'], (string) $a['date']));

        return [
            'specimen'     => false,
            'id'           => $id,
            'prenom'       => $u['prenom'],
            'nom'          => $u['nom'],
            'ville'        => $u['ville'] ?: 'Tunisie',
            'depuis'       => $u['date_inscription'],
            'niveau'       => (new PortfolioController())->recompenses($id)['niveau'],
            'confiance'    => $confiance,
            'competences'  => $lire('SELECT c.nom, COUNT(*) AS nb FROM realisation r JOIN competence c ON c.id_competence = r.id_competence
                                     WHERE r.id_etudiant = :id GROUP BY c.id_competence, c.nom ORDER BY nb DESC, c.nom LIMIT 4'),
            'tampons'      => array_slice($tampons, 0, 6),
            'realisations' => $realisations,
            'avis'         => array_values(array_filter(Confiance::avis($id, 6), fn($a) => (string) $a['commentaire'] !== ''))[0] ?? null,
        ];
    }

    /** Étudiante fictive : la même que le compte de démonstration (database/demo) */
    private static function specimen(): array
    {
        $jour = fn(int $n): string => date('Y-m-d', strtotime("-$n days"));
        return [
            'specimen' => true, 'id' => 0, 'prenom' => 'Rania', 'nom' => 'Chaabane', 'ville' => 'Tunis', 'depuis' => $jour(120), 'niveau' => 'Expert',
            'confiance' => ['score' => 90, 'libelle' => 'Confiance élevée', 'moyenne' => 5.0, 'nb_avis' => 3, 'reussies' => 3, 'verifie' => true],
            'competences' => [['nom' => 'Design graphique', 'nb' => 3], ['nom' => 'Réseaux sociaux', 'nb' => 1]],
            'tampons' => [
                ['type' => 'mission', 'titre' => 'Cartes d\'invitation pour un gala', 'date' => $jour(19)],
                ['type' => 'certificat', 'titre' => 'Identité visuelle : du brief au logo', 'date' => $jour(30)],
                ['type' => 'mission', 'titre' => 'Affiche pour un festival de musique', 'date' => $jour(60)],
                ['type' => 'mission', 'titre' => 'Logo et enseigne d\'un café', 'date' => $jour(94)],
            ],
            'realisations' => [
                ['titre' => 'Identité de l\'huile d\'olive Zitouna', 'competence' => 'Design graphique', 'image' => 'app/Views/front/assets/img/pass/identite.png'],
                ['titre' => 'Affiche « Nuits de la Musique »', 'competence' => 'Design graphique', 'image' => 'app/Views/front/assets/img/pass/affiche.png'],
                ['titre' => 'Logo et enseigne du Café Jasmin', 'competence' => 'Design graphique', 'image' => 'app/Views/front/assets/img/pass/logo-cafe.png'],
            ],
            'avis' => ['note' => 5, 'commentaire' => 'Très à l\'écoute, l\'enseigne est magnifique.', 'client' => 'Walid C.'],
        ];
    }

    /**
     * Adresse complète du passeport, pour le QR code et la carte NFC (la plus courte possible : QR code plus facile à lire). Un téléphone ne peut pas ouvrir « localhost » :
     * en local, on le remplace par l'adresse du PC sur le Wi-Fi.
     */
    private static function adresse(array $parametres): string
    {
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $hote)) {
            $hote = 'localhost';
        }
        if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $hote, $m)) {
            // Adresse de la carte réseau qui mène à Internet (et non celle de VirtualBox) : « connecter » un socket UDP n'envoie rien
            $socket = @stream_socket_client('udp://192.0.2.1:9', $code, $erreur, 1);
            $ip = $socket ? (string) strtok((string) stream_socket_get_name($socket, false), ':') : '';
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !str_starts_with($ip, '127.')) {
                $hote = $ip . ($m[2] ?? '');
            }
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $dossier = rtrim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/');
        return ($https ? 'https' : 'http') . '://' . $hote . $dossier . '/?' . http_build_query(['page' => 'mahara-pass'] + $parametres);
    }
}
