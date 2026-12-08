-- Student service catalogue. Order creation reuses mission/candidature/commande/P4.
USE mahara;

CREATE TABLE IF NOT EXISTS service_etudiant (
    id_service INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_categorie INT NOT NULL,
    titre VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    delai_jours SMALLINT UNSIGNED NOT NULL,
    statut ENUM('brouillon','publie','suspendu') NOT NULL DEFAULT 'brouillon',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_service_catalogue (statut,id_categorie,date_creation),
    KEY idx_service_student (id_etudiant,statut),
    CONSTRAINT chk_service_prix CHECK (prix > 0),
    CONSTRAINT chk_service_delai CHECK (delai_jours BETWEEN 1 AND 365),
    CONSTRAINT fk_service_student FOREIGN KEY (id_etudiant) REFERENCES utilisateur(id_utilisateur) ON DELETE RESTRICT,
    CONSTRAINT fk_service_category FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS service_competence (
    id_service INT NOT NULL,
    id_competence INT NOT NULL,
    PRIMARY KEY (id_service,id_competence),
    KEY idx_service_skill_skill (id_competence,id_service),
    CONSTRAINT fk_service_skill_service FOREIGN KEY (id_service) REFERENCES service_etudiant(id_service) ON DELETE CASCADE,
    CONSTRAINT fk_service_skill_competence FOREIGN KEY (id_competence) REFERENCES competence(id_competence) ON DELETE RESTRICT
) ENGINE=InnoDB;

ALTER TABLE mission
    ADD COLUMN IF NOT EXISTS source_service_id INT NULL,
    ADD KEY IF NOT EXISTS idx_mission_service (source_service_id);

SET @has_service_fk = (SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mission' AND CONSTRAINT_NAME = 'fk_mission_service');
SET @ddl = IF(@has_service_fk = 0,
    'ALTER TABLE mission ADD CONSTRAINT fk_mission_service FOREIGN KEY (source_service_id) REFERENCES service_etudiant(id_service) ON DELETE SET NULL',
    'SELECT 1');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
