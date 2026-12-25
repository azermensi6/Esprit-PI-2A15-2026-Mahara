-- =====================================================================
--  Module P1 · Portfolio — métier avancé « Vérification de la carte étudiante (OCR) »
--  À exécuter UNE FOIS dans phpMyAdmin (base mahara, onglet SQL) si ta base existe déjà.
--  L'image de la carte est enregistrée dans uploads/cartes (dossier interdit au public) ;
--  la base garde seulement le nom du fichier, le texte lu par l'OCR et le résultat de l'analyse.
-- =====================================================================
CREATE TABLE IF NOT EXISTS verification_etudiant (
    id_verification  INT AUTO_INCREMENT PRIMARY KEY,
    fichier          VARCHAR(255) NOT NULL,                 -- nom aléatoire du fichier dans uploads/cartes
    texte_ocr        TEXT,                                  -- texte reconnu par Tesseract.js dans le navigateur
    score            TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- 0 à 100 : concordance carte / compte
    details          VARCHAR(255),                          -- éléments reconnus (prénom, nom, établissement…)
    statut           ENUM('en_attente','verifiee','refusee') NOT NULL DEFAULT 'en_attente',
    validation_auto  TINYINT(1) NOT NULL DEFAULT 0,         -- 1 = validée automatiquement par l'analyse OCR
    motif_refus      VARCHAR(255),
    date_envoi       DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_traitement  DATETIME,
    id_etudiant      INT NOT NULL UNIQUE,                   -- une seule vérification par étudiant
    id_admin         INT NULL,                              -- admin qui a validé ou refusé (NULL = automatique / non traitée)
    FOREIGN KEY (id_etudiant) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_admin)    REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;
