# Échéances et rétention de sécurité

Le script `scripts/monitor-deadlines.php` est réservé à la ligne de commande. Il envoie un rappel unique dans les 24 heures avant échéance et ouvre une réclamation unique après l’échéance si aucune livraison n’est enregistrée. Il ne traite que les paiements confirmés hors mode test. La réclamation met la commande en litige et notifie le client, l’étudiant et les administrateurs actifs.

## XAMPP / Planificateur de tâches Windows

Créer une tâche déclenchée toutes les 15 minutes :

- Programme : `C:\xampp\php\php.exe`
- Arguments : `C:\xampp\Esprit-PI-2A15-2026-Mahara\scripts\monitor-deadlines.php`
- Démarrer dans : `C:\xampp\Esprit-PI-2A15-2026-Mahara`

Pour une production Linux :

```cron
*/15 * * * * /usr/bin/php /chemin/mahara/scripts/monitor-deadlines.php
```

Le test local sans commandes réelles a renvoyé `{"reminders":0,"complaints":0}`. Un fournisseur de paiement doit être intégré pour créer des commandes payées et exécuter les alertes sur des opérations réelles.

## Nettoyage des preuves de sécurité

Planifier également une tâche quotidienne :

- Programme : `C:\xampp\php\php.exe`
- Arguments : `C:\xampp\Esprit-PI-2A15-2026-Mahara\scripts\cleanup-security-images.php`
- Démarrer dans : `C:\xampp\Esprit-PI-2A15-2026-Mahara`

Les photographies sont supprimées après 30 jours; les événements sont conservés jusqu’à 90 jours. Les défis OTP et jetons email expirés sont purgés. Les fichiers résident sous `uploads/security`, refusés par Apache et ne sont servis que par une route réservée aux administrateurs.