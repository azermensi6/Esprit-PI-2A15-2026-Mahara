-- Candidate comparison data and configurable scoring.
USE mahara;

ALTER TABLE utilisateur
    ADD COLUMN IF NOT EXISTS niveau_etude VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS disponibilite ENUM('immediate','partielle','indisponible') NULL;

ALTER TABLE mission
    ADD COLUMN IF NOT EXISTS formation_requise VARCHAR(120) NULL;

CREATE TABLE IF NOT EXISTS evaluation (
    id_evaluation INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    id_client INT NOT NULL,
    id_etudiant INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire VARCHAR(1000) NULL,
    date_evaluation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_evaluation_commande (id_commande),
    KEY idx_evaluation_etudiant (id_etudiant, date_evaluation),
    CONSTRAINT chk_evaluation_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT fk_evaluation_commande FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande) ON DELETE CASCADE,
    CONSTRAINT fk_evaluation_client FOREIGN KEY (id_client)
        REFERENCES utilisateur(id_utilisateur) ON DELETE RESTRICT,
    CONSTRAINT fk_evaluation_etudiant FOREIGN KEY (id_etudiant)
        REFERENCES utilisateur(id_utilisateur) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS regle_score_candidat (
    code_critere VARCHAR(40) NOT NULL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    poids DECIMAL(5,2) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_score_poids CHECK (poids >= 0 AND poids <= 100)
) ENGINE=InnoDB;

INSERT IGNORE INTO regle_score_candidat (code_critere,libelle,poids) VALUES
    ('competences','Compétences liées à la catégorie',15.00),
    ('experience_portfolio','Expérience visible dans le portfolio',10.00),
    ('portfolio','Nombre et richesse des réalisations',10.00),
    ('prix','Prix proposé par rapport au budget',15.00),
    ('formation','Formation requise par la mission',10.00),
    ('disponibilite','Disponibilité déclarée',10.00),
    ('evaluations','Notes de commandes évaluées',15.00),
    ('compatibilite','Correspondance avec le texte de mission',15.00);
