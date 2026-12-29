-- =====================================================================
--  MAHARA : pièce jointe des réclamations (capture d'écran, facture, PDF…)
--  À exécuter UNE fois : back office > Mise à jour de la base, ou phpMyAdmin (base mahara > onglet SQL).
--  Relançable sans danger (IF NOT EXISTS).
-- ---------------------------------------------------------------------
--  Le fichier est rangé dans uploads/reclamations (dossier fermé par .htaccess) sous un nom aléatoire ;
--  il n'est envoyé que par index.php?page=reclamation-piece (auteur de la réclamation ou administrateur).
--  piece_jointe     : nom aléatoire enregistré par Mahara (32 caractères hexadécimaux + extension)
--  nom_piece_jointe : nom d'origine nettoyé, proposé à l'affichage et au téléchargement
-- =====================================================================

-- Rappel (reclamation-element.sql) : élément précis concerné, nécessaire au formulaire actuel
ALTER TABLE reclamation
    ADD COLUMN IF NOT EXISTS id_element      INT          NULL AFTER type_probleme,
    ADD COLUMN IF NOT EXISTS libelle_element VARCHAR(150) NULL AFTER id_element;

ALTER TABLE reclamation
    ADD COLUMN IF NOT EXISTS piece_jointe     VARCHAR(80)  NULL,
    ADD COLUMN IF NOT EXISTS nom_piece_jointe VARCHAR(150) NULL;
