-- Additive workflow metadata for received, consented security images.
USE mahara;

ALTER TABLE evenement_securite
    ADD COLUMN IF NOT EXISTS date_image_recue DATETIME NULL,
    ADD COLUMN IF NOT EXISTS statut_traitement ENUM('nouveau','traite') NOT NULL DEFAULT 'nouveau',
    ADD COLUMN IF NOT EXISTS id_admin_traitement INT NULL,
    ADD COLUMN IF NOT EXISTS date_traitement DATETIME NULL,
    ADD KEY IF NOT EXISTS idx_securite_traitement (statut_traitement, date_image_recue);

SET @admin_fk_exists = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'evenement_securite'
      AND CONSTRAINT_NAME = 'fk_securite_admin_traitement'
);
SET @admin_fk_sql = IF(
    @admin_fk_exists = 0,
    'ALTER TABLE evenement_securite ADD CONSTRAINT fk_securite_admin_traitement FOREIGN KEY (id_admin_traitement) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE admin_fk_stmt FROM @admin_fk_sql;
EXECUTE admin_fk_stmt;
DEALLOCATE PREPARE admin_fk_stmt;
