-- Before applying, confirm there are no duplicate candidature payments and take a DB backup.
USE mahara;

ALTER TABLE paiement
    ADD COLUMN IF NOT EXISTS id_prestataire VARCHAR(190) NULL,
    ADD COLUMN IF NOT EXISTS cle_idempotence CHAR(64) NULL,
    ADD UNIQUE KEY IF NOT EXISTS uq_paiement_candidature (id_candidature),
    ADD UNIQUE KEY IF NOT EXISTS uq_paiement_provider_id (id_prestataire),
    ADD UNIQUE KEY IF NOT EXISTS uq_paiement_idempotency (cle_idempotence);
