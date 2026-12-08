<?php

namespace App\Models;

use PDO;

class Commande extends Model
{
    public static function pourClient(int $clientId): array
    {
        $stmt = self::db()->prepare(
            'SELECT co.id_commande,co.date_creation,co.date_limite,co.date_livraison,co.statut,
                    ca.id_candidature,ca.id_etudiant,ca.statut AS statut_candidature,
                    cl.statut AS statut_client,cl.email_verifie AS client_email_verifie,
                    CONCAT(u.prenom," ",u.nom) AS etudiant,
                    m.titre,p.id_paiement,p.montant,p.prix_etudiant,p.taux_commission,
                    p.montant_commission,p.montant_net_etudiant,p.statut AS statut_paiement,
                    p.mode_test,p.reference_transaction,etst.statut AS statut_escrow_test,l.id_livrable,l.description AS description_livrable,
                    l.date_soumission,e.note AS note_existante
             FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature
             JOIN mission m ON m.id_mission=ca.id_mission JOIN utilisateur u ON u.id_utilisateur=ca.id_etudiant
             JOIN utilisateur cl ON cl.id_utilisateur=m.id_client
             LEFT JOIN paiement p ON p.id_candidature=ca.id_candidature
             LEFT JOIN escrow_test etst ON etst.id_paiement=p.id_paiement
             LEFT JOIN livrable l ON l.id_commande=co.id_commande
             LEFT JOIN evaluation e ON e.id_commande=co.id_commande
             WHERE m.id_client=:client ORDER BY co.date_creation DESC,co.id_commande DESC'
        );
        $stmt->execute(['client'=>$clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function messages(int $orderId, int $userId): ?array
    {
        $db = self::db();
        $participant = $db->prepare('SELECT ca.id_etudiant,m.id_client FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature JOIN mission m ON m.id_mission=ca.id_mission WHERE co.id_commande=:id');
        $participant->execute(['id'=>$orderId]);
        $people = $participant->fetch(PDO::FETCH_ASSOC);
        if (!$people || !in_array($userId, [(int)$people['id_etudiant'],(int)$people['id_client']], true)) return null;
        $stmt = $db->prepare('SELECT mc.*,CONCAT(u.prenom," ",u.nom) AS expediteur FROM message_commande mc JOIN utilisateur u ON u.id_utilisateur=mc.id_expediteur WHERE mc.id_commande=:order ORDER BY mc.date_creation,mc.id_message');
        $stmt->execute(['order'=>$orderId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $db->prepare('UPDATE message_commande SET date_lecture=CURRENT_TIMESTAMP WHERE id_commande=:order AND id_destinataire=:user AND date_lecture IS NULL')->execute(['order'=>$orderId,'user'=>$userId]);
        return $rows;
    }

    public static function envoyerMessage(int $orderId, int $userId, string $content): bool
    {
        $content = trim($content);
        if ($content === '' || mb_strlen($content) > 4000) return false;
        $db = self::db();
        $stmt = $db->prepare('SELECT ca.id_etudiant,m.id_client,m.titre FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature JOIN mission m ON m.id_mission=ca.id_mission WHERE co.id_commande=:id');
        $stmt->execute(['id'=>$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order || !in_array($userId, [(int)$order['id_etudiant'],(int)$order['id_client']], true)) return false;
        $recipient = $userId === (int)$order['id_client'] ? (int)$order['id_etudiant'] : (int)$order['id_client'];
        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO message_commande (id_commande,id_expediteur,id_destinataire,contenu) VALUES (:order,:sender,:recipient,:content)')->execute(['order'=>$orderId,'sender'=>$userId,'recipient'=>$recipient,'content'=>$content]);
            Notification::creer($recipient,'message','Nouveau message au sujet d’une commande','Vous avez reçu un message concernant « '.$order['titre'].' ».',$userId,'messages-commande',$orderId);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function soumettreLivrable(int $orderId, int $studentId, string $filename, string $description): bool
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $lock = $db->prepare(
                "SELECT co.id_commande, co.statut, ca.id_candidature, ca.id_etudiant, m.id_client, m.titre, p.mode_test
                 FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature
                 JOIN mission m ON m.id_mission=ca.id_mission
                 JOIN paiement p ON p.id_candidature=ca.id_candidature
                 WHERE co.id_commande=:id AND ca.id_etudiant=:student
                   AND co.statut IN ('paiement_test','paiement_confirme','fonds_reserves','livraison_attente')
                 FOR UPDATE"
            );
            $lock->execute(['id' => $orderId, 'student' => $studentId]);
            $order = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                $db->rollBack();
                return false;
            }
            $db->prepare('INSERT INTO livrable (id_commande,nom_fichier,description) VALUES (:order,:file,:description)')
                ->execute(['order' => $orderId, 'file' => $filename, 'description' => $description]);
            $db->prepare("UPDATE commande SET date_livraison=CURRENT_TIMESTAMP, statut='validation_client' WHERE id_commande=:id")
                ->execute(['id' => $orderId]);
            if ((int) $order['mode_test'] === 1 && !EscrowTest::transitionner((int) $order['id_candidature'], 'livraison_soumise', $studentId, 'Livrable remis; progression escrow de test. Aucun fonds réel réservé.')) {
                throw new \RuntimeException('Transition escrow de test invalide.');
            }
            Notification::creer((int) $order['id_client'], 'livraison', 'Livraison à valider', 'Un livrable a été soumis pour « ' . $order['titre'] . ' ». Vérifiez le travail livré.', $studentId, 'candidatures-recues', (int) $order['id_candidature']);
            $admins = $db->query("SELECT id_utilisateur FROM utilisateur WHERE role='admin' AND statut='actif'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) {
                Notification::creer((int) $adminId, 'livraison', 'Livrable soumis', 'Un étudiant a soumis un livrable à la validation du client.', $studentId, 'admin-commandes');
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function confirmerLivraison(int $orderId, int $clientId): bool
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $lock = $db->prepare(
                "SELECT co.statut, ca.id_candidature, ca.id_etudiant, m.titre, p.mode_test FROM commande co
                 JOIN candidature ca ON ca.id_candidature=co.id_candidature
                 JOIN mission m ON m.id_mission=ca.id_mission
                 JOIN paiement p ON p.id_candidature=ca.id_candidature
                 WHERE co.id_commande=:id AND m.id_client=:client AND co.date_livraison IS NOT NULL FOR UPDATE"
            );
            $lock->execute(['id' => $orderId, 'client' => $clientId]);
            $order = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$order || $order['statut'] !== 'validation_client') {
                $db->rollBack();
                return false;
            }
            // Delivery validation is not a financial release; provider confirmation is a separate action.
            $db->prepare("UPDATE commande SET statut='livraison_validee' WHERE id_commande=:id")
                ->execute(['id' => $orderId]);
            if ((int)$order['mode_test'] === 1) {
                if (!EscrowTest::transitionner((int)$order['id_candidature'],'validation_client',$clientId,'Validation client du livrable dans le parcours escrow de test.')
                    || !EscrowTest::transitionner((int)$order['id_candidature'],'liberation_simulee',$clientId,'Libération simulée en mode test; aucun fonds réel transféré.')) {
                    throw new \RuntimeException('Transition escrow de test invalide.');
                }
            }
            Notification::creer((int) $order['id_etudiant'], 'livraison', 'Livraison validée', 'Le client a validé la livraison de « ' . $order['titre'] . ' ».', $clientId, 'mes-candidatures', (int) $order['id_candidature']);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function fichierAccessible(int $livrableId, int $userId, bool $admin): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT l.nom_fichier, l.description, l.id_commande
             FROM livrable l JOIN commande co ON co.id_commande=l.id_commande
             JOIN candidature ca ON ca.id_candidature=co.id_candidature
             JOIN mission m ON m.id_mission=ca.id_mission
             WHERE l.id_livrable=:id AND (:admin=1 OR ca.id_etudiant=:student OR m.id_client=:client)'
        );
        $stmt->execute(['id' => $livrableId, 'admin' => $admin ? 1 : 0, 'student' => $userId, 'client' => $userId]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$file || !preg_match('/^[a-f0-9]{32}\.(pdf|zip|txt|jpg|png)$/', $file['nom_fichier'])) return null;
        return $file;
    }
}
