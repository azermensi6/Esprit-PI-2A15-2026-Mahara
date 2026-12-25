-- =====================================================================
--  MAHARA : réclamations liées à un élément précis
--  À exécuter UNE fois dans phpMyAdmin (base mahara > onglet SQL)
--  si la base a été importée avant cette mise à jour.
-- ---------------------------------------------------------------------
--  type_probleme dit QUEL module est concerné ; id_element dit QUEL élément :
--    portfolio   -> realisation.id_realisation
--    mission     -> mission.id_mission
--    recrutement -> offre_emploi.id_offre
--    paiement    -> paiement.id_paiement
--    formation   -> formation.id_formation
--    compte / autre -> NULL (pas d'élément)
--  Pas de clé étrangère : l'élément peut venir de 5 tables différentes.
--  libelle_element garde le titre de l'élément au moment du dépôt
--  (la réclamation reste lisible même si l'élément est supprimé ensuite).
-- =====================================================================

USE mahara;

ALTER TABLE reclamation
    ADD COLUMN IF NOT EXISTS id_element      INT          NULL AFTER type_probleme,   -- sans erreur si déjà importé
    ADD COLUMN IF NOT EXISTS libelle_element VARCHAR(150) NULL AFTER id_element;

-- Données d'exemple : les réclamations de test pointent vers leur élément
UPDATE reclamation SET id_element = 2, libelle_element = 'Logo pour une pâtisserie · 90.00 TND'
WHERE sujet = 'Paiement non reçu'     AND type_probleme = 'paiement';
UPDATE reclamation SET id_element = 4, libelle_element = 'Traduire une plaquette'
WHERE sujet = 'Mission sans réponse'  AND type_probleme = 'mission';
UPDATE reclamation SET id_element = 3, libelle_element = 'JavaScript moderne'
WHERE sujet = 'Formation introuvable' AND type_probleme = 'formation';

-- Jointure : les réclamations du module « Missions » avec leur mission
SELECT r.sujet, r.statut, m.titre AS mission, m.statut AS statut_mission
FROM reclamation r
JOIN mission m ON r.type_probleme = 'mission' AND r.id_element = m.id_mission;
