USE mahara;
ALTER TABLE paiement
    ADD COLUMN IF NOT EXISTS date_confirmation_fournisseur DATETIME NULL;
CREATE INDEX IF NOT EXISTS idx_paiement_confirmation ON paiement (mode_test,date_confirmation_fournisseur);
