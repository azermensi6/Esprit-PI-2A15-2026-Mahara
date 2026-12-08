# Courriels de notification

Le centre de notifications reste la source d’historique dans l’application. Quand SMTP est configuré, `Notification::creer` ajoute le courriel correspondant dans `notification_email_queue` dans la même transaction que la notification. Les comptes doivent avoir vérifié leur adresse. Le worker n’envoie jamais les mots de passe ni les codes OTP.

Configurez les variables SMTP décrites dans `email-otp.md`, puis planifiez le worker depuis le Planificateur de tâches Windows :

- Programme : `C:\xampp\php\php.exe`
- Arguments : `C:\xampp\Esprit-PI-2A15-2026-Mahara\scripts\send-notification-emails.php`
- Démarrer dans : `C:\xampp\Esprit-PI-2A15-2026-Mahara`
- Fréquence : toutes les 5 minutes

Pour Linux, utilisez `*/5 * * * * /usr/bin/php /chemin/mahara/scripts/send-notification-emails.php`. Le worker traite au plus 25 courriels par exécution, réessaie jusqu’à cinq fois avec attente croissante et écrit seulement un résumé JSON sur stdout. Une file arrêtée à mi-envoi est reprise après dix minutes. Les lignes envoyées expirent après 180 jours et les échecs après 90 jours.

Sans SMTP configuré, le worker affiche `smtp_configure:false`, quitte avec le code 2 et n’envoie rien. Les notifications créées avant la configuration SMTP ne sont pas rejouées rétroactivement. L’envoi SMTP est au mieux une fois : si le processus s’arrête après l’acceptation du message par le serveur mais avant l’enregistrement de son succès, la reprise après dix minutes peut produire un doublon.
