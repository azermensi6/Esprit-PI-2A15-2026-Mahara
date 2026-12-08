# Mahara — état des modules Marketplace et P4

Les modifications gardent le MVC existant et ajoutent les migrations de façon additive. Pour la liste complète, la sauvegarde et l’ordre d’installation, voir `docs/upgrade-local.md`.

## Paiements et commissions

Le taux global initial est de 20 %, avec possibilité de régler des taux par catégorie dans le Back Office. Le taux et les montants sont figés sur chaque intention et calculés en centimes entiers. Le projet n’a pas de prestataire de paiement : les paiements restent des intentions de test, sans encaissement ni fonds réservés. Les factures PDF ne sont permises que si un fournisseur réel a confirmé la transaction; le PDF utilise Dompdf après `composer install`.

Le parcours escrow de test est suivi dans `escrow_test` et `historique_escrow_test` : intention test, livraison soumise, validation client puis libération simulée. Les vues client, étudiant et admin affichent explicitement « test » et « aucun fonds réel ». Cela n’effectue aucun encaissement, blocage bancaire ni virement. Les paiements confirmés réellement attendent un adaptateur et des webhooks vérifiés avant tout changement financier.

## Candidatures et comparateur

Les changements de statut sont historisés. Les clients peuvent comparer les candidats d’une mission et régler les poids de critères indicatifs. Les données absentes sont omises; le score ne prend aucune décision à la place du client. Le rapprochement textuel reste une heuristique. Une évaluation 1–5 est autorisée après validation de la livraison.

## Notifications, livraisons et remboursements

Les notifications sont privées par compte, avec actualisation périodique. Les livrables et pièces de remboursement sont stockés sous répertoires privés et servis après contrôle d’accès. Les commandes de test ne sont pas traitées comme de l’argent réellement réservé. Un remboursement réel attend le webhook d’un prestataire.

## Email vérifié, OTP et photo de sécurité facultative

Les migrations `20261207_payment_otp_security.sql` et `20261207_email_verification.sql` ajoutent les défis OTP hachés, l’expiration, la limitation d’envoi, le blocage temporaire après deux erreurs et les événements consultables au Back Office. Un OTP part uniquement vers un compte actif dont l’adresse est vérifiée. Sans SMTP configuré, aucune intention de paiement n’est créée par ce flux.

Après deux échecs, l’interface propose une photo facultative. La capture ne démarre qu’après consentement explicite et permission du navigateur; elle ne sert pas à vérifier l’identité. Les images restent privées, consultables par les admins et supprimées après 30 jours par `scripts/cleanup-security-images.php`. Configurer cette tâche quotidienne selon `docs/scheduled-deadlines.md`.

## Vérifications effectuées

PHP lint complet, audit des routes, vérification MariaDB des tables ajoutées, appel du comparateur sur les données locales et smoke test CLI de la page d’accueil. Les paramètres SMTP sont présents dans le `.env` local, mais aucun email n’a été envoyé durant ces contrôles. Les parcours caméra dans un navigateur, remboursement fournisseur, PDF, callbacks et transfert de fonds restent à vérifier/intégrer; aucune credential externe n’est versionnée dans le dépôt.

Le diagnostic P4 sans écriture persistante se relance depuis la racine avec `C:\xampp\php\php.exe scripts\verify-p4.php`. Il contrôle les relations orphelines, les contraintes d’unicité/idempotence, le calcul du prix, le comparateur et l’absence de suppression des paiements. Il exerce également les transitions escrow sur une intention test dans une transaction SQL systématiquement annulée.
La migration 20261207_payment_idempotency.sql impose une seule ligne de paiement par candidature et conserve une clé d’idempotence unique ainsi qu’un identifiant de prestataire unique lorsqu’il sera renseigné. Cette contrainte a été appliquée après vérification de l’absence de doublons existants et sauvegarde préalable.

La migration 20261207_client_profiles.sql ajoute le type de compte client particulier ou entreprise, le nom commercial et l’identifiant fiscal facultatif. Elle n’altère pas les profils existants et ne détourne pas la table entreprise réservée au recrutement.

## Catalogue de services étudiants

Les étudiants peuvent créer et gérer des offres avec catégorie, compétences, prix original et délai. Le catalogue filtre les offres par texte, catégorie, compétence et prix final calculé avec le taux actif. Les détails présentent la commission, le portfolio public et les évaluations existantes. Un client dont l’email est vérifié peut commander; l’application crée une commande reliée à une candidature acceptée et réutilise le flux existant de délai, paiement OTP, commission, livraison, remboursement et notifications. Les décisions de modération sont disponibles au Back Office. Les missions générées restent identifiées par leur service source.
## Catalogue vérifié localement

La migration `20261207_student_services.sql` crée le catalogue étudiant, les compétences par service et la liaison du service source sur les missions générées. Le catalogue public et la page de modération ont été rendus en CLI. La requête a été testée avec et sans filtres. Le modèle de commande a été exercé sur un service et une commande temporaires, puis les données et notifications de test ont été supprimées; les comptes, candidatures et paiements sont restés respectivement à 13, 6 et 3.
Les commandes de service utilisent un jeton d’idempotence stocké sous contrainte unique; un repost du même formulaire retourne la commande existante. Le test local a rejoué le même jeton deux fois et vérifié qu’une seule mission/commande était créée, puis a nettoyé les données temporaires.
