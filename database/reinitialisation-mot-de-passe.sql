-- =====================================================================
--  Réinitialisation du mot de passe (à exécuter une seule fois, dans la base mahara)
--  Le jeton n'est jamais stocké en clair : seule son empreinte SHA-256 est enregistrée.
-- =====================================================================
CREATE TABLE IF NOT EXISTS reinitialisation_mot_de_passe (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT NOT NULL,
    token_hash      CHAR(64) NOT NULL UNIQUE,
    expire_le       DATETIME NOT NULL,
    utilise         TINYINT(1) NOT NULL DEFAULT 0,
    cree_le         DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;
