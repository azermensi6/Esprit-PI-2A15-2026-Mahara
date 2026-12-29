-- Image d'une réalisation du portfolio, et accord de l'étudiant pour l'afficher sur la page d'accueil (sans son nom).
-- Le fichier est enregistré dans uploads/realisations ; la base garde seulement son nom (NULL = pas d'image).
ALTER TABLE realisation ADD COLUMN IF NOT EXISTS image VARCHAR(80) NULL;
ALTER TABLE realisation ADD COLUMN IF NOT EXISTS visible_accueil TINYINT(1) NOT NULL DEFAULT 0;
