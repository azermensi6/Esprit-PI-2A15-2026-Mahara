-- Photo de profil des membres (page « Mon profil »).
-- Le fichier image est enregistré dans uploads/photos ; la base garde seulement son nom (NULL = initiales).
ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS photo VARCHAR(80) NULL;
