-- Journal explicite du parcours escrow de test; aucun fonds n'est reserve/libere.
-- Sauvegarder mahara avant application. Migration additive, sans modification/suppression des paiements.
USE mahara;

CREATE TABLE IF NOT EXISTS escrow_test (
    id_escrow BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_paiement INT NOT NULL,
    statut ENUM('paiement_test','livraison_soumise','validation_client','liberation_simulee') NOT NULL DEFAULT 'paiement_test',
    montant_test DECIMAL(10,2) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_escrow_test_paiement (id_paiement),
    KEY idx_escrow_test_statut_date (statut,date_modification),
    CONSTRAINT chk_escrow_test_montant CHECK (montant_test > 0),
    CONSTRAINT fk_escrow_test_paiement FOREIGN KEY (id_paiement)
        REFERENCES paiement(id_paiement) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historique_escrow_test (
    id_historique BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_escrow BIGINT UNSIGNED NOT NULL,
    ancien_statut VARCHAR(32) NULL,
    nouveau_statut VARCHAR(32) NOT NULL,
    id_acteur INT NULL,
    raison VARCHAR(500) NOT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_escrow_date (id_escrow,date_action,id_historique),
    CONSTRAINT fk_historique_escrow FOREIGN KEY (id_escrow)
        REFERENCES escrow_test(id_escrow) ON DELETE RESTRICT,
    CONSTRAINT fk_historique_escrow_acteur FOREIGN KEY (id_acteur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Enregistre explicitement les intentions de test déjà présentes avant la migration.
INSERT IGNORE INTO escrow_test (id_paiement,statut,montant_test)
SELECT id_paiement,'paiement_test',montant FROM paiement WHERE mode_test=1 AND montant>0;

INSERT INTO historique_escrow_test (id_escrow,ancien_statut,nouveau_statut,id_acteur,raison,date_action)
SELECT e.id_escrow,NULL,e.statut,NULL,'Intention de paiement de test existante lors de l’activation du journal escrow.',e.date_creation
FROM escrow_test e
LEFT JOIN historique_escrow_test h ON h.id_escrow=e.id_escrow
WHERE h.id_historique IS NULL;
