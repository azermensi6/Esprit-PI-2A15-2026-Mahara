# Livraisons et validation client

Apres une intention de paiement test, un etudiant peut soumettre un livrable PDF, ZIP, TXT, JPG ou PNG (20 Mo maximum) et une description. Le client peut telecharger le dernier livrable et confirmer sa reception. Les revisions sont conservees dans `livrable`.

Les fichiers sont places dans `uploads/deliverables/` sous un nom aleatoire. Le dossier interdit l'acces HTTP direct; la route de telechargement verifie que le compte est l'etudiant, le client de la commande ou un administrateur. Un administrateur recoit aussi une notification de livraison.

La confirmation client fait passer la commande a `livraison_validee`; elle ne libere pas les fonds et ne marque pas le paiement comme verse. Le statut de commande garde une distinction visible pour les intentions de paiement de test. La migration est `database/migrations/20261207_deliverables.sql`.

La base locale a ete sauvegardee avant la migration dans `database/backups/mahara-before-deliverables-20261207-192146.sql`; la sauvegarde est ignoree par Git.
