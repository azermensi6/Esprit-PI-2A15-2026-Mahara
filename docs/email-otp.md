# Courriel, vérification et OTP

Le dépôt n’inclut pas de credentials SMTP. Créez un fichier `.env` local à la racine (ignoré par Git) ou définissez les variables d’environnement du processus Apache. Exemple avec des valeurs fournies par votre fournisseur de messagerie :

```dotenv
MAHARA_BASE_URL=http://localhost/mahara
MAHARA_SMTP_HOST=smtp.example.invalid
MAHARA_SMTP_PORT=587
MAHARA_SMTP_SECURITY=starttls
MAHARA_SMTP_USERNAME=valeur-fournie-par-votre-fournisseur
MAHARA_SMTP_PASSWORD=secret-fourni-par-votre-fournisseur
MAHARA_SMTP_FROM=no-reply@example.invalid
MAHARA_OTP_TTL_MINUTES=5
MAHARA_OTP_BLOCK_MINUTES=15
MAHARA_OTP_MAX_SENDS=3
MAHARA_OTP_RATE_WINDOW_MINUTES=15
```

Remplacez chaque valeur d’exemple. N’utilisez jamais ces noms de domaine fictifs comme configuration réelle. Le serveur requiert STARTTLS par défaut; `ssl` active TLS implicite. L’authentification SMTP en clair est refusée. Les limites sont bornées côté application. Adresse de compte vérifiée obligatoire avant l’envoi OTP. Sans SMTP accessible, l’interface signale l’échec et ne crée pas l’intention de paiement.

Après l’envoi, le défi actif est relu en base à partir de l’identifiant de compte connecté et de la candidature. Le pointeur de session est réhydraté depuis ce défi si la session a été interrompue; un défi absent, utilisé ou expiré n’est jamais accepté. Les comparaisons d’expiration et de blocage utilisent l’horloge MariaDB pour éviter un décalage de fuseau avec PHP.

Pour une boîte locale de test, utilisez un SMTP sandbox (par exemple Mailpit/MailHog) et son hostname/port local, sans envoyer de messages vers de vrais destinataires. Dans XAMPP, redémarrez Apache après toute modification de variables système. La capture caméra exige un contexte sécurisé HTTPS ou `localhost`; le navigateur demande lui-même la permission après le consentement explicite.
