-- =====================================================================
-- MAHARA PASS : lien public personnel du passeport de compétences (QR code, carte NFC)
-- Une ligne par étudiant qui a activé son Pass. Changer le code rend l'ancien lien inutilisable (carte perdue).
-- Peut être relancé sans risque.
-- =====================================================================
CREATE TABLE IF NOT EXISTS pass_etudiant (
  id_etudiant   INT NOT NULL PRIMARY KEY,
  code          CHAR(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,   -- 128 bits au hasard, impossible à deviner
  actif         TINYINT(1) NOT NULL DEFAULT 1,
  date_code     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pass_code (code),
  CONSTRAINT fk_pass_etudiant FOREIGN KEY (id_etudiant) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
