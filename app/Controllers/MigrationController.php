<?php

namespace App\Controllers;

use PDOException;

/**
 * Back office : exécution des scripts SQL des métiers avancés (database/metiers-avances.sql).
 * Évite de passer par phpMyAdmin : l'admin clique sur « Exécuter », chaque instruction est lancée
 * l'une après l'autre et le résultat est affiché. Les scripts utilisent IF NOT EXISTS : on peut les relancer.
 */
class MigrationController extends Controller
{
    /** Scripts autorisés (liste blanche : aucun nom de fichier ne vient de l'utilisateur) */
    private const SCRIPTS = [
        'metiers-avances' => 'Métiers avancés (notifications, messagerie, avis, 2FA, formations…)',
        'p4-candidatures-paiements' => 'Historique des candidatures et des paiements, livrables, référence de paiement, remboursements (après le script ci-dessus)',
        'reclamation-piece-jointe' => 'Réclamations : élément concerné et pièce jointe (capture d\'écran, facture, PDF)',
        'photo-profil' => 'Photo de profil des membres',
        'realisation-image' => 'Image des réalisations et galerie de la page d\'accueil',
        'pass-etudiant' => 'Mahara Pass : lien personnel de chaque étudiant (QR code, carte NFC)',
        'hebergement' => 'Hébergement en ligne (Vercel) : sessions et fichiers dans la base (inutile avec XAMPP)',
        'p4-paiements-avances' => 'Paiement sécurisé : code OTP, journal de sécurité, anti-doublon, date limite de livraison (après le script ci-dessus)',
    ];

    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-migrations';
        $this->title = 'Mise à jour de la base | Mahara Admin';

        $resultats = [];
        $script    = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $script = input($_POST, 'script');
            if (isset(self::SCRIPTS[$script])) {
                $resultats = $this->executer(__DIR__ . '/../../database/' . $script . '.sql');
            } elseif ($script === 'taches') {
                // Métier avancé : lancer tout de suite les réclamations automatiques (sans attendre 10 minutes)
                $n = \App\Models\TachesAuto::lancerSiNecessaire(true);
                $resultats = [['ok' => true, 'sql' => 'Vérification des délais (paiement 3 j, confirmation 7 j, rappel 24 h avant la date limite, retard de livraison)', 'message' => $n . ' action(s) automatique(s) : réclamations et rappels']];
            }
        }

        $this->render('migrations', [
            'scripts'   => self::SCRIPTS,
            'script'    => $script,
            'resultats' => $resultats,
            'tables'    => $this->db->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN),
            'colonnes'  => $this->colonnesManquantes(),
        ]);
    }

    /** Colonnes ajoutées par les métiers avancés qui manquent encore dans la base */
    private function colonnesManquantes(): array
    {
        $attendues = [
            'utilisateur' => ['ville', 'totp_secret', 'totp_actif', 'organisme', 'nom_organisme', 'photo'],
            'mission'     => ['urgente', 'type_mission', 'points', 'adresse', 'latitude', 'longitude'],
            'candidature' => ['ville_etudiant', 'date_acceptation', 'date_livraison', 'date_limite', 'rappel_echeance'],
            'paiement'    => ['taux_commission', 'commission', 'frais_urgence', 'confirme_biometrie',
                              'reference_transaction', 'prix_etudiant', 'montant_net_etudiant', 'cle_idempotence'],   // P4 · compléments
            'realisation' => ['image', 'visible_accueil'],
            'reclamation' => ['automatique', 'regle_auto', 'id_candidature', 'id_element', 'libelle_element', 'piece_jointe', 'nom_piece_jointe'],
        ];
        $existantes = $this->db->query(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()"
        )->fetchAll(\PDO::FETCH_COLUMN);
        $manquantes = [];
        foreach ($attendues as $table => $cols) {
            foreach ($cols as $col) {
                if (!in_array($table . '.' . $col, $existantes, true)) {
                    $manquantes[] = $table . '.' . $col;
                }
            }
        }
        return $manquantes;
    }

    /** Découpe le fichier en instructions (fin = « ; » en fin de ligne) et les exécute une par une */
    private function executer(string $fichier): array
    {
        $sql = (string) file_get_contents($fichier);
        $sql = preg_replace('/(^|\s)--\s.*$/m', '$1', $sql);            // retire les commentaires (lignes entières et fins de ligne)
        $instructions = array_filter(array_map('trim', preg_split('/;\s*$/m', $sql)));

        $resultats = [];
        foreach ($instructions as $instruction) {
            $resume = mb_substr(preg_replace('/\s+/', ' ', $instruction), 0, 90);
            try {
                $this->db->exec($instruction);
                $resultats[] = ['ok' => true, 'sql' => $resume, 'message' => 'OK'];
            } catch (PDOException $e) {
                $resultats[] = ['ok' => false, 'sql' => $resume, 'message' => $e->getMessage()];
            }
        }
        return $resultats;
    }
}
