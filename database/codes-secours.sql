-- =====================================================================
--  Codes de secours (à exécuter une fois dans la base mahara)
--  Chaque code est stocké haché ; il ne sert qu'une fois (colonne utilise).
-- =====================================================================
CREATE TABLE IF NOT EXISTS codes_secours (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT NOT NULL,
    code_hash       VARCHAR(255) NOT NULL,
    utilise         TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;
