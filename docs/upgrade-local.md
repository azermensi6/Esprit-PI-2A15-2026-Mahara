# Mise à niveau locale XAMPP

Les migrations suivantes ont été appliquées sur la base locale `mahara`, sans réimporter `database/mahara.sql` ni remplacer les données existantes :

1. `database/migrations/20261207_marketplace_p4_foundation.sql`
2. `database/migrations/20261207_notification_center.sql`
3. `database/migrations/20261207_orders_deadlines.sql`
4. `database/migrations/20261207_refunds.sql`
5. `database/migrations/20261207_deliverables.sql`
6. `database/migrations/20261207_candidate_comparison.sql`
7. `database/migrations/20261207_payment_otp_security.sql`
8. `database/migrations/20261207_email_verification.sql`
9. `database/migrations/20261207_payment_idempotency.sql`
10. `database/migrations/20261207_client_profiles.sql`
11. `database/migrations/20261207_student_services.sql`
12. `database/migrations/20261207_service_order_idempotency.sql`
13. `database/migrations/20261207_password_reset.sql`
14. `database/migrations/20261207_order_messages.sql`
15. `database/migrations/20261207_login_rate_limit.sql`
16. `database/migrations/20261207_otp_payment_quote.sql`
17. `database/migrations/20261207_payment_confirmation_invoice.sql`
18. `database/migrations/20261207_invoice_snapshots.sql`
19. `database/migrations/20261207_notification_email_queue.sql`
20. `database/migrations/20261208_test_escrow_ledger.sql`
21. `database/migrations/20261208_security_image_workflow.sql`

Les sauvegardes prises avant les modifications de schéma sont dans `database/backups/` sur cette machine et ignorées par Git. Avant de migrer une autre base, démarrez MySQL et sauvegardez-la :

```powershell
C:\xampp\mysql\bin\mysqldump.exe --no-defaults -h localhost -u root --single-transaction mahara > database\backups\mahara-avant-upgrade.sql
```

Appliquez chaque migration dans l’ordre, depuis l’onglet SQL de phpMyAdmin sur `mahara` ou avec :

```powershell
Get-Content database\migrations\20261207_marketplace_p4_foundation.sql -Raw | C:\xampp\mysql\bin\mysql.exe --no-defaults -h localhost -u root
```

Répétez pour les autres fichiers. Ne réimportez pas `database/mahara.sql` sur une base avec des données à conserver. Les migrations ont été appliquées à la base locale partagée; une autre installation doit être sauvegardée avant migration.

La surveillance des échéances et le nettoyage de rétention sont expliqués dans `docs/scheduled-deadlines.md`. L’email/OTP est décrit dans `docs/email-otp.md`. Le fichier `.env` local contient des paramètres SMTP, mais aucun courriel n’a été envoyé dans cette vérification; la livraison doit être validée séparément. Aucun fournisseur de paiement réel n’est configuré : les paiements restent des intentions de test et aucun séquestre réel n’est fourni. Pour ouvrir le projet depuis son emplacement actuel avec Apache, suivez `docs/launch-local.md`.

La récupération du mot de passe utilise le SMTP Mahara : configurez les variables SMTP et `MAHARA_BASE_URL` dans `.env` comme décrit dans `docs/email-otp.md`. Les jetons de récupération sont hachés en base, expirent après 30 minutes, sont à usage unique et les demandes sont limitées à trois par compte et par heure.

Les clients et étudiants associés à une même commande peuvent échanger des messages via la page Messages de commande. L’accès est contrôlé par participant et les nouveaux messages alimentent le centre de notifications.

La connexion limite les échecs à 8 par compte et 40 par adresse source sur 15 minutes. Les identifiants sont enregistrés sous forme d’empreintes; les événements sont supprimés après 24 heures. Les proxies inverses doivent transmettre l’adresse du client de manière fiable à PHP (`REMOTE_ADDR`) avant d’activer ce contrôle en production.

Le prix, le taux et la commission affichés au démarrage de l’OTP sont sauvegardés avec le challenge. La confirmation réutilise ces montants exacts même si le taux global ou celui de la catégorie change ensuite.

Le générateur PDF utilise Dompdf 3.1.6, consigné dans `composer.lock`. Les dépendances sont installées dans `vendor/` sur cette machine; ce dossier reste ignoré par Git. Pour reproduire l’installation, installez Composer puis lancez `composer install` à la racine (si l’extension ZIP XAMPP est désactivée, activez-la pour cette commande ou installez un outil d’extraction d’archives). Le point d’entrée charge automatiquement `vendor/autoload.php`. Les routes de facture payée exigent `mode_test=0`, un identifiant fournisseur et une date de confirmation. Les snapshots d’une facture sont immuables et conservent les coordonnées et montants à la première consultation après confirmation. Sans intégration de paiement active, le Back Office et l’historique ne montreront aucune facture payée.

La file de courriels est détaillée dans `docs/email-notifications.md`. Elle ne reçoit que les notifications créées pendant qu’un SMTP est configuré et dont le destinataire a confirmé son adresse.
