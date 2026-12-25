# Mahara · Métiers avancés

Ce document décrit les métiers avancés ajoutés au projet, **les erreurs de conception corrigées** dans les idées de départ, et **comment les tester**.

## 0. Installation (une seule fois)

1. Connecte-toi au back office (`index.php?page=signin`, compte admin).
2. Ouvre **Commun > Mise à jour de la base** (`index.php?page=admin-migrations`) et clique sur **Exécuter**.
   Le script `database/metiers-avances.sql` ajoute les tables et les colonnes sans toucher aux données (il peut être relancé).
3. Clique ensuite sur **Exécuter** pour `database/p4-candidatures-paiements.sql` (compléments P4, voir plus bas). Ce script doit passer **après** le premier.
4. La page affiche « Colonnes : toutes présentes ✅ ».

Contraintes respectées partout : architecture MVC du projet, requêtes préparées, jeton CSRF sur chaque POST, échappement `e()`,
**aucune bibliothèque externe** (la Content-Security-Policy de `index.php` interdit les scripts extérieurs : tout est en PHP / JS natif).

Comptes de test créés pour la démonstration (à supprimer depuis le back office si besoin) :
`test.etudiant@mahara.tn / TestEtu@2026` et `test.client@mahara.tn / TestCli@2026`.

---

## 1. Paiement (P4)

| Métier | Idée de départ | Correction de conception | Où |
|---|---|---|---|
| **Face ID** | « payer avec Face ID » | Un site web n'a **pas accès** au visage et ne doit **jamais** stocker de biométrie (donnée sensible). On utilise **WebAuthn / clés d'accès** : l'appareil (Face ID, empreinte, Windows Hello) reconnaît la personne et signe un défi ; le serveur ne garde qu'une **clé publique** et vérifie la signature avec OpenSSL. | `Models/WebAuthn.php`, `Controllers/CleAccesController.php`, `assets/js/webauthn.js`, Paramètres, `payer.php` |
| **Réclamation auto** | « si le client passe la date » | Il faut une **date enregistrée** et une **règle précise**. Deux règles, une seule réclamation par candidature et par règle (index unique) : paiement absent **3 jours** après l'acceptation ; livraison non confirmée **7 jours** après. XAMPP n'a pas de cron : vérification lancée par les pages fréquentées, au plus toutes les 10 min. | `Models/TachesAuto.php`, colonnes `candidature.date_acceptation / date_livraison`, `reclamation.automatique / regle_auto` |
| **Marge du prix** | « marge » | On fixe **qui paie quoi**, on l'affiche **avant** le paiement et sur la facture, et on **enregistre le taux** dans le paiement : commission **10 %** prélevée sur la part de l'étudiant ; **frais d'urgence 15 %** payés par le client pour une mission urgente. Montants recalculés côté serveur. | `Models/Paiement.php` (`calculer()`), `payer.php`, `facture.php` |

Nouveau cycle complet d'une mission : candidature → acceptée (date) → payée (bloquée chez Mahara) → **« J'ai livré »** (étudiant) → **« Confirmer la livraison »** (client : paiement libéré) → **avis**.

### 1 bis. Compléments P4 · Candidature et Paiement (`database/p4-candidatures-paiements.sql`)

| Entité | Ajout | Règles | Où |
|---|---|---|---|
| Candidature | **Historique** des statuts | Chaque changement est enregistré : ancien → nouveau statut, auteur, date, raison (dépôt, acceptation, refus, livraison, participation citoyenne). Visible par l'étudiant, le client et l'admin. Les candidatures déjà présentes reçoivent leur historique au lancement du script. | `Models/Historique.php`, table `historique_candidature`, `includes/historique-candidature.php`, back office *Historique des candidatures* |
| Candidature | **Motif du refus** | Facultatif (500 caractères max), envoyé à l'étudiant dans la notification et gardé dans l'historique. | `candidatures-recues.php`, `Candidature::changerStatut()` |
| Candidature | **Preuve de livraison** | « J'ai livré » demande une description (10 à 1000 caractères) et accepte un fichier facultatif (PDF, JPG, PNG, WEBP ou ZIP, 5 Mo max). Type lu dans le **contenu** du fichier, nom aléatoire, dossier `uploads/livrables` fermé par `.htaccess`. Téléchargement uniquement par l'étudiant, le client de la mission ou un admin. | `Models/Livrable.php`, `Controllers/LivrableController.php` (`index.php?page=livrable`), table `livrable` |
| Paiement | **Référence unique** + montants figés | Référence `PAY-AAAAMMJJ-000012` (index unique), prix de l'étudiant et part nette (prix − commission) enregistrés au moment du paiement : la facture reste juste même si le prix change. | colonnes `paiement.reference_transaction / prix_etudiant / montant_net_etudiant`, `facture.php`, back office *Paiements* |
| Paiement | **Historique** des statuts | bloqué → libéré / remboursé : qui, quand, pourquoi (paiement du client, confirmation de livraison, modification au back office, remboursement). | table `historique_paiement`, formulaire *Modifier un paiement* |
| Paiement | **Remboursements** | Le client demande depuis *Mes paiements* (motif + explication de 20 à 2000 caractères), **une seule fois** par paiement et **seulement tant que l'argent est bloqué**. L'admin accepte ou refuse avec une réponse obligatoire (10 à 1000 caractères). Accepter : paiement « Remboursé » + mission annulée, dans une transaction. Client et étudiant sont notifiés. | `Models/Remboursement.php`, `mes-paiements.php`, back office *Remboursements* |
| Paiement | **Mes paiements** (client) | Tous ses paiements : référence, statut, facture, totaux bloqué / versé / remboursé, suivi du remboursement. | `Controllers/MesPaiementsController.php`, lien *Mes paiements* de la navbar |

Tant que le script n'est pas exécuté, le site continue de fonctionner comme avant : l'historique, la référence et les livrables ne sont simplement pas enregistrés, et les pages admin indiquent qu'il faut mettre la base à jour.

## 2. Missions (P2)

| Métier | Correction de conception | Où |
|---|---|---|
| **Carte si tu postules avec adresse** | Montrer l'adresse exacte de l'étudiant au client pose un problème de **vie privée**, et Google Maps est bloqué par la CSP (et payant). On travaille à l'échelle de la **ville** : carte SVG de la Tunisie + distance (formule de haversine), calculée en direct. | `Models/Tunisie.php`, `postuler.php`, `assets/js/metiers.js` |
| **Matching intelligent** | Les compétences du portfolio et les catégories de mission étaient **deux tables sans lien** : table de correspondance `categorie_competence`. Score sur 100 **expliqué** (compétence 40, proximité 20, expérience 15, fiabilité 15, urgence 10). | `Models/Matching.php`, `missions.php` (« Recommandées pour toi », tri « adaptées à mon profil »), `candidatures-recues.php` |
| **Missions urgentes** | Une « urgence » doit être définie : délai **≤ 3 jours**, en tête de liste **tant que le délai court**, étudiants notifiés, frais d'urgence au paiement. | `MissionController` (`URGENTE_ACTIVE`, `DELAI_URGENT_MAX`) |
| **Missions citoyennes** | Il n'existait **aucun rôle** municipalité / association : un client demande le statut **organisme**, validé par l'admin. Mission **bénévole** (budget 0, jamais payée), points 20/50/100, **badge « Citoyen engagé »** intégré aux récompenses. | Paramètres, back office **Organismes**, `Recompense.php`, `PortfolioController::statsRecompenses()` |

**Bug corrigé** : la page *Postuler* affichait une mission inventée (« Traduire une plaquette », 80 TND) au lieu de la vraie mission.

## 3. Formations (P5)

| Métier | Correction de conception | Où |
|---|---|---|
| **Forum de chat** | Il n'existait **aucune table d'inscription** : impossible de réserver le forum aux participants. Table `inscription_formation` + forum par formation (sujets + réponses), rafraîchi toutes les 10 s, réservé aux inscrits et à l'équipe. | `Models/InscriptionFormation.php`, `FormationAvanceeController.php`, `formation-detail.php`, `includes/forum.php` |
| **Certificat PDF** | Un certificat doit être **mérité** (règle : durée / 3 h par jour après le début) et **vérifiable** (code unique imprimé, page publique de vérification anti-fraude). PDF par l'impression du navigateur (aucune bibliothèque). | `certificat.php`, `verifier-certificat.php` |

## 4. Offres d'emploi (P3) · note de confiance

Un avis n'a de valeur que s'il est **vérifiable** : seul le **client** de la mission note, **après le paiement libéré**, **un seul avis** par mission.
La note de confiance (sur 100) combine : avis (40), missions réussies (25), carte vérifiée (15), absence de litige (20).
Les offres d'emploi n'ayant pas de candidatures dans la base, le recruteur repère les talents dans l'annuaire **Talents**.
→ `Models/Confiance.php`, `TalentController.php`, `talents.php`, `profil-etudiant.php`.

## 5. Messagerie intégrée client ↔ étudiant

Une conversation est **toujours liée à une candidature** (contexte de mission) et réservée à ses deux participants : pas de spam.
Rafraîchissement toutes les 4 s, anti-abus (10 messages / minute), notification au plus une fois toutes les 10 min par conversation.
→ `MessagerieController.php`, `messages.php`, `conversation.php`, `assets/js/chat.js`.

## 6. Utilisateur

| Métier | Correction de conception | Où |
|---|---|---|
| **Double authentification** | SMS et email impossibles sur un serveur XAMPP local → **TOTP** (Google / Microsoft Authenticator, norme RFC 6238), fonctionne hors ligne. Activation par code, désactivation par code, 5 essais / 5 minutes à la connexion. | `Models/Totp.php`, `double-authentification.php`, Paramètres |
| **Détecteur d'humain** | reCAPTCHA est bloqué par la CSP et demande Internet + des clés → **captcha maison** (image PNG avec GD, sinon SVG) + **champ piège** + **temps minimum** + **limite de tentatives** (captcha après 3 échecs, blocage 15 min après 8). | `Models/Securite.php`, `includes/captcha.php` |
| **Bilingue FR / EN** | On traduit **l'interface** (fichiers `app/lang/fr.php` / `en.php`, fonction `t()`), pas les contenus saisis par les membres. Bouton EN/FR dans la navbar. | `helpers.php`, `navbar.php`, `footer.php`, `parametres.php` |
| **Dashboard admin en direct** | « En direct » = interrogation toutes les 10 s (pas de WebSocket sur XAMPP). Indicateurs, courbes 14 jours, missions par catégorie, **carte des gouvernorats** (réutilise `carte-tunisie.php`), fil d'activité. | `AdminLiveController.php`, `admin-live.php`, `admin-live.js` |
| **Notifications temps réel** | Cloche dans la navbar de **toutes** les pages (et lien dans le back office), rafraîchie toutes les 15 s, compteur dans l'onglet. | `Models/Notification.php`, `NotificationController.php`, `includes/cloche.php`, `notifications.js` |
| **Accessibilité + Paramètres** | L'accessibilité n'est pas qu'un panneau : lien d'évitement, focus clavier visible, libellés ARIA. Panneau : taille du texte, contraste élevé, animations réduites, police dyslexie, liens soulignés, thème clair / sombre / système, langue, **devise** (EUR / USD : **affichage indicatif**, les paiements restent en TND), ville, mot de passe (ancien mot de passe exigé), 2FA, Face ID, statut organisme. | `parametres.php`, `preferences.js`, `metiers.css` |

## 7. Démonstration rapide (scénario pour la soutenance)

1. **Client** : publier une mission urgente (délai 2 jours) → l'étudiant reçoit une notification 🔥.
2. **Étudiant** : *Missions* → score de matching + « Recommandées pour toi » ; *Postuler* → carte et distance.
3. **Messagerie** : échanger un message (cloche chez l'autre).
4. **Client** : *Candidatures reçues* → note de confiance + adéquation + distance → Accepter → Payer (frais d'urgence affichés).
5. **Étudiant** : « J'ai livré » (description + fichier PDF) → **Client** : voit la preuve de livraison, « Confirmer la livraison » → avis 5★ → la note de confiance monte.
   Variante remboursement : **Client** > *Mes paiements* > « Demander un remboursement » → **Admin** > *Remboursements* > Accepter → paiement « Remboursé », historique mis à jour.
6. **Admin** : *En direct* (tout bouge en temps réel) ; *Mise à jour de la base* > « Vérifier les délais maintenant » (réclamations automatiques).
7. **Paramètres** : thème sombre, EN, devise €, double authentification, Face ID (Windows Hello).
8. **Formations** : s'inscrire → forum → certificat → vérification publique du code.

---

## Face ID par caméra (sans Windows Hello)

- **Où** : Paramètres → « Face ID par caméra » (activation), page Connexion (« Se connecter avec mon visage »), page Payer (confirmation).
- **Comment** : `assets/js/visage.js` charge **face-api** (réseau de neurones exécuté dans le navigateur, depuis jsDelivr, fichier vérifié par empreinte SRI). La vidéo ne quitte jamais l'ordinateur : Mahara reçoit seulement un **descripteur de 128 nombres** (table `visage`, jamais de photo).
- **Serveur** : `VisageController` (`visage-enregistrer`, `visage-defi`, `visage-verifier`) et `Models/Visage.php` (distance euclidienne, seuil 0,48).
- **Corrections de conception** :
  - vérification **1 pour 1** (l'email désigne le compte) et non recherche du visage parmi tous les membres ;
  - **test anti-photo** : de face → tête tournée → de face ; deux captures comparées au visage enregistré ;
  - activation protégée par le **mot de passe actuel** + **consentement** explicite ; suppression à tout moment ;
  - les échecs comptent dans l'**anti force brute** (au-delà de 3 échecs : mot de passe + captcha obligatoires) ;
  - la **double authentification** reste demandée si elle est active ; le mot de passe reste toujours possible ;
  - jeton de vérification **à usage unique, 2 minutes** ;
  - limite honnête : une caméra ordinaire est moins sûre que Face ID d'Apple ou Windows Hello (pas de capteur de profondeur) : c'est une démonstration pédagogique, pas une sécurité bancaire.
- **CSP** : jsDelivr n'est autorisé que sur les pages qui en ont besoin (`autoriserService('visage')`).

## Google Maps sur les missions

- **Publier une mission** : « À distance » ou « Sur place ». Sur place : cliquer sur la carte / déplacer le repère, « Utiliser ma position actuelle », recherche d'adresse (colonnes `mission.adresse`, `latitude`, `longitude`).
- **Postuler** : carte de la zone de la mission, bouton « Ma position » (géolocalisation du navigateur), distance à vol d'oiseau, lien « Itinéraire » Google Maps.
- **Page `mission-lieu`** : lieu exact + itinéraire pour l'étudiant accepté (Mes candidatures → 📍 Lieu) et le client (Mes missions → 📍 Carte).
- **Clé API** : back office → Paramètres du site. Sans clé : carte Google intégrée simple (mêmes distances et itinéraires). Avec clé (Maps JavaScript API + Geocoding API) : carte interactive.
- **Corrections de conception** :
  - l'adresse exacte du client n'est **pas publique** : zone d'environ 1 km avant l'acceptation, point exact pour le client, l'admin et l'étudiant accepté ;
  - la position de l'étudiant reste **dans son navigateur** (jamais envoyée ni enregistrée) et n'est demandée qu'au clic ;
  - une mission sur place doit être **en Tunisie** (contrôle des coordonnées côté serveur) ;
  - mission à distance = pas de carte.
