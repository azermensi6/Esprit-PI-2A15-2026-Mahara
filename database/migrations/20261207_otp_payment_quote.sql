USE mahara;
ALTER TABLE verification_otp_paiement
    ADD COLUMN IF NOT EXISTS mode_paiement VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS prix_etudiant DECIMAL(10,2) NULL,
    ADD COLUMN IF NOT EXISTS taux_commission DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS montant_commission DECIMAL(10,2) NULL,
    ADD COLUMN IF NOT EXISTS montant_final DECIMAL(10,2) NULL;
