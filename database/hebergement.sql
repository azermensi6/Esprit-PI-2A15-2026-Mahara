-- =====================================================================
-- HÉBERGEMENT SANS DISQUE (Vercel) : sessions et fichiers envoyés rangés dans la base.
-- Inutile avec XAMPP. Utilisé seulement si MAHARA_SESSIONS=base et MAHARA_STOCKAGE=base. Peut être relancé sans risque.
-- =====================================================================
CREATE TABLE IF NOT EXISTS session_php (
  id_session  CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,   -- identifiant haché (SHA-256)
  donnees     MEDIUMBLOB NOT NULL,
  expire      INT NOT NULL,
  KEY idx_session_expire (expire)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fichier_stocke (
  chemin        VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,   -- dossier/nom, ex. logos/ab12….png
  contenu       MEDIUMBLOB NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
