<?php
/**
 * Données de DÉMONSTRATION de Mahara (vidéo, soutenance). Personnes, entreprises et documents fictifs.
 *
 *   php database/demo/seed-demo.php installer   (ré)installe la démo avec des dates calculées à partir de maintenant
 *   php database/demo/seed-demo.php retirer     supprime la démo, sans toucher aux autres données
 *
 * Tous les comptes de démo ont une adresse en @mahara.test (domaine réservé aux tests : aucun email ne part vers une vraie personne)
 * et le mot de passe ci-dessous. En ligne, database/deploiement/installer.php en choisit un autre, au hasard (MAHARA_DEMO_MDP).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
const DOMAINE = '@mahara.test';
$racine = dirname(__DIR__, 2);
require $racine . '/config/database.php';
require $racine . '/app/Services/Stockage.php';
define('MDP', configValeur('MAHARA_DEMO_MDP', 'Demo-Mahara-2026'));
if (configValeur('MAHARA_EN_LIGNE') === '1') {
    if (MDP === 'Demo-Mahara-2026') {
        exit("Mot de passe de démonstration public : refusé en ligne. Utilisez database/deploiement/installer.php\n");
    }
    date_default_timezone_set('Africa/Tunis');
}
$db   = Database::getConnexion();
$mode = $argv[1] ?? '';
if (!in_array($mode, ['installer', 'retirer'], true)) {
    exit("Usage : php database/demo/seed-demo.php installer | retirer\n");
}

/** Formations ajoutées par la démo (sans propriétaire en base : reconnues par leur titre) */
const FORMATIONS = [
    // titre, catégorie, niveau, heures, mode, prix, début (jours), description
    ['Identité visuelle : du brief au logo', 'Design', 'intermediaire', 18, 'hybride', 80, -40, 'Analyser un brief, chercher des pistes, construire un logo et sa charte. Un projet réel est corrigé à chaque séance.'],
    ['Créer un site responsive en 5 projets', 'Développement web', 'debutant', 24, 'en_ligne', 0, -30, 'HTML et CSS par la pratique : carte de visite, menu, galerie, formulaire et page complète adaptée au mobile.'],
    ['Community management pour les commerces', 'Marketing digital', 'debutant', 12, 'presentiel', 45, 12, 'Calendrier de publication, photos au téléphone, réponses aux clients et lecture des statistiques.'],
    ['Rédiger et négocier en anglais', 'Langues', 'avance', 20, 'en_ligne', 60, 18, 'Emails, devis et réunions avec des clients étrangers : vocabulaire et mises en situation.'],
];

// ---------------------------------------------------------------- Suppression
function retirer(PDO $db, string $racine): void
{
    $u = "(SELECT id_utilisateur FROM utilisateur WHERE email LIKE '%" . DOMAINE . "')";
    $m = "(SELECT id_mission FROM mission WHERE id_client IN $u)";
    $c = "(SELECT id_candidature FROM candidature WHERE id_etudiant IN $u OR id_mission IN $m)";
    $p = "(SELECT id_paiement FROM paiement WHERE id_candidature IN $c)";

    // Fichiers rattachés aux comptes de démo (y compris ceux envoyés pendant la démonstration)
    $fichiers = [];
    foreach ([
        'realisations' => "SELECT image FROM realisation WHERE id_etudiant IN $u",
        'logos'        => "SELECT logo FROM entreprise WHERE id_recruteur IN $u",
        'photos'       => "SELECT photo FROM utilisateur WHERE id_utilisateur IN $u",
        'cartes'       => "SELECT fichier FROM verification_etudiant WHERE id_etudiant IN $u",
        'livrables'    => "SELECT fichier FROM livrable WHERE id_candidature IN $c",
        'reclamations' => "SELECT piece_jointe FROM reclamation WHERE id_utilisateur IN $u",
    ] as $dossier => $sql) {
        foreach (array_filter($db->query($sql)->fetchAll(PDO::FETCH_COLUMN)) as $nom) {
            $fichiers[] = "$racine/uploads/$dossier/" . basename($nom);
        }
    }

    $db->beginTransaction();
    // Notifications reçues par les autres comptes (admin) à propos des missions de démo
    foreach ($db->query("SELECT titre FROM mission WHERE id_client IN $u")->fetchAll(PDO::FETCH_COLUMN) as $titre) {
        $db->prepare('DELETE FROM notification WHERE LOCATE(:t, message) > 0')->execute(['t' => $titre]);
    }
    $db->exec("DELETE FROM journal_securite WHERE id_utilisateur IN $u OR id_candidature IN $c");
    $db->exec("DELETE FROM reclamation WHERE id_utilisateur IN $u OR id_candidature IN $c");
    $db->exec("DELETE FROM remboursement WHERE id_client IN $u OR id_paiement IN $p");
    $db->exec("DELETE FROM paiement WHERE id_candidature IN $c");
    $stmt = $db->prepare('DELETE FROM formation WHERE titre = :t');
    foreach (FORMATIONS as $f) {
        $stmt->execute(['t' => $f[0]]);
    }
    $db->exec("DELETE FROM utilisateur WHERE email LIKE '%" . DOMAINE . "'");   // le reste suit (ON DELETE CASCADE)
    $db->commit();
    foreach ($fichiers as $f) {
        App\Services\Stockage::supprimer($f);
    }
}

retirer($db, $racine);
if ($mode === 'retirer') {
    exit("Démo retirée.\n");
}

// ---------------------------------------------------------------- Outils
/** Date SQL il y a $jours jours (négatif = dans le futur) ; les fractions sont permises */
$il_y_a = fn(float $jours): string => date('Y-m-d H:i:s', (int) (time() - $jours * 86400));
$inserer = function (string $table, array $v) use ($db): int {
    $cols = array_keys($v);
    $db->prepare("INSERT INTO $table (`" . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')')->execute($v);
    return (int) $db->lastInsertId();
};
$copies = [];
$fichier = function (string $source, string $dossier, int $longueur = 32) use ($racine, &$copies): string {
    $nom  = bin2hex(random_bytes(intdiv($longueur, 2))) . '.' . pathinfo($source, PATHINFO_EXTENSION);
    $dest = "$racine/uploads/$dossier/$nom";
    if (App\Services\Stockage::enBase()) {
        App\Services\Stockage::sauver("$dossier/$nom", (string) file_get_contents(__DIR__ . "/fichiers/$source")) || throw new RuntimeException("Fichier non enregistré : $source");
        return $nom;
    }
    if (!copy(__DIR__ . "/fichiers/$source", $dest)) {
        throw new RuntimeException("Copie impossible : $source");
    }
    $copies[] = $dest;
    return $nom;
};
$ref  = fn(string $table, string $cle): array => $db->query("SELECT nom, $cle FROM $table")->fetchAll(PDO::FETCH_KEY_PAIR);
$cat  = $ref('categorie', 'id_categorie');
$comp = $ref('competence', 'id_competence');
$catF = $ref('categorie_formation', 'id_categorie_formation');
$admin = (int) $db->query("SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur LIMIT 1")->fetchColumn() ?: null;
$notifier = fn(?int $id, string $type, string $msg, string $page, float $j, int $lu = 0) => $id === null ? 0 : $inserer('notification',
    ['type' => $type, 'message' => $msg, 'lien' => 'index.php?page=' . $page, 'lu' => $lu, 'date_creation' => $il_y_a($j), 'id_utilisateur' => $id]);

$db->beginTransaction();
try {
    // ------------------------------------------------------------ Comptes
    $hash = password_hash(MDP, PASSWORD_DEFAULT);
    $u = [];
    foreach ([
        // clé, prénom, nom, rôle, ville, téléphone, statut, inscrit il y a, organisme, nom organisme
        ['rania', 'Rania', 'Chaabane', 'etudiant', 'Tunis', '20100101', 'actif', 120],
        ['youssef', 'Youssef', 'Hamdi', 'etudiant', 'Ariana', '20100102', 'actif', 115],
        ['ines', 'Inès', 'Bouazizi', 'etudiant', 'Sousse', '20100103', 'actif', 98],
        ['skander', 'Skander', 'Ayari', 'etudiant', 'Sfax', '20100104', 'actif', 80],
        ['mariem', 'Mariem', 'Zouari', 'etudiant', 'Tunis', '20100105', 'actif', 76],
        ['salma', 'Salma', 'Feki', 'etudiant', 'Sfax', '20100106', 'actif', 15],
        ['aziz', 'Aziz', 'Khelifi', 'etudiant', 'Bizerte', '20100107', 'actif', 12],
        ['ghada', 'Ghada', 'Jlassi', 'etudiant', 'Nabeul', '20100108', 'en_attente', 0.2],
        ['leila', 'Leïla', 'Haddad', 'client', 'Tunis', '20100201', 'actif', 118],
        ['walid', 'Walid', 'Chebbi', 'client', 'Sousse', '20100202', 'actif', 95],
        ['dorra', 'Dorra', 'Mabrouk', 'client', 'Tunis', '20100203', 'actif', 70, 'verifie', 'Association Quartier Vert'],
        ['fethi', 'Fethi', 'Gharsalli', 'client', 'Nabeul', '20100204', 'actif', 4, 'demande', 'Maison des jeunes El Amal'],
        ['nadia', 'Nadia', 'Slimani', 'recruteur', 'Tunis', '20100301', 'actif', 90],
        ['sami', 'Sami', 'Rezgui', 'recruteur', 'Sfax', '20100302', 'actif', 60],
        ['hela', 'Héla', 'Dridi', 'recruteur', 'Bizerte', '20100303', 'actif', 2],
        ['bilel', 'Bilel', 'Sassi', 'recruteur', 'Monastir', '20100304', 'en_attente', 0.5],
    ] as $l) {
        $u[$l[0]] = $inserer('utilisateur', ['prenom' => $l[1], 'nom' => $l[2], 'role' => $l[3], 'ville' => $l[4], 'telephone' => $l[5],
            'statut' => $l[6], 'date_inscription' => $il_y_a($l[7]), 'organisme' => $l[8] ?? 'aucun', 'nom_organisme' => $l[9] ?? null,
            'email' => $l[0] . DOMAINE, 'mot_de_passe' => $hash]);
    }

    // ------------------------------------------------------------ P1 · Portfolio et cartes étudiantes
    foreach ([
        ['rania', 'Design graphique', 'Logo et enseigne du Café Jasmin', 'Logo dessiné à la main puis vectorisé, décliné sur l\'enseigne, les tasses et les sacs.', 'r-logo-cafe.png', 1, 100],
        ['rania', 'Design graphique', 'Affiche « Nuits de la Musique »', 'Affiche A2 et déclinaisons pour les réseaux sociaux d\'un festival de quartier.', 'r-affiche-festival.png', 1, 62],
        ['rania', 'Design graphique', 'Identité de l\'huile d\'olive Zitouna', 'Logo, palette de couleurs, typographie et étiquette de la bouteille.', 'r-identite-huile.png', 1, 30],
        ['rania', 'Réseaux sociaux', 'Modèles de stories pour une boutique', 'Douze modèles Canva réutilisables par la gérante, livrés avec un guide de deux pages.', null, 0, 20],
        ['youssef', 'Développement web', 'Site d\'un cabinet dentaire', 'Site vitrine en PHP avec prise de rendez-vous en ligne et espace d\'administration.', 'r-site-dentiste.png', 1, 85],
        ['youssef', 'Développement web', 'Boutique en ligne Dar Fakhar', 'Catalogue de 48 pièces, panier et suivi des commandes pour un atelier de poterie.', 'r-site-boutique.png', 1, 45],
        ['skander', 'Développement web', 'Application de réservation sportive', 'Réservation de séances sur mobile, avec le nombre de places restantes en temps réel.', 'r-app-reservation.png', 0, 50],
        ['ines', 'Réseaux sociaux', 'Instagram d\'un restaurant de Sousse', 'Charte visuelle et calendrier de 30 publications, préparés avec l\'équipe en cuisine.', 'r-instagram-resto.png', 1, 58],
        ['ines', 'Design graphique', 'Campagne « Un don, trois vies »', 'Visuels d\'une collecte de sang organisée sur le campus : affiche, bannière et stories.', 'r-campagne-don.png', 0, 25],
        ['mariem', 'Traduction', 'Guide du visiteur en trois langues', 'Traduction et relecture d\'un guide touristique de 24 pages en français, anglais et arabe.', 'r-traduction-guide.png', 0, 55],
        ['mariem', 'Traduction', 'Sous-titres d\'un documentaire', 'Sous-titrage du français vers l\'anglais d\'un film de 26 minutes sur la Kroumirie.', 'r-sous-titres.png', 0, 22],
        ['aziz', 'Design graphique', 'Carnet de croquis numérique', 'Mes premiers essais.', null, 0, 8],
        ['salma', 'Réseaux sociaux', 'Page Facebook du club photo', 'Animation de la page pendant un semestre : annonces, albums et réponses aux membres.', null, 0, 10],
    ] as [$qui, $c, $titre, $desc, $img, $visible, $j]) {
        $inserer('realisation', ['titre' => $titre, 'description' => $desc, 'date_realisation' => substr($il_y_a($j), 0, 10), 'id_competence' => $comp[$c],
            'id_etudiant' => $u[$qui], 'image' => $img ? $fichier($img, 'realisations') : null, 'visible_accueil' => $visible]);
    }
    $criteres = 'Prénom du compte, Nom du compte, Établissement, Mention « étudiant », Année universitaire';
    foreach ([['rania', 'verifiee', 100, 110], ['youssef', 'verifiee', 100, 105], ['ines', 'verifiee', 100, 90], ['mariem', 'verifiee', 100, 70],
              ['salma', 'en_attente', 60, 0.3], ['aziz', 'refusee', 0, 6]] as [$qui, $statut, $score, $j]) {
        $inserer('verification_etudiant', ['fichier' => $fichier("c-$qui.png", 'cartes'), 'score' => $score,
            'details' => $score === 100 ? $criteres : ($score ? 'Prénom du compte, Nom du compte' : 'Aucun élément reconnu'),
            'texte_ocr' => $score ? "Carte d'étudiant " . ucfirst($qui) : null, 'statut' => $statut, 'validation_auto' => $score === 100 ? 1 : 0,
            'motif_refus' => $statut === 'refusee' ? 'La photo est floue : le nom et l\'année ne sont pas lisibles.' : null,
            'date_envoi' => $il_y_a($j), 'date_traitement' => $statut === 'en_attente' ? null : $il_y_a($j - 0.1),
            'id_etudiant' => $u[$qui], 'id_admin' => $statut === 'refusee' ? $admin : null]);
    }

    // ------------------------------------------------------------ P2 · Missions
    $missions = [];
    $mission = function (string $cle, string $client, string $c, string $titre, string $desc, float $budget, int $delai, ?string $ville, float $j, string $statut = 'ouverte', array $plus = [])
        use (&$missions, $inserer, $cat, $u, $il_y_a): void {
        $missions[$cle] = ['id' => $inserer('mission', ['titre' => $titre, 'description' => $desc, 'budget' => $budget, 'delai_jours' => $delai, 'ville' => $ville,
            'statut' => $statut, 'date_publication' => $il_y_a($j), 'id_categorie' => $cat[$c], 'id_client' => $u[$client]] + $plus),
            'titre' => $titre, 'client' => $client, 'delai' => $delai, 'urgente' => !empty($plus['urgente'])];
    };
    // Terminées (historique et avis)
    $mission('jasmin', 'walid', 'Design', 'Logo et enseigne d\'un café', 'Un logo simple et chaleureux, lisible sur une enseigne et sur des tasses.', 180, 10, 'Sousse', 104, 'terminee');
    $mission('dentiste', 'leila', 'Développement web', 'Site avec prise de rendez-vous', 'Cinq pages et un formulaire de rendez-vous relié à une base de données.', 850, 21, null, 96, 'terminee');
    $mission('festival', 'leila', 'Design', 'Affiche pour un festival de musique', 'Affiche A2 et trois formats pour les réseaux sociaux.', 160, 7, 'Tunis', 66, 'terminee');
    $mission('insta', 'walid', 'Réseaux sociaux', 'Lancer l\'Instagram du restaurant', 'Charte visuelle, biographie et 30 publications planifiées.', 300, 14, 'Sousse', 62, 'terminee');
    $mission('guide', 'leila', 'Traduction', 'Traduire un guide du visiteur', 'Guide de 24 pages, du français vers l\'anglais et l\'arabe.', 260, 12, null, 58, 'terminee');
    $mission('poterie', 'walid', 'Développement web', 'Boutique en ligne pour un atelier de poterie', 'Catalogue, panier et suivi des commandes.', 1100, 25, null, 52, 'terminee');
    $mission('invitation', 'leila', 'Design', 'Cartes d\'invitation pour un gala', 'Carton d\'invitation recto verso, prêt pour l\'impression.', 90, 5, 'Tunis', 24, 'terminee');
    // En cours : une mission par étape du séquestre
    $mission('programme', 'leila', 'Traduction', 'Programme bilingue d\'une soirée de remise de prix', 'Programme d\'une page, français et anglais, avec une mise en page soignée.', 120, 6, null, 5, 'en_cours');
    $mission('badges', 'leila', 'Design', 'Badges et signalétique d\'un congrès', 'Badges nominatifs et dix panneaux de direction, fichiers prêts à imprimer.', 220, 5, 'Tunis', 6, 'en_cours');
    $mission('inscription', 'leila', 'Développement web', 'Page d\'inscription à un congrès', 'Formulaire d\'inscription avec email de confirmation et export de la liste.', 400, 10, null, 3, 'en_cours');
    $mission('menu', 'walid', 'Design', 'Nouveau menu d\'un restaurant', 'Menu de quatre pages avec les plats de saison.', 150, 4, 'Sousse', 9, 'en_cours');
    $mission('video', 'walid', 'Réseaux sociaux', 'Montage de cinq vidéos courtes', 'Cinq vidéos verticales de 30 secondes à partir de nos images.', 250, 8, null, 7, 'en_cours');
    // Ouvertes
    $mission('identite', 'leila', 'Design', 'Identité visuelle d\'une agence événementielle', 'Logo, palette, typographie et modèle de présentation. Trois pistes attendues, puis deux séries de retouches.', 350, 12, 'Tunis', 2);
    $mission('urgence', 'leila', 'Design', 'Bannière de scène pour samedi', 'Bannière de 6 × 3 m, textes et logos fournis. Fichier PDF pour l\'imprimeur.', 140, 3, 'Tunis', 0.2, 'ouverte', ['urgente' => 1]);
    $mission('traiteur', 'walid', 'Développement web', 'Site de commande pour un traiteur', 'Menu, formulaire de commande et tableau des demandes pour la cuisine.', 700, 20, null, 1.4);
    $mission('facebook', 'walid', 'Réseaux sociaux', 'Animer une page Facebook pendant un mois', 'Trois publications par semaine et réponses aux messages.', 280, 30, 'Sousse', 1);
    $mission('fiche', 'leila', 'Traduction', 'Traduire une plaquette en anglais', 'Plaquette commerciale de huit pages, ton professionnel.', 130, 6, null, 0.6);
    // Citoyennes
    $mission('parc', 'dorra', 'Design', 'Panneaux pour un jardin partagé', 'Cinq panneaux illustrés sur les plantes, avec les enfants du quartier.', 0, 14, 'Tunis', 1.8, 'ouverte',
        ['type_mission' => 'citoyenne', 'points' => 40, 'adresse' => 'Parc du Belvédère, Tunis', 'latitude' => 36.8190, 'longitude' => 10.1740]);
    $mission('tri', 'dorra', 'Réseaux sociaux', 'Campagne sur le tri des déchets', 'Visuels et textes pour deux semaines de sensibilisation.', 0, 14, 'Tunis', 40, 'terminee', ['type_mission' => 'citoyenne', 'points' => 50]);

    // ------------------------------------------------------------ P4 · Candidatures, paiements, séquestre
    $villes = $db->query("SELECT id_utilisateur, ville FROM utilisateur WHERE email LIKE '%" . DOMAINE . "'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $cand = [];
    /** $e : étapes => il y a N jours (acceptee, refusee, payee, livree, liberee) + mode, motif, livrable [texte, fichier, nom], avis [note, texte] */
    $candidater = function (string $m, string $etu, float $prix, string $message, float $j, array $e = [])
        use (&$cand, $missions, $inserer, $u, $il_y_a, $villes, $db, $fichier, $notifier): int {
        $mi = $missions[$m];
        $client = $u[$mi['client']];
        $citoyenne = $prix <= 0;
        $statut = isset($e['livree']) ? 'livree' : (isset($e['acceptee']) ? 'acceptee' : (isset($e['refusee']) ? 'refusee' : 'en_attente'));
        $id = $inserer('candidature', ['message' => $message, 'prix_propose' => $prix, 'statut' => $statut, 'date_candidature' => $il_y_a($j),
            'id_etudiant' => $u[$etu], 'id_mission' => $mi['id'], 'ville_etudiant' => $villes[$u[$etu]],
            'date_acceptation' => isset($e['acceptee']) ? $il_y_a($e['acceptee']) : null,
            'date_livraison' => isset($e['livree']) ? $il_y_a($e['livree']) : null,
            'date_limite' => isset($e['payee']) ? $il_y_a($e['payee'] - $mi['delai']) : null,
            'rappel_echeance' => isset($e['livree']) || !empty($e['rappel']) ? 1 : 0]);
        $cand["$m/$etu"] = $id;
        $h = fn(?string $a, string $n, float $q, ?int $qui, string $r) => $inserer('historique_candidature',
            ['id_candidature' => $id, 'ancien_statut' => $a, 'nouveau_statut' => $n, 'date_action' => $il_y_a($q), 'id_acteur' => $qui, 'raison' => $r]);
        $h(null, 'en_attente', $j, $u[$etu], 'Candidature envoyée');
        if (isset($e['refusee'])) {
            $h('en_attente', 'refusee', $e['refusee'], $client, $e['motif'] ?? 'Candidature refusée par le client');
        }
        if (isset($e['acceptee'])) {
            $h('en_attente', 'acceptee', $e['acceptee'], $client, 'Candidature acceptée par le client');
            $notifier($u[$etu], 'candidature', '🎉 Votre candidature pour « ' . $mi['titre'] . ' » est acceptée !', 'mes-candidatures', $e['acceptee'], $e['acceptee'] > 2 ? 1 : 0);
        }
        if (isset($e['payee'])) {
            $frais = $mi['urgente'] ? round($prix * 0.15, 2) : 0;
            $com   = round($prix * 0.10, 2);
            $etat  = $e['etat'] ?? (isset($e['liberee']) ? 'libere' : 'bloque');
            $pid = $inserer('paiement', ['montant' => $prix + $frais, 'mode_paiement' => $e['mode'] ?? 'carte', 'statut' => $etat, 'date_paiement' => $il_y_a($e['payee']),
                'id_candidature' => $id, 'taux_commission' => 10, 'commission' => $com, 'frais_urgence' => $frais, 'prix_etudiant' => $prix, 'montant_net_etudiant' => $prix - $com]);
            $db->prepare("UPDATE paiement SET reference_transaction = CONCAT('PAY-', DATE_FORMAT(date_paiement, '%Y%m%d'), '-', LPAD(id_paiement, 6, '0')) WHERE id_paiement = :i")->execute(['i' => $pid]);
            $cand["$m/$etu/paiement"] = $pid;
            $hp = fn(?string $a, string $n, float $q, string $r) => $inserer('historique_paiement',
                ['id_paiement' => $pid, 'ancien_statut' => $a, 'nouveau_statut' => $n, 'date_action' => $il_y_a($q), 'id_acteur' => $client, 'raison' => $r]);
            $hp(null, 'bloque', $e['payee'], 'Paiement du client : montant bloqué chez Mahara (séquestre) jusqu\'à la livraison');
            if (isset($e['liberee'])) {
                $hp('bloque', 'libere', $e['liberee'], 'Livraison confirmée par le client : paiement versé à l\'étudiant');
                $notifier($u[$etu], 'paiement', '💸 Paiement libéré pour « ' . $mi['titre'] . ' » : bravo pour votre mission !', 'mes-candidatures', $e['liberee'], 1);
            }
            foreach ([['otp_envoye', 'info', 'Code envoyé par email', 0.003], ['otp_valide', 'info', 'Code correct', 0.001],
                      ['paiement_cree', 'info', number_format($prix + $frais, 2, '.', '') . ' TND bloqués, mode ' . ($e['mode'] ?? 'carte'), 0]] as [$t, $niv, $d, $avant]) {
                $inserer('journal_securite', ['type' => $t, 'niveau' => $niv, 'details' => $d, 'ip' => '127.0.0.1', 'date_evenement' => $il_y_a($e['payee'] + $avant),
                    'id_utilisateur' => $client, 'id_candidature' => $id]);
            }
        }
        if (isset($e['livree'])) {
            $h('acceptee', 'livree', $e['livree'], $citoyenne ? $client : $u[$etu], $citoyenne ? 'Participation citoyenne validée par l\'organisme' : 'Mission déclarée livrée par l\'étudiant');
            if (!$citoyenne) {
                [$texte, $src, $nom] = ($e['livrable'] ?? []) + ['Fichiers finaux livrés, retouches demandées comprises.', null, null];
                $inserer('livrable', ['description' => $texte, 'fichier' => $src ? $fichier($src, 'livrables') : null, 'nom_original' => $nom, 'date_depot' => $il_y_a($e['livree']), 'id_candidature' => $id]);
                $notifier($client, 'mission', '📦 « ' . $mi['titre'] . ' » a été livrée : vérifiez le travail puis confirmez pour libérer le paiement.', 'candidatures-recues', $e['livree'], isset($e['liberee']) ? 1 : 0);
            }
        }
        if (isset($e['avis'])) {
            $inserer('avis', ['note' => $e['avis'][0], 'commentaire' => $e['avis'][1], 'date_avis' => $il_y_a(($e['liberee'] ?? $e['livree']) - 0.05), 'id_candidature' => $id]);
        }
        return $id;
    };

    // Missions terminées
    $candidater('jasmin', 'rania', 170, 'J\'aime dessiner des logos pour des lieux. Je vous propose deux pistes en trois jours.', 103, ['acceptee' => 102, 'payee' => 101, 'livree' => 94, 'liberee' => 93, 'avis' => [5, 'Très à l\'écoute, l\'enseigne est magnifique.'], 'livrable' => ['Logo en SVG et PNG, plus le fichier de l\'enseigne.', 'r-logo-cafe.png', 'logo-cafe-jasmin.png']]);
    $candidater('dentiste', 'youssef', 800, 'J\'ai déjà réalisé un site avec rendez-vous. Je livre une première version en dix jours.', 95, ['acceptee' => 94, 'payee' => 93, 'livree' => 76, 'liberee' => 74, 'mode' => 'virement', 'avis' => [5, 'Site rapide et clair. Youssef a formé toute l\'équipe.']]);
    $candidater('dentiste', 'skander', 950, 'Disponible immédiatement, je travaille en PHP.', 94.5, ['refusee' => 94, 'motif' => 'Prix au-dessus du budget']);
    $candidater('festival', 'rania', 150, 'Une affiche très graphique, avec un grand soleil et peu de texte.', 65, ['acceptee' => 64, 'payee' => 64, 'livree' => 60, 'liberee' => 59, 'avis' => [5, 'Affiche superbe et livrée en avance.'], 'livrable' => ['Affiche A2 et trois formats carrés.', 'r-affiche-festival.png', 'affiche-festival.png']]);
    $candidater('insta', 'ines', 280, 'Je m\'occupe de comptes de restaurants et je peux venir faire les photos sur place.', 61, ['acceptee' => 60, 'payee' => 59, 'livree' => 48, 'liberee' => 47, 'avis' => [4, 'Beau résultat, les réservations ont augmenté.']]);
    $candidater('guide', 'mariem', 240, 'Je traduis dans les deux langues et une amie arabophone relit chaque page.', 57, ['acceptee' => 56, 'payee' => 55, 'livree' => 46, 'liberee' => 45, 'avis' => [5, 'Traduction fluide, aucun retour à faire.']]);
    $candidater('poterie', 'youssef', 1050, 'Je propose un catalogue simple à mettre à jour par l\'atelier.', 51, ['acceptee' => 50, 'payee' => 49, 'livree' => 28, 'liberee' => 26, 'avis' => [4, 'Boutique complète, petit retard de réponse au début.']]);
    $candidater('invitation', 'rania', 85, 'Je peux livrer le carton prêt à imprimer en quatre jours.', 23, ['acceptee' => 22, 'payee' => 22, 'livree' => 19, 'liberee' => 18, 'avis' => [5, 'Parfait, comme toujours.']]);
    $candidater('tri', 'ines', 0, 'Le sujet me tient à cœur, je participe avec plaisir.', 39, ['acceptee' => 38, 'livree' => 25, 'avis' => [5, 'Très belle énergie, merci !']]);

    // En cours, une mission par étape du séquestre
    $candidater('programme', 'mariem', 110, 'Je m\'occupe de la traduction et de la mise en page.', 4.8, ['acceptee' => 4.5, 'payee' => 4.2, 'livree' => 0.3, 'livrable' => ['Programme en français et en anglais, une page A4 prête à imprimer.', 'livrable-programme.pdf', 'programme-soiree.pdf']]);
    $candidater('badges', 'rania', 200, 'Je connais bien ce type de commande, voici mon planning.', 5.5, ['acceptee' => 4.6, 'payee' => 4.2]);   // date limite dans moins de 24 h : le rappel part tout seul
    $candidater('inscription', 'youssef', 380, 'Formulaire, email de confirmation et export Excel : livré en huit jours.', 2.8, ['acceptee' => 0.1]);   // acceptée, à payer (code OTP)
    $candidater('menu', 'aziz', 120, 'Je suis débutant et très motivé.', 8.5, ['acceptee' => 8, 'payee' => 7.5, 'rappel' => 1]);              // en retard
    $candidater('video', 'salma', 230, 'Je monte sur mon téléphone et sur ordinateur.', 6.5, ['acceptee' => 6, 'payee' => 5]);                 // remboursement demandé

    // Candidatures en attente : comparaison des candidats
    $candidater('identite', 'rania', 320, 'J\'ai créé trois identités complètes cette année. Je propose trois pistes en cinq jours, puis deux séries de retouches.', 1.8);
    $candidater('identite', 'ines', 290, 'Je peux aussi préparer les modèles pour vos réseaux sociaux.', 1.5);
    $candidater('identite', 'aziz', 180, 'Je débute et je propose un prix bas pour enrichir mon portfolio.', 1.2);
    $candidater('identite', 'skander', 400, 'Je suis développeur, je peux intégrer l\'identité dans votre site.', 0.9);
    $candidater('urgence', 'rania', 130, 'Disponible aujourd\'hui, je peux livrer demain soir.', 0.1);
    $candidater('traiteur', 'youssef', 680, 'Je peux réutiliser une base solide et livrer en quinze jours.', 1.1);
    $candidater('traiteur', 'skander', 620, 'Je propose une version mobile d\'abord, puis le tableau pour la cuisine.', 0.8);
    $candidater('facebook', 'ines', 270, 'Je suis à Sousse et je connais votre restaurant.', 0.7);
    $candidater('fiche', 'mariem', 125, 'Livraison en quatre jours avec une relecture.', 0.3);
    $candidater('parc', 'ines', 0, 'J\'aimerais animer un atelier avec les enfants.', 1);
    foreach (['identite' => 4, 'traiteur' => 2] as $m => $n) {
        $notifier($u[$missions[$m]['client']], 'candidature', 'Vous avez ' . $n . ' candidatures pour « ' . $missions[$m]['titre'] . ' ».', 'candidatures-recues', 0.8);
    }

    // Retard de livraison : même texte que TachesAuto::livraisonsEnRetard
    $limite = date('d/m/Y à H:i', strtotime($il_y_a(7.5 - 4)));
    $titreMenu = $missions['menu']['titre'];
    $inserer('reclamation', ['sujet' => 'Livraison en retard : « ' . $titreMenu . ' »', 'type_probleme' => 'paiement', 'automatique' => 1, 'regle_auto' => 'retard_livraison',
        'description' => 'Réclamation créée automatiquement par Mahara : la mission devait être livrée avant le ' . $limite . ' et aucune livraison n\'a été déposée. Le paiement reste bloqué : un administrateur doit décider de la suite.',
        'statut' => 'en_attente', 'date_reclamation' => $il_y_a(3.5), 'id_utilisateur' => $u['walid'], 'id_candidature' => $cand['menu/aziz']]);
    $inserer('historique_candidature', ['id_candidature' => $cand['menu/aziz'], 'ancien_statut' => 'acceptee', 'nouveau_statut' => 'acceptee', 'date_action' => $il_y_a(3.5),
        'raison' => 'Date limite dépassée (' . $limite . ') : réclamation ouverte automatiquement']);
    $notifier($u['walid'], 'reclamation', '⚠️ « ' . $titreMenu . ' » n\'a pas été livrée à temps : Mahara a ouvert une réclamation pour vous, votre paiement reste bloqué.', 'mes-reclamations', 3.5);
    $notifier($u['aziz'], 'reclamation', '⚠️ Date limite dépassée pour « ' . $titreMenu . ' » : une réclamation a été ouverte. Livrez au plus vite et expliquez le retard.', 'mes-candidatures', 3.5);
    $notifier($admin, 'reclamation', '🤖 Réclamation automatique : Livraison en retard : « ' . $titreMenu . ' »', 'admin-reclamations', 3.5);

    // Remboursement demandé (à décider par l'admin)
    $inserer('remboursement', ['id_paiement' => $cand['video/salma/paiement'], 'id_client' => $u['walid'], 'motif' => 'mission_annulee', 'statut' => 'demande', 'date_demande' => $il_y_a(0.4),
        'explication' => 'Le tournage est reporté au printemps. Salma est d\'accord pour annuler la mission.']);
    $notifier($admin, 'paiement', '↩️ Demande de remboursement pour « ' . $missions['video']['titre'] . ' ».', 'admin-remboursements', 0.4);

    // Journal de sécurité : deux codes faux puis blocage, et un double clic
    foreach ([['otp_echec', 'alerte', 'Tentative 1/2', 9.02], ['otp_echec', 'alerte', 'Tentative 2/2', 9.015], ['otp_blocage', 'critique', 'Blocage de 15 minutes', 9.015],
              ['paiement_double', 'alerte', 'Paiement déjà enregistré : aucun nouveau débit', 7.499]] as [$t, $niv, $d, $j]) {
        $inserer('journal_securite', ['type' => $t, 'niveau' => $niv, 'details' => $d, 'ip' => '127.0.0.1', 'date_evenement' => $il_y_a($j - 1.5),
            'id_utilisateur' => $u['walid'], 'id_candidature' => $cand['menu/aziz']]);
    }

    // ------------------------------------------------------------ Messagerie
    foreach ([
        ['badges/rania', 'leila', 'Bonjour Rania, le logo du congrès est dans la description. Vous avez tout ce qu\'il faut ?', 4.1, 1],
        ['badges/rania', 'rania', 'Bonjour ! Oui, merci. Il me manque seulement la liste des intervenants.', 4, 1],
        ['badges/rania', 'leila', 'La voici : 42 noms, le dernier a été ajouté ce matin.', 3.9, 1],
        ['badges/rania', 'rania', 'Parfait. Les badges sont prêts, je termine les panneaux ce soir.', 0.2, 0],
        ['programme/mariem', 'mariem', 'Le programme est livré. J\'ai gardé « Awards ceremony » pour la remise des prix.', 0.28, 0],
        ['inscription/youssef', 'leila', 'Votre proposition nous convient. Je procède au paiement aujourd\'hui.', 0.09, 0],
        ['menu/aziz', 'walid', 'Bonjour Aziz, où en est le menu ? La date est passée.', 3, 0],
    ] as [$c, $qui, $texte, $j, $lu]) {
        $inserer('message', ['contenu' => $texte, 'lu' => $lu, 'date_envoi' => $il_y_a($j), 'id_candidature' => $cand[$c], 'id_expediteur' => $u[$qui]]);
    }

    // ------------------------------------------------------------ Réclamations manuelles
    foreach ([
        ['youssef', 'compte', 'Changer mon adresse email', 'Je change d\'université et je voudrais garder mon compte avec une autre adresse.', 'resolue', 'Bonjour Youssef, vous pouvez la modifier dans votre profil. Votre historique est conservé.', 33, null],
        ['rania', 'portfolio', 'Une image s\'affiche mal sur mobile', 'Sur mon téléphone, l\'affiche du festival est coupée à droite. Voici le visuel d\'origine.', 'en_cours', 'Merci Rania, nous vérifions l\'affichage.', 1.5, 'r-affiche-festival.png'],
        ['leila', 'mission', 'Prolonger une mission', 'Est-il possible d\'ajouter deux jours au délai après le paiement ?', 'en_attente', null, 0.5, null],
        ['mariem', 'formation', 'Certificat de formation', 'Mon nom était mal écrit sur le certificat.', 'rejetee', 'Le certificat reprend le nom de votre profil, qui est correct. Rechargez la page du certificat.', 20, null],
    ] as [$qui, $type, $sujet, $desc, $statut, $rep, $j, $piece]) {
        $inserer('reclamation', ['sujet' => $sujet, 'description' => $desc, 'type_probleme' => $type, 'statut' => $statut, 'reponse' => $rep, 'date_reclamation' => $il_y_a($j),
            'date_traitement' => in_array($statut, ['resolue', 'rejetee'], true) ? $il_y_a($j - 0.8) : null, 'id_admin' => $rep ? $admin : null, 'id_utilisateur' => $u[$qui],
            'piece_jointe' => $piece ? $fichier($piece, 'reclamations') : null, 'nom_piece_jointe' => $piece ? 'affiche-coupee.png' : null]);
    }

    // ------------------------------------------------------------ P3 · Entreprises et offres
    $e = [];
    foreach ([['medina', 'Medina Studio', 'Communication', 'Tunis', 'l-medina.png', 'verifiee', 'nadia'], ['oasis', 'Oasis Tech', 'Informatique', 'Sfax', 'l-oasis.png', 'verifiee', 'sami'],
              ['voiles', 'Voiles Commerce', 'Vente en ligne', 'Bizerte', 'l-voiles.png', 'en_attente', 'hela']] as [$cle, $nom, $secteur, $ville, $logo, $statut, $qui]) {
        $e[$cle] = $inserer('entreprise', ['nom' => $nom, 'secteur' => $secteur, 'ville' => $ville, 'logo' => $fichier($logo, 'logos', 24), 'statut' => $statut, 'id_recruteur' => $u[$qui]]);
    }
    foreach ([
        ['medina', 'Graphiste junior', 'emploi', 'Tunis', 1300, 1, 6, -30, 'Vous créez des identités et des supports imprimés avec deux directeurs artistiques. Portfolio demandé.'],
        ['medina', 'Stage en motion design', 'stage', 'Tunis', 450, 0, 3, -25, 'Quatre mois pour animer des logos et des vidéos courtes. After Effects apprécié.'],
        ['medina', 'Stage en gestion des réseaux sociaux', 'stage', 'Tunis', 400, 1, 10, -20, 'Préparation des calendriers et suivi de trois clients de la restauration.'],
        ['oasis', 'Développeur PHP débutant', 'emploi', 'Sfax', 1600, 1, 5, -35, 'Vous rejoignez une équipe de six personnes sur une application de gestion agricole.'],
        ['oasis', 'Stage de fin d\'études en développement web', 'stage', 'Sfax', 600, 0, 8, -40, 'Six mois : tableau de bord, API et tests. Possibilité d\'embauche.'],
        ['oasis', 'Traducteur technique à temps partiel', 'emploi', null, 900, 1, 2, -28, 'Documentation logicielle du français vers l\'anglais, à distance.'],
    ] as [$ent, $titre, $type, $ville, $sal, $acc, $pub, $lim, $desc]) {
        $inserer('offre_emploi', ['titre' => $titre, 'type_offre' => $type, 'description' => $desc, 'ville' => $ville, 'salaire' => $sal, 'accessible' => $acc,
            'date_publication' => substr($il_y_a($pub), 0, 10), 'date_limite' => substr($il_y_a($lim), 0, 10), 'id_entreprise' => $e[$ent]]);
    }

    // ------------------------------------------------------------ P5 · Formations, certificats, forum
    $f = [];
    foreach (FORMATIONS as $i => [$titre, $c, $niv, $h, $mod, $prix, $debut, $desc]) {
        $f[$i] = $inserer('formation', ['titre' => $titre, 'description' => $desc, 'niveau' => $niv, 'duree_heures' => $h, 'mode' => $mod, 'prix' => $prix,
            'date_debut' => substr($il_y_a(-$debut), 0, 10), 'date_creation' => $il_y_a(50), 'id_categorie_formation' => $catF[$c]]);
    }
    foreach ([[0, 'rania', 42, 30], [0, 'aziz', 5, null], [0, 'ines', 41, 29], [1, 'youssef', 32, null], [1, 'skander', 31, 15], [1, 'aziz', 2, null], [2, 'ines', 3, null], [2, 'salma', 2, null], [3, 'mariem', 4, null]] as [$i, $qui, $ins, $fin]) {
        // Youssef a dépassé la durée minimale : il peut terminer la formation et obtenir son certificat pendant la démo
        $code = $fin !== null ? strtoupper(bin2hex(random_bytes(6))) : null;
        $inserer('inscription_formation', ['statut' => $fin !== null ? 'terminee' : 'en_cours', 'date_inscription' => $il_y_a($ins), 'date_fin' => $fin !== null ? $il_y_a($fin) : null,
            'code_certificat' => $code, 'id_formation' => $f[$i], 'id_etudiant' => $u[$qui]]);
        if ($code !== null) {
            $notifier($u[$qui], 'formation', '🎓 Bravo ! Votre certificat « ' . FORMATIONS[$i][0] . ' » est prêt.', 'certificat&code=' . $code, $fin, 1);
        }
    }
    $sujet = $inserer('forum_message', ['contenu' => 'Bonjour, faut-il une licence Illustrator pour suivre la formation ?', 'date_envoi' => $il_y_a(4.5), 'id_formation' => $f[0], 'id_utilisateur' => $u['aziz']]);
    $inserer('forum_message', ['contenu' => 'Non, j\'ai tout fait avec Inkscape. Le formateur accepte les deux.', 'date_envoi' => $il_y_a(4.3), 'id_formation' => $f[0], 'id_utilisateur' => $u['rania'], 'id_parent' => $sujet]);
    $sujet = $inserer('forum_message', ['contenu' => 'Quelqu\'un a une astuce pour le menu du projet 2 sur petit écran ?', 'date_envoi' => $il_y_a(1.5), 'id_formation' => $f[1], 'id_utilisateur' => $u['aziz']]);
    $inserer('forum_message', ['contenu' => 'Commence par la version mobile, puis ajoute une media query à 768 px.', 'date_envoi' => $il_y_a(1.3), 'id_formation' => $f[1], 'id_utilisateur' => $u['youssef'], 'id_parent' => $sujet]);

    $db->commit();
} catch (Throwable $ex) {
    $db->rollBack();
    foreach ($copies as $c) {
        unlink($c);
    }
    fwrite(STDERR, 'Rien n\'a été installé : ' . $ex->getMessage() . ' (ligne ' . $ex->getLine() . ")\n");
    exit(1);
}
echo 'Démo installée : ' . count($u) . ' comptes, ' . count($missions) . " missions. Voir database/demo/SCENARIO.md\n";
