<?php

namespace App\Models;

use PDOException;

/**
 * Métier avancé · Assistant Mahara : données lues dans la base, réponses intégrées et analyse de CV.
 * Lecture seule : l'assistant ne postule, ne paie et ne modifie rien à la place de l'utilisateur,
 * il ouvre la bonne page. Chaque membre ne voit que ses propres données.
 */
class Assistant extends Model
{
    /** Pages que l'assistant peut proposer, selon le rôle : page => [français, anglais] */
    private const PAGES = [
        'commun' => [
            'missions' => ['Voir les missions', 'Browse missions'], 'offres' => ['Voir les offres', 'Browse job offers'],
            'formations' => ['Voir les formations', 'Browse courses'], 'parametres' => ['Paramètres', 'Settings'],
        ],
        'visiteur' => ['inscription' => ['Créer un compte', 'Sign up'], 'connexion' => ['Se connecter', 'Log in'], 'mot-de-passe-oublie' => ['Mot de passe oublié', 'Forgot password']],
        'membre' => [
            'profil' => ['Mon profil', 'My profile'], 'mes-notifications' => ['Mes notifications', 'My notifications'],
            'mes-reclamations' => ['Mes réclamations', 'My complaints'], 'reclamation-form' => ['Déposer une réclamation', 'File a complaint'],
        ],
        'etudiant' => [
            'portfolio' => ['Mon portfolio', 'My portfolio'], 'ajouter-realisation' => ['Ajouter une réalisation', 'Add a project'],
            'mes-candidatures' => ['Mes candidatures', 'My applications'], 'messages' => ['Mes messages', 'My messages'],
            'verification-etudiant' => ['Vérifier ma carte étudiante', 'Verify my student card'],
        ],
        'client' => [
            'publier-mission' => ['Publier une mission', 'Post a mission'], 'mes-missions' => ['Mes missions', 'My missions'],
            'candidatures-recues' => ['Candidatures reçues', 'Applications received'], 'mes-paiements' => ['Mes paiements', 'My payments'],
            'messages' => ['Mes messages', 'My messages'], 'talents' => ['Trouver un étudiant', 'Find a student'],
        ],
        'recruteur' => [
            'publier-offre' => ['Publier une offre', 'Post a job offer'], 'mon-entreprise' => ['Mon entreprise', 'My company'],
            'talents' => ['Trouver un talent', 'Find a talent'],
        ],
        'admin' => ['dashboard' => ['Back office', 'Back office'], 'admin-reclamations' => ['Réclamations', 'Complaints'], 'admin-entreprises' => ['Entreprises', 'Companies']],
    ];

    /** Réponses intégrées : mots-clés => [français, anglais, pages proposées] */
    private const AIDE = [
        [['mot de passe', 'password', 'oublie', 'forgot'],
            'Sur la page de connexion, cliquez sur « Mot de passe oublié » et suivez les étapes.',
            'On the login page, click "Mot de passe oublié" (forgot password) and follow the steps.', ['mot-de-passe-oublie', 'parametres']],
        [['inscri', 'compte', 'sign up', 'register', 'account'],
            'Créez un compte en choisissant votre type : étudiant, client ou recruteur. Un administrateur peut devoir valider le compte avant la première connexion.',
            'Create an account and choose its type: student, client or recruiter. An administrator may have to approve it before your first login.', ['inscription', 'connexion', 'profil']],
        [['postul', 'candidat', 'apply', 'application'],
            "Pour postuler : ouvrez une mission, cliquez sur « Postuler », écrivez un message et proposez votre prix. Vous suivez ensuite la réponse dans « Mes candidatures ».",
            'To apply: open a mission, click "Postuler", write a message and suggest your price. You can then follow the answer in "My applications".', ['missions', 'mes-candidatures', 'candidatures-recues']],
        [['paie', 'payer', 'argent', 'facture', 'rembours', 'pay', 'invoice', 'refund', 'money'],
            "Le client paie la mission après avoir accepté un étudiant. Le montant reste bloqué, puis il est versé à l'étudiant quand le travail est livré et confirmé. La facture est disponible après le paiement.",
            'The client pays after accepting a student. The amount is held, then released to the student once the work is delivered and confirmed. An invoice is available after payment.', ['mes-paiements', 'mes-candidatures', 'reclamation-form']],
        [['publier', 'poster', 'deposer une mission', 'post a', 'publish'],
            'Remplissez le formulaire avec un titre clair, une description précise et, pour une mission, un budget, un délai et une ville. Plus le texte est précis, plus les réponses sont bonnes.',
            'Fill in the form with a clear title, a precise description and, for a mission, a budget, a deadline and a city. The clearer the text, the better the answers.', ['publier-mission', 'publier-offre']],
        [['portfolio', 'realisation', 'competence', 'project', 'skill'],
            'Ajoutez vos réalisations et reliez chacune à une compétence. Un portfolio rempli améliore les missions qui vous sont proposées.',
            'Add your projects and link each one to a skill. A complete portfolio improves the missions suggested to you.', ['portfolio', 'ajouter-realisation']],
        [['verif', 'carte etudiant', 'student card'],
            'Envoyez une photo de votre carte étudiante : elle est analysée automatiquement, puis validée. Un étudiant vérifié inspire plus confiance aux clients.',
            'Send a photo of your student card: it is analysed automatically, then approved. A verified student is more trusted by clients.', ['verification-etudiant']],
        [['reclam', 'probleme', 'litige', 'plainte', 'complain', 'problem', 'issue'],
            "Déposez une réclamation en choisissant le module et l'élément concerné. Un administrateur vous répondra et vous suivrez son traitement.",
            'File a complaint and choose the module and item concerned. An administrator will answer and you can follow its progress.', ['reclamation-form', 'mes-reclamations']],
        [['accessib', 'sombre', 'langue', 'taille du texte', 'dark', 'language', 'handicap'],
            "Dans Paramètres, vous pouvez changer le thème, la taille du texte, la langue, la devise et les options d'accessibilité.",
            'In Settings you can change the theme, text size, language, currency and accessibility options.', ['parametres']],
        [['entreprise', 'logo', 'company'],
            "Créez la fiche de votre entreprise. Vos offres deviennent visibles une fois l'entreprise vérifiée par un administrateur.",
            'Create your company page. Your job offers become visible once an administrator has verified the company.', ['mon-entreprise', 'publier-offre', 'offres']],
    ];

    /** Mots trop courants pour servir à une recherche */
    private const MOTS_VIDES = ['avec', 'pour', 'dans', 'des', 'les', 'une', 'est', 'que', 'qui', 'quoi', 'mon', 'mes', 'moi', 'cherche', 'chercher', 'trouve', 'trouver',
        'veux', 'voudrais', 'mission', 'missions', 'offre', 'offres', 'emploi', 'stage', 'stages', 'formation', 'formations', 'cours', 'travail', 'bonjour', 'salut', 'merci',
        'peux', 'peut', 'aide', 'aider', 'comment', 'quelles', 'quels', 'quelle', 'montre', 'montrer', 'voir', 'sont', 'suis', 'find', 'show', 'want', 'job', 'jobs', 'offer',
        'offers', 'course', 'courses', 'internship', 'the', 'and', 'for', 'with', 'have', 'please', 'some', 'help', 'how', 'can', 'you', 'near', 'sur', 'par', 'chez', 'internships'];

    /* ---------- Pages autorisées ---------- */

    /** La page existe-t-elle dans app/routes.php ? L'assistant ne propose jamais une page absente du site. */
    public static function pageExiste(string $page): bool
    {
        static $routes = null;
        $routes ??= require __DIR__ . '/../routes.php';
        return isset($routes[$page]);
    }

    /** @return array<string, string> page => libellé, pour ce rôle ('' = visiteur) */
    public static function pages(string $role): array
    {
        $groupes = $role === '' ? ['commun', 'visiteur'] : ['commun', 'membre', $role];
        $i = langue() === 'en' ? 1 : 0;
        $pages = [];
        foreach ($groupes as $g) {
            foreach (self::PAGES[$g] ?? [] as $page => $libelles) {
                if (self::pageExiste($page)) {
                    $pages[$page] = $libelles[$i];
                }
            }
        }
        return $pages;
    }

    public static function liens(array $voulues, string $role): array
    {
        $pages = self::pages($role);
        $liens = [];
        foreach ($voulues as $p) {
            if (isset($pages[$p])) {
                $liens[] = ['url' => 'index.php?page=' . $p, 'libelle' => $pages[$p]];
            }
        }
        return $liens;
    }

    /* ---------- Recherche dans la base ---------- */

    /** Texte en minuscules sans accents ni ponctuation */
    public static function simplifier(string $texte): string
    {
        $t = mb_strtolower($texte, 'UTF-8');
        $t = strtr($t, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', '’' => "'"]);
        return trim(preg_replace("/[^\\p{L}\\p{N}']+/u", ' ', $t) ?? '');
    }

    /** @return string[] mots utiles de la question (5 au plus) */
    private static function mots(string $texte): array
    {
        $mots = preg_split("/[\\s']+/u", self::simplifier($texte)) ?: [];
        $mots = array_filter($mots, fn(string $m): bool => mb_strlen($m) >= 3 && !in_array($m, self::MOTS_VIDES, true));
        return array_slice(array_values(array_unique($mots)), 0, 5);
    }

    /** Lignes dont une des colonnes contient un des mots, les plus pertinentes d'abord (requête préparée) */
    private static function chercher(string $select, string $where, array $colonnes, array $mots, string $ordre): array
    {
        $params = [];
        $points = [];
        foreach ($mots as $i => $mot) {
            $params["m$i"] = '%' . addcslashes($mot, '%_\\') . '%';
            $points[] = "(CONCAT_WS(' ', " . implode(', ', $colonnes) . ") LIKE :m$i)";
        }
        $score = $points ? implode(' + ', $points) : '1';
        try {
            $stmt = self::db()->prepare("SELECT * FROM ($select, $score AS pertinence $where) r WHERE pertinence > 0 ORDER BY pertinence DESC, $ordre LIMIT 4");
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Assistant Mahara : ' . $e->getMessage());
            return [];
        }
    }

    public static function missions(string $question): array
    {
        return self::chercher(
            'SELECT m.id_mission, m.titre, m.budget, m.delai_jours, m.ville, c.nom AS categorie, m.date_publication',
            "FROM mission m JOIN categorie c ON c.id_categorie = m.id_categorie WHERE m.statut = 'ouverte'",
            ['m.titre', 'm.description', 'm.ville', 'c.nom'], self::mots($question), 'date_publication DESC'
        );
    }

    public static function offres(string $question): array
    {
        $type = self::contient(self::simplifier($question), ['stage', 'internship']) ? " AND o.type_offre = 'stage'" : '';
        return self::chercher(
            'SELECT o.id_offre, o.titre, o.type_offre, o.ville, o.salaire, e.nom AS entreprise, o.date_publication',
            "FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
             WHERE e.statut = 'verifiee' AND (o.date_limite IS NULL OR o.date_limite >= CURDATE())
               AND o.date_publication BETWEEN DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND CURDATE()" . $type,
            ['o.titre', 'o.description', 'o.ville', 'o.type_offre', 'e.nom'], self::mots($question), 'date_publication DESC'
        );
    }

    public static function formations(string $question): array
    {
        return self::chercher(
            'SELECT f.id_formation, f.titre, f.niveau, f.duree_heures, f.prix, c.nom AS categorie, f.date_creation',
            'FROM formation f JOIN categorie_formation c ON c.id_categorie_formation = f.id_categorie_formation WHERE 1 = 1',
            ['f.titre', 'f.description', 'c.nom', 'f.niveau'], self::mots($question), 'date_creation DESC'
        );
    }

    /** Situation du membre connecté, en quelques lignes (ses propres données seulement) */
    public static function situation(int $id, string $role): array
    {
        $compter = function (string $sql) use ($id): int {
            try {
                $stmt = self::db()->prepare($sql);
                $stmt->execute(['id' => $id]);
                return (int) $stmt->fetchColumn();
            } catch (PDOException) {
                return 0;
            }
        };
        $en = langue() === 'en';
        $l = [];
        if ($role === 'etudiant') {
            foreach (['en_attente' => ['candidature(s) en attente', 'pending application(s)'], 'acceptee' => ['candidature(s) acceptée(s)', 'accepted application(s)'],
                      'livree' => ['mission(s) livrée(s)', 'delivered mission(s)']] as $statut => $noms) {
                $l[] = $compter("SELECT COUNT(*) FROM candidature WHERE id_etudiant = :id AND statut = '$statut'") . ' ' . $noms[$en ? 1 : 0];
            }
        } elseif ($role === 'client') {
            $l[] = $compter("SELECT COUNT(*) FROM mission WHERE id_client = :id AND statut = 'ouverte'") . ($en ? ' open mission(s)' : ' mission(s) ouverte(s)');
            $l[] = $compter("SELECT COUNT(*) FROM candidature c JOIN mission m ON m.id_mission = c.id_mission WHERE m.id_client = :id AND c.statut = 'en_attente'")
                 . ($en ? ' application(s) to review' : ' candidature(s) à examiner');
            $l[] = $compter("SELECT COUNT(*) FROM candidature c JOIN mission m ON m.id_mission = c.id_mission LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                             WHERE m.id_client = :id AND c.statut = 'acceptee' AND p.id_paiement IS NULL") . ($en ? ' mission(s) to pay' : ' mission(s) à payer');
        } elseif ($role === 'recruteur') {
            $l[] = $compter('SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise WHERE e.id_recruteur = :id')
                 . ($en ? ' job offer(s) posted' : ' offre(s) publiée(s)');
        }
        return $l;
    }

    /** Compétences et réalisations de l'étudiant (pour le CV) */
    public static function portfolio(int $idEtudiant): array
    {
        $stmt = self::db()->prepare('SELECT r.titre, r.description, r.date_realisation, c.nom AS competence FROM realisation r
                                     JOIN competence c ON c.id_competence = r.id_competence WHERE r.id_etudiant = :id ORDER BY r.date_realisation DESC LIMIT 12');
        $stmt->execute(['id' => $idEtudiant]);
        return $stmt->fetchAll();
    }

    /* ---------- Réponses sans service IA ---------- */

    /** @return array{0: string, 1: array} texte et liens */
    public static function reponseIntegree(string $question, ?array $user): array
    {
        // Question en derja (lettres latines ou arabes) : réponse en derja
        $ecriture = Derja::ecriture($question);
        if ($ecriture !== null) {
            return Derja::reponse($question, $ecriture, $user);
        }
        $q    = ' ' . self::simplifier($question) . ' ';
        $en   = langue() === 'en';
        $role = $user['role'] ?? '';
        $a    = fn(array $mots): bool => self::contient($q, $mots);

        if ($a([' cv ', 'curriculum', 'resume '])) {
            return [$en ? 'Open the "My CV" tab: paste your CV and I will check it and show you what to improve.'
                        : "Ouvrez l'onglet « Mon CV » : collez votre CV, je l'analyse et je vous montre quoi améliorer.", []];
        }
        if ($user && $a(['ou en', 'ou j en', 'ma situation', 'resume moi', 'mes candidatures', 'my applications', 'my status', 'en attente', 'a faire'])) {
            $s = self::situation($user['id'], $role);
            if ($s) {
                return [($en ? 'Here is where you stand:' : 'Voici où vous en êtes :') . "\n- " . implode("\n- ", $s),
                    self::liens(['mes-candidatures', 'candidatures-recues', 'mes-paiements', 'mon-entreprise'], $role)];
            }
        }

        // Postes accessibles (module P3) : la page des offres a déjà le filtre
        if ($a(['accessib', 'handicap', 'disab'])) {
            return [$en ? 'The job offers page has a filter for accessible positions.' : 'La page des offres a un filtre « Postes accessibles », pour les personnes en situation de handicap.',
                [['url' => 'index.php?page=offres&accessible=1', 'libelle' => $en ? 'Accessible jobs' : 'Postes accessibles']]];
        }

        // Une procédure (« comment… ») passe avant une recherche
        $procedure = $a(['comment', 'how', 'pourquoi', 'why', 'c est quoi']);
        if (!$procedure) {
            $recherche = self::reponseRecherche($q, $question, $en, $role);
            if ($recherche) {
                return $recherche;
            }
        }
        foreach (self::AIDE as [$mots, $fr, $anglais, $pages]) {
            if ($a($mots) && array_filter($pages, self::pageExiste(...))) {   // sujet ignoré si aucune de ses pages n'existe
                return [$en ? $anglais : $fr, array_slice(self::liens($pages, $role), 0, 3)];
            }
        }
        $defauts = ['' => ['inscription', 'missions', 'formations'], 'etudiant' => ['missions', 'mes-candidatures', 'portfolio'],
            'client' => ['publier-mission', 'candidatures-recues', 'mes-paiements'], 'recruteur' => ['publier-offre', 'talents', 'mon-entreprise'], 'admin' => ['dashboard', 'admin-reclamations']];
        return [$en ? 'I can help you find a mission, a job offer or a course, follow your applications, understand payments and improve your CV. What do you need?'
                    : 'Je peux vous aider à trouver une mission, une offre ou une formation, suivre vos candidatures, comprendre les paiements et améliorer votre CV. De quoi avez-vous besoin ?',
            self::liens($defauts[$role] ?? $defauts[''], $role)];
    }

    private static function contient(string $q, array $mots): bool
    {
        foreach ($mots as $m) {
            if (str_contains($q, $m)) {
                return true;
            }
        }
        return false;
    }

    private static function reponseRecherche(string $q, string $question, bool $en, string $role): ?array
    {
        $types = [
            [['mission', 'freelance'], 'missions', $en ? 'open missions' : 'missions ouvertes'],
            [['stage', 'offre', 'emploi', 'job', 'internship', 'recrut'], 'offres', $en ? 'job offers' : 'offres'],
            [['formation', 'cours', 'apprendre', 'course', 'learn'], 'formations', $en ? 'courses' : 'formations'],
        ];
        foreach ($types as [$mots, $type, $nom]) {
            if (!self::contient($q, $mots) || self::contient($q, ['publier', 'poster', 'post a', 'publish'])) {
                continue;
            }
            $lignes = self::{$type}($question);
            $voir = self::liens([$type], $role);
            if (!$lignes) {
                return [$en ? "I found no $nom matching your request. Try other words, or browse the full list." : "Je n'ai rien trouvé dans les $nom pour cette demande. Essayez d'autres mots ou parcourez la liste.", $voir];
            }
            $liens = array_map(fn(array $r): array => self::lienElement($type, $r), $lignes);
            return [($en ? "Here are $nom from the site:" : "Voici des $nom du site :") . "\n- " . implode("\n- ", array_map(fn(array $r): string => self::ligne($type, $r), $lignes)),
                array_merge(array_slice($liens, 0, 3), $voir)];
        }
        return null;
    }

    public static function ligne(string $type, array $r): string
    {
        $tnd = fn($v): string => number_format((float) $v, 0, ',', ' ') . ' TND';
        return match ($type) {
            'missions'   => $r['titre'] . ' (' . $r['categorie'] . ', ' . ($r['ville'] ?: 'à distance') . ', ' . $tnd($r['budget']) . ', ' . (int) $r['delai_jours'] . ' j)',
            'offres'     => $r['titre'] . ' (' . $r['type_offre'] . ', ' . $r['entreprise'] . ($r['ville'] ? ', ' . $r['ville'] : '') . ($r['salaire'] !== null ? ', ' . $tnd($r['salaire']) : '') . ')',
            default      => $r['titre'] . ' (' . $r['categorie'] . ', ' . (int) $r['duree_heures'] . ' h, ' . ((float) $r['prix'] > 0 ? $tnd($r['prix']) : (langue() === 'en' ? 'free' : 'gratuite')) . ')',
        };
    }

    public static function lienElement(string $type, array $r): array
    {
        $url = match ($type) {
            'missions' => 'index.php?page=missions&q=' . rawurlencode($r['titre']),
            'offres'   => 'index.php?page=offre-detail&id=' . (int) $r['id_offre'],
            default    => 'index.php?page=formation-detail&id=' . (int) $r['id_formation'],
        };
        return ['url' => $url, 'libelle' => mb_strimwidth($r['titre'], 0, 42, '…', 'UTF-8')];
    }

    /* ---------- Analyse de CV sans service IA ---------- */

    /** Contrôles simples et expliqués : score sur 100 et conseils */
    public static function analyserCv(string $cv): string
    {
        $t = self::simplifier($cv);
        $en = langue() === 'en';
        $mots = count(preg_split('/\s+/u', trim($cv)) ?: []);
        $tel = preg_match('/(\+?216[\s.-]?)?\d{2}[\s.-]?\d{3}[\s.-]?\d{3}/', $cv);
        $regles = [
            [str_contains($cv, '@'), 10, 'Ajoutez votre adresse email.', 'Add your email address.'],
            [(bool) $tel, 10, 'Ajoutez votre numéro de téléphone.', 'Add your phone number.'],
            [self::contient($t, ['formation', 'etudes', 'diplome', 'licence', 'esprit', 'education', 'degree']), 15, 'Ajoutez une partie « Formation » (école, diplôme, années).', 'Add an "Education" section (school, degree, years).'],
            [self::contient($t, ['competence', 'skills', 'logiciels', 'outils']), 15, 'Ajoutez une partie « Compétences » avec 5 à 8 compétences précises.', 'Add a "Skills" section with 5 to 8 specific skills.'],
            [self::contient($t, ['experience', 'stage', 'projet', 'mission', 'realisation', 'internship', 'project']), 15, 'Ajoutez vos expériences ou projets, même scolaires.', 'Add your experience or projects, even from school.'],
            [self::contient($t, ['langue', 'anglais', 'francais', 'arabe', 'language', 'english', 'french', 'arabic']), 10, 'Indiquez vos langues et votre niveau.', 'List your languages and levels.'],
            [preg_match('/\b\d+\s?(%|clients?|pages?|mois|heures?|personnes?|projets?|months?|hours?|people|projects?|publications?)/iu', $cv) === 1, 10, 'Donnez des chiffres vrais (ex : « site de 4 pages livré en 15 jours »).', 'Give true figures (e.g. "4-page website delivered in 15 days").'],
            [self::contient($t, ['cree', 'developpe', 'realise', 'gere', 'concu', 'organise', 'created', 'developed', 'managed', 'designed', 'built']), 10, "Commencez vos lignes par un verbe d'action : créé, développé, géré, conçu.", 'Start lines with action verbs: created, developed, managed, designed.'],
            [$mots >= 80 && $mots <= 600, 5, $mots < 80 ? 'Votre CV est trop court : détaillez vos projets.' : 'Votre CV est long : gardez une page.', $mots < 80 ? 'Your CV is too short: describe your projects.' : 'Your CV is long: keep it to one page.'],
        ];
        $score = 0;
        $conseils = [];
        foreach ($regles as [$ok, $points, $fr, $anglais]) {
            $ok ? $score += $points : $conseils[] = $en ? $anglais : $fr;
        }
        $texte = ($en ? "**CV check: $score/100**\n" : "**Analyse du CV : $score/100**\n");
        if (!$conseils) {
            return $texte . ($en ? 'The essentials are there. Adapt the title and skills to each offer before you send it.' : "L'essentiel est là. Adaptez le titre et les compétences à chaque offre avant de l'envoyer.");
        }
        return $texte . ($en ? "What to improve:\n- " : "À améliorer :\n- ") . implode("\n- ", $conseils);
    }

    /** Brouillon de CV écrit avec le profil et le portfolio du membre */
    public static function brouillonCv(array $user): string
    {
        $en = langue() === 'en';
        $lignes = [trim($user['prenom'] . ' ' . $user['nom']), $user['email'] . ($en ? ' | Phone: ' : ' | Téléphone : ') . '...', ''];
        $p = self::portfolio($user['id']);
        array_push($lignes, $en ? 'EDUCATION' : 'FORMATION', '...', '', $en ? 'SKILLS' : 'COMPÉTENCES');
        foreach (array_unique(array_column($p, 'competence')) ?: ['...'] as $c) {
            $lignes[] = '- ' . $c;
        }
        array_push($lignes, '', $en ? 'PROJECTS' : 'PROJETS ET RÉALISATIONS');
        foreach ($p as $r) {
            $lignes[] = '- ' . $r['titre'] . ($r['date_realisation'] ? ' (' . date('m/Y', strtotime($r['date_realisation'])) . ')' : '') . ($r['description'] ? ' : ' . $r['description'] : '');
        }
        if (!$p) {
            $lignes[] = '- ...';
        }
        array_push($lignes, '', $en ? 'LANGUAGES' : 'LANGUES', '...');
        return implode("\n", $lignes);
    }
}
