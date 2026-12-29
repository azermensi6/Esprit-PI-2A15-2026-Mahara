#!/bin/sh
# Le disque du conteneur est temporaire : dossiers de travail recréés dans /tmp à chaque démarrage.
set -e
for d in cartes livrables logos photos realisations reclamations; do mkdir -p "/tmp/mahara/uploads/$d"; done
mkdir -p "$APACHE_RUN_DIR" "$APACHE_LOCK_DIR" "$APACHE_LOG_DIR"
chown -R www-data:www-data /tmp/mahara
exec apache2-foreground
