# Workflow de remboursement

La migration `database/migrations/20261207_refunds.sql` ajoute les demandes uniques par transaction et leur historique de statut. Une sauvegarde locale a ete creee avant application : `database/backups/mahara-before-refunds-20261207-191208.sql`.

Les demandes ne sont autorisees que pour les paiements hors mode test qui sont dans un etat de paiement existant. Les transactions de demonstration et les anciennes lignes importees en mode test ne sont pas eligibles. Le dossier `uploads/refunds/` conserve les pieces avec un nom aleatoire; `.htaccess` interdit leur acces direct. Le telechargement passe par un controle de session et de propriete.

L'administrateur peut mettre une demande en examen, l'accepter ou la refuser et doit fournir une justification. Le statut `rembourse` n'est pas accessible par le formulaire admin. Il faudra implementer un webhook authentifie du fournisseur et enregistrer sa reference avant de confirmer un remboursement reel. Aucun fournisseur n'est configure actuellement.

Le CRUD admin P4 marque explicitement ses nouvelles lignes `mode_test=1`. Les modeles d'edition et de suppression refusent les lignes `mode_test=0`; un test transactionnel a verifie les deux refus puis annule la ligne d'essai.

Les transactions remboursables exigent maintenant aussi `date_confirmation_fournisseur` et `id_prestataire`; une ligne non test mais non confirmée ne peut pas ouvrir une demande. Un test local a vérifié le refus sur un paiement de test et laissé la table des demandes vide.
