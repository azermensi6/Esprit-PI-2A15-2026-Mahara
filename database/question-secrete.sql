-- =====================================================================
--  Question secrète pour réinitialiser le mot de passe sans e-mail
--  À exécuter une fois dans la base mahara. La réponse n'est jamais stockée en clair.
--  (Remplace l'ancienne table reinitialisation_mot_de_passe, à supprimer.)
-- =====================================================================
CREATE TABLE IF NOT EXISTS question_secrete (
    id_utilisateur  INT PRIMARY KEY,
    question        VARCHAR(100) NOT NULL,
    reponse_hash    VARCHAR(255) NOT NULL,
    tentatives      INT NOT NULL DEFAULT 0,
    bloque_jusqua   DATETIME NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

DROP TABLE IF EXISTS reinitialisation_mot_de_passe;
