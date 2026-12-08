# Lancer Mahara avec XAMPP

Le dossier du workspace est `C:\xampp\Esprit-PI-2A15-2026-Mahara`, tandis que la configuration Apache XAMPP actuelle sert `C:\xampp\htdocs`. Pour garder le projet dans son dossier actuel et l’ouvrir sous `http://localhost/mahara`, ajoutez cet alias à `C:\xampp\apache\conf\httpd.conf` (ou à un fichier inclus par cette configuration) :

```apache
Alias /mahara "C:/xampp/Esprit-PI-2A15-2026-Mahara"
<Directory "C:/xampp/Esprit-PI-2A15-2026-Mahara">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

Enregistrez la configuration, puis redémarrez Apache depuis le panneau XAMPP. Cette opération modifie la configuration de votre installation locale; gardez une copie du fichier avant édition.

## Base de données

1. Démarrez MySQL dans XAMPP.
2. Ouvrez `http://localhost/phpmyadmin` et confirmez que la base `mahara` est présente.
3. Pour une mise à niveau existante, sauvegardez d’abord la base, puis appliquez les migrations dans l’ordre de `docs/upgrade-local.md`. Ne réimportez pas `database/mahara.sql` sur une base contenant déjà des données.
4. Les migrations de ce workspace ont déjà été appliquées à la base locale partagée. N’appliquez les scripts listés que sur une autre installation ou si vous vérifiez leur état avant de les rejouer.

La connexion de développement configurée dans `config/database.php` utilise `localhost`, la base `mahara`, l’utilisateur `root` et aucun mot de passe. Adaptez les paramètres à votre installation si nécessaire.

## Ouvrir l’application

Installez Composer pour PHP sous Windows, puis lancez `composer install` à la racine afin d’activer le téléchargement PDF Dompdf. L’application reste exécutable sans `vendor/`, mais la route PDF répondra alors avec une erreur de dépendance.

- Accueil : `http://localhost/mahara/index.php?page=accueil`
- Services étudiants : `http://localhost/mahara/index.php?page=services`
- Connexion : `http://localhost/mahara/index.php?page=connexion`
- Inscription : `http://localhost/mahara/index.php?page=inscription`
- PhpMyAdmin : `http://localhost/phpmyadmin`

Le flux local ne facture pas de carte bancaire. Une commande exige un email vérifié et un OTP envoyé par SMTP. Pour configurer un SMTP sandbox et son URL de retour, suivez `docs/email-otp.md`; ne mettez pas de secrets dans Git. Les paiements test ne représentent ni un encaissement ni un séquestre réel.

Planifiez ensuite les scripts de délai et de nettoyage des preuves comme indiqué dans `docs/scheduled-deadlines.md`.
