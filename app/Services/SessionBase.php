<?php

namespace App\Services;

use PDO;
use PDOException;

/**
 * Sessions PHP rangées dans la base (table session_php) au lieu de fichiers.
 * Nécessaire en ligne : Vercel démarre et arrête plusieurs copies du site, qui ne partagent pas leur disque.
 * L'identifiant est haché : lire la table ne permet pas de voler une session.
 */
final class SessionBase implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    private string $verrou = '';

    public function __construct(private PDO $db)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->verrou !== '') {
            $this->requete('SELECT RELEASE_LOCK(:v)', ['v' => $this->verrou]);
            $this->verrou = '';
        }
        return true;
    }

    public function read(string $id): string
    {
        // Comme les fichiers de session de PHP : deux requêtes de la même personne passent l'une après l'autre
        $verrou = 'mahara_' . substr(hash('sha256', $id), 0, 40);
        if ($verrou !== $this->verrou) {
            $this->close();
            $this->requete('SELECT GET_LOCK(:v, 10)', ['v' => $verrou]);
            $this->verrou = $verrou;
        }
        return (string) ($this->ligne($id) ?? '');
    }

    public function write(string $id, string $data): bool
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();                             // page arrêtée au milieu d'une transaction : ne pas y mêler la session
        }
        return $this->requete(
            'REPLACE INTO session_php (id_session, donnees, expire) VALUES (:id, :d, :e)',
            ['id' => hash('sha256', $id), 'd' => $data, 'e' => time() + (int) ini_get('session.gc_maxlifetime')]
        ) !== null;
    }

    public function destroy(string $id): bool
    {
        return $this->requete('DELETE FROM session_php WHERE id_session = :id', ['id' => hash('sha256', $id)]) !== null;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->requete('DELETE FROM session_php WHERE expire < :t', ['t' => time()])?->rowCount() ?? false;
    }

    /** Mode strict : un identifiant inventé par un attaquant est refusé */
    public function validateId(string $id): bool
    {
        return $this->ligne($id) !== null;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    private function ligne(string $id): ?string
    {
        $v = $this->requete('SELECT donnees FROM session_php WHERE id_session = :id AND expire >= :t', ['id' => hash('sha256', $id), 't' => time()])?->fetchColumn();
        return is_string($v) ? $v : null;
    }

    private function requete(string $sql, array $valeurs): ?\PDOStatement
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($valeurs);
            return $stmt;
        } catch (PDOException $e) {
            error_log('Mahara, session : ' . $e->getMessage());
            return null;
        }
    }
}
