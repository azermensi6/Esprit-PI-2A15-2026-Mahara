<?php

namespace App\Controllers;

use App\Models\Notification;

/**
 * Métier avancé · Messagerie intégrée client ↔ étudiant.
 * Correction de conception : une conversation est TOUJOURS liée à une candidature (le contexte de la mission),
 * et seuls ses deux participants (l'étudiant et le client de la mission) y ont accès : pas de spam, pas d'inconnus.
 *   index.php?page=messages                         liste des conversations
 *   index.php?page=conversation&id=12               fil de discussion (rafraîchi toutes les 4 s)
 *   index.php?page=messages-live&id=12&depuis=40    JSON : nouveaux messages
 *   index.php?page=message-envoyer                  POST : envoyer un message
 */
class MessagerieController extends Controller
{
    private const LONGUEUR_MAX = 2000;

    /** Conversation accessible par cet utilisateur (étudiant ou client), sinon null */
    private function conversation(int $idCandidature, int $idUtilisateur): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.id_candidature, c.id_etudiant, c.statut, m.id_client, m.titre,
                    CONCAT(e.prenom, ' ', e.nom) AS etudiant, CONCAT(cl.prenom, ' ', cl.nom) AS client
             FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             JOIN utilisateur e ON e.id_utilisateur = c.id_etudiant
             JOIN utilisateur cl ON cl.id_utilisateur = m.id_client
             WHERE c.id_candidature = :id AND (c.id_etudiant = :u1 OR m.id_client = :u2)"
        );
        $stmt->execute(['id' => $idCandidature, 'u1' => $idUtilisateur, 'u2' => $idUtilisateur]);
        return $stmt->fetch() ?: null;
    }

    /** Messages après $depuis (id) ; marque comme lus ceux reçus par l'utilisateur */
    private function messages(int $idCandidature, int $idUtilisateur, int $depuis = 0): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_message, contenu, date_envoi, id_expediteur FROM message
             WHERE id_candidature = :c AND id_message > :d ORDER BY id_message LIMIT 200'
        );
        $stmt->execute(['c' => $idCandidature, 'd' => $depuis]);
        $liste = $stmt->fetchAll();
        if ($liste !== []) {
            $this->db->prepare('UPDATE message SET lu = 1 WHERE id_candidature = :c AND id_expediteur <> :u AND lu = 0')
                ->execute(['c' => $idCandidature, 'u' => $idUtilisateur]);
        }
        return array_map(fn(array $m): array => [
            'id'    => (int) $m['id_message'],
            'texte' => $m['contenu'],
            'date'  => dateFr($m['date_envoi'], true),
            'moi'   => (int) $m['id_expediteur'] === $idUtilisateur,
        ], $liste);
    }

    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function liste(): void
    {
        $this->requireFrontRole(['etudiant', 'client'], 'messages');
        $user = currentUser();
        $stmt = $this->db->prepare(
            "SELECT c.id_candidature, c.statut, m.titre,
                    IF(c.id_etudiant = :u1, CONCAT(cl.prenom, ' ', cl.nom), CONCAT(e.prenom, ' ', e.nom)) AS interlocuteur,
                    (SELECT contenu FROM message ms WHERE ms.id_candidature = c.id_candidature ORDER BY id_message DESC LIMIT 1) AS dernier,
                    (SELECT date_envoi FROM message ms WHERE ms.id_candidature = c.id_candidature ORDER BY id_message DESC LIMIT 1) AS date_dernier,
                    (SELECT COUNT(*) FROM message ms WHERE ms.id_candidature = c.id_candidature AND ms.lu = 0 AND ms.id_expediteur <> :u2) AS non_lus
             FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             JOIN utilisateur e ON e.id_utilisateur = c.id_etudiant
             JOIN utilisateur cl ON cl.id_utilisateur = m.id_client
             WHERE (c.id_etudiant = :u3 OR m.id_client = :u4) AND c.statut <> 'refusee'
             ORDER BY COALESCE(date_dernier, c.date_candidature) DESC"
        );
        $stmt->execute(['u1' => $user['id'], 'u2' => $user['id'], 'u3' => $user['id'], 'u4' => $user['id']]);
        $this->renderFront('messages', ['conversations' => $stmt->fetchAll(), 'user' => $user]);
    }

    public function fil(): void
    {
        $id = (int) input($_GET, 'id');
        $this->requireFrontRole(['etudiant', 'client'], 'conversation', ['id' => $id]);
        $user = currentUser();
        $conv = $this->conversation($id, $user['id']);
        if ($conv === null) {
            setFlash('danger', 'Conversation introuvable.');
            $this->redirect('messages');
        }
        $estEtudiant = (int) $conv['id_etudiant'] === $user['id'];
        $this->renderFront('conversation', [
            'conv'          => $conv,
            'interlocuteur' => $estEtudiant ? $conv['client'] : $conv['etudiant'],
            'messages'      => $this->messages($id, $user['id']),
            'user'          => $user,
        ]);
    }

    public function live(): void
    {
        $user = currentUser();
        $id = (int) input($_GET, 'id');
        if ($user === null || $this->conversation($id, $user['id']) === null) {
            $this->json(['ok' => false], 403);
        }
        $this->json(['ok' => true, 'messages' => $this->messages($id, $user['id'], max(0, (int) input($_GET, 'depuis')))]);
    }

    public function envoyer(): void
    {
        $user = currentUser();
        if ($user === null || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'erreur' => 'Connectez-vous.'], 401);
        }
        if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->json(['ok' => false, 'erreur' => 'Jeton de sécurité invalide : rechargez la page.'], 403);
        }
        $id = (int) input($_POST, 'id_candidature');
        $conv = $this->conversation($id, $user['id']);
        $texte = input($_POST, 'contenu');
        if ($conv === null) {
            $this->json(['ok' => false, 'erreur' => 'Conversation introuvable.'], 403);
        }
        if ($texte === '' || mb_strlen($texte) > self::LONGUEUR_MAX) {
            $this->json(['ok' => false, 'erreur' => 'Le message doit contenir entre 1 et ' . self::LONGUEUR_MAX . ' caractères.'], 400);
        }
        // Anti-abus simple : 10 messages par minute au plus
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM message WHERE id_expediteur = :u AND date_envoi > NOW() - INTERVAL 1 MINUTE');
        $stmt->execute(['u' => $user['id']]);
        if ((int) $stmt->fetchColumn() >= 10) {
            $this->json(['ok' => false, 'erreur' => 'Doucement ! Attendez quelques secondes avant d\'envoyer un nouveau message.'], 429);
        }

        $this->db->prepare('INSERT INTO message (contenu, id_candidature, id_expediteur) VALUES (:t, :c, :u)')
            ->execute(['t' => $texte, 'c' => $id, 'u' => $user['id']]);

        // Notification au destinataire (au plus une toutes les 10 minutes par conversation, pour ne pas inonder la cloche)
        $destinataire = (int) $conv['id_etudiant'] === $user['id'] ? (int) $conv['id_client'] : (int) $conv['id_etudiant'];
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notification WHERE id_utilisateur = :d AND type = 'message' AND lien = :l AND date_creation > NOW() - INTERVAL 10 MINUTE"
        );
        $lien = 'index.php?page=conversation&id=' . $id;
        $stmt->execute(['d' => $destinataire, 'l' => $lien]);
        if ((int) $stmt->fetchColumn() === 0) {
            Notification::envoyer($destinataire, 'message', '💬 ' . $user['prenom'] . ' : « ' . mb_strimwidth($texte, 0, 60, '…') . ' » (' . $conv['titre'] . ')', $lien);
        }
        $this->json(['ok' => true]);
    }
}
