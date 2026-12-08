-- Distinct marketplace client account profiles; recruiter companies remain unchanged.
USE mahara;
ALTER TABLE utilisateur
    ADD COLUMN IF NOT EXISTS type_client ENUM('particulier','entreprise') NULL,
    ADD COLUMN IF NOT EXISTS nom_entreprise VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS identifiant_fiscal VARCHAR(80) NULL;
