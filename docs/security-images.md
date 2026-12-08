# Images de sécurité consenties

Les images sont acceptées uniquement après une action explicite côté navigateur et pour un événement `otp_lock` réel, associé au compte client et à sa candidature. Le serveur exige aussi le jeton CSRF, au moins deux échecs OTP enregistrés et une ligne OTP avec blocage. L’envoi est unique par événement.

Les captures du navigateur sont transmises en JPEG. Le serveur vérifie le MIME réel, l’en-tête décodé, les dimensions (maximum 4096 × 4096 et 12 mégapixels), la taille (5 Mio maximum), la structure JPEG baseline et l’absence de segments de métadonnées. Il génère un nom aléatoire. Le navigateur ne démarre jamais la caméra sans consentement et clic.

## Stockage et accès

Par défaut, les fichiers sont écrits dans `mahara-private/security` à côté du dossier du projet, donc hors de son répertoire public habituel. Le serveur refuse un dossier situé dans `DOCUMENT_ROOT`. Le compte Windows exécutant Apache doit pouvoir créer et modifier ce dossier. Si nécessaire, définissez `MAHARA_SECURITY_IMAGE_DIR` dans l’environnement d’Apache vers un dossier privé hors du site. Ne configurez jamais ce chemin sous `htdocs`.

Sur Windows, `chmod` ne remplace pas les ACL NTFS. Vérifiez dans **Services** le compte utilisé par Apache, puis accordez à ce compte les droits de modification sur le dossier privé et retirez l’accès aux autres comptes non autorisés. N’accordez pas de droits sur le dossier public.

Les fichiers ne sont servis qu’après contrôle du rôle administrateur. Les notifications et courriels éventuels contiennent un identifiant et un lien vers le détail, jamais la photo ni son chemin. La lecture et les notifications utilisent le compteur et la barre existants du Back Office.

## Conservation

La durée est de 30 jours à compter de l’événement OTP. Le script `scripts/cleanup-security-images.php` supprime les fichiers expirés et retire leur chemin de la base sans effacer la trace du consentement. Il purge ensuite les anciens événements suivant la politique d’audit existante (90 jours environ).

Pour planifier le nettoyage quotidien sous Windows : dans **Planificateur de tâches**, créer une tâche quotidienne exécutée avec le compte autorisé à accéder à la base et au dossier privé. Programme : `C:\xampp\php\php.exe`. Argument : `C:\xampp\Esprit-PI-2A15-2026-Mahara\scripts\cleanup-security-images.php`. Démarrer dans : `C:\xampp\Esprit-PI-2A15-2026-Mahara`. Vérifier l’historique de la tâche après sa première exécution. Pour une autre installation, adapter les chemins.

La consultation, le marquage comme traité et la suppression manuelle nécessitent une session administrateur et un jeton CSRF pour les modifications. La suppression conserve l’événement OTP et l’horodatage du consentement.
