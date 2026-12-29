<?php

namespace App\Models;

/**
 * Métier avancé · Assistant Mahara en derja (tunisien).
 *  1. ecriture()     reconnaît la derja, en lettres latines (« n7eb stage ») ou arabes (« نحب ستاج ») ;
 *  2. versFrancais() remplace les mots connus par leur mot-clé français, pour chercher dans la base ;
 *  3. reponse()      choisit le sujet et répond en derja, dans la même écriture que la question.
 * Aucun service extérieur : un dictionnaire et des réponses écrites ici. Pour apprendre un mot
 * à l'assistant, il suffit de l'ajouter dans DICO.
 */
class Derja
{
    /** Mot-clé français => façons de l'écrire en derja (latin et arabe) */
    private const DICO = [
        'comment'     => ['kifeh', 'kifech', 'kifach', 'kifah', 'kifesh', 'كيفاش', 'كيفاه'],
        'pourquoi'    => ['3lech', '3lach', '3leh', '3lesh', 'علاش'],
        'stage'       => ['staj', 'stag', 'stajet', 'ستاج', 'تربص', 'تربصات'],
        'offre'       => ['5edma', 'khedma', 'khidma', 'khdma', '5dma', '5idma', 'cho8l', 'choghl', 'chghol', 'wdhifa', 'wadhifa', 'offret', 'خدمه', 'شغل', 'وظيفه', 'عرض', 'عروض'],
        'mission'     => ['mouhema', 'mohemma', 'missionet', 'مهمه', 'مهمات', 'مهام', 'ميسيون'],
        'formation'   => ['takwin', 'tekwin', '9raya', 'nat3allem', 'nt3allem', 'net3alem', 'dawra', 'formationet', 'تكوين', 'قرايه', 'نتعلم', 'دوره', 'دورات', 'فورماسيون'],
        'paiement'    => ['flous', 'flousi', 'floussi', 'khlas', '5las', '5lass', 'nkhalles', 'n5alles', 'nkhales', 'ykhalles', 'y5alles', 'nekhles', 'ne5les', 'فلوس', 'فلوسي', 'خلاص', 'نخلص', 'يخلص', 'فاتوره'],
        'probleme'    => ['mochkla', 'mochkel', 'mouchkla', 'mouchkel', 'moshkla', 'mochkol', 'machakel', 'nechki', 'chakwa', 'مشكله', 'مشكل', 'مشاكل', 'نشكي', 'شكوي', 'شكايه'],
        'entreprise'  => ['charika', 'cherka', 'cherika', 'chrika', 'charikti', 'cherikti', 'شركه', 'شركتي'],
        'compte'      => ['7sab', '7seb', '7sebi', 'nsajel', 'nsajjel', 'nsajal', 'tasjil', 'حساب', 'حسابي', 'كونت', 'نسجل', 'تسجيل'],
        'motdepasse'  => ['modpass', 'motdepass', 'mdp', 'password', 'السر', 'باسوورد'],
        'postuler'    => ['n9addem', 'n9adem', 'n9adam', 'npostuli', 'npostili', 'postuli', 'postulit', 'نقدم', 'نترشح', 'نبوستولي'],
        'publier'     => ['nanchar', 'nancher', 'nanchor', 'nonchor', 'nenchor', 'npubli', 'npublii', 'npubliyi', 'ننشر', 'نحط'],
        'verifier'    => ['nverifi', 'nverifii', 'nthabet', 'نثبت', 'توثيق'],
        'carte'       => ['karta', 'bita9a', 'بطاقه', 'كارته'],
        'candidature' => ['candidaturet', 'candidaturati', 'مطلب', 'مطالبي', 'ترشح', 'ترشحاتي'],
        'cv'          => ['sivi', 'سيفي', 'سيره'],
        'accessible'  => ['mou3a9', 'mo3a9', 'mou3a9in', 'mo3a9in', 'i3a9a', 'e3a9a', 'معاق', 'معاقين', 'اعاقه'],
        'portfolio'   => ['بورتفوليو'],
        // Métiers et villes : mots cherchés dans les titres, les descriptions et les villes
        'web'         => ['ويب'],
        'site'        => ['مواقع', 'موقع'],
        'design'      => ['tasmim', 'ديزاين', 'تصميم'],
        'develop'     => ['barmja', 'barmaja', 'برمجه'],
        'traduction'  => ['tarjma', 'tarjama', 'ترجمه'],
        'tunis'       => ['tounes', 'tounis', 'تونس'],
        'sfax'        => ['sfa9es', 'sfa9s', 'صفاقس'],
        'sousse'      => ['soussa', 'سوسه'],
        'bizerte'     => ['banzart', 'benzart', 'بنزرت'],
        'nabeul'      => ['nabel', 'نابل'],
        'monastir'    => ['mestir', 'المنستير', 'منستير'],
        'kairouan'    => ['9irwen', '9ayrawen', '9irawan', 'القيروان', 'قيروان'],
        'ariana'      => ['aryana', 'اريانه'],
        'gabes'       => ['9abes', 'قابس'],
        'gafsa'       => ['9afsa', 'قفصه'],
        'mahdia'      => ['mehdia', 'المهديه', 'مهديه'],
        'djerba'      => ['jerba', 'جربه'],
    ];

    /** Mots de liaison de la derja : ils aident à la reconnaître et ne servent pas à la recherche */
    private const LIAISON = [
        'n7eb', 'n7ebb', 't7eb', 'y7eb', '7ab', '7abit', '7achti', 'nlawej', 'nlawwej', 'lawej', 'lawwej', 'nal9a', 'nel9a', 'l9it', 'lgit', 'tal9ali',
        'chnowa', 'chnoua', 'chneya', 'chnia', 'chniya', 'chnouma', 'chkoun', 'wa9tech', '9addeh', '9adeh', '9adech', 'winou', 'winhom', 'winha', 'wini',
        '3andi', '3andek', '3andkom', '3andou', 'fama', 'famma', 'femma', 'thamma', 'barcha', 'barsha', 'chwaya', 'chwaia', 'mte3i', 'mta3i', 'mte3ek', 'mta3', 'mte3',
        'najem', 'najjem', 'tnajem', 'tnajjem', 'nnajem', 'njem', 'na3mel', 'n3mel', 'ta3mel', 'ya3mel', '3malt', 'nchouf', 'warrini', 'warini', 'a3tini', '3tini', 'aatini',
        '3aweni', '3awenni', 't3aweni', 't3awenni', 'n3awed', 'nsit', 'nesit', 'behi', 'behya', 'mouch', 'mich', 'mech', 'manich', 'ma3andich', 'mafamech', 'mafammech',
        'kifach', 'kima', '7aja', '7ajet', 'taw', 'tawa', 'lyoum', 'bech', 'besh', 'hedha', 'hedhi', 'hedhom', 'ya3ni', 'ya3tik', 'sa7a', 'ye5dem', 'yekhdem', 'te5dem', 'tekhdem',
        'ne5dem', 'nekhdem', 'wselt', 'woslet', 'wosslet', 'wselet', 'lahne', 'lahna', 'ta3ref', 'na3ref', 'nefhem', 'tfahemni', 'fahemni', 'ma3neha', 'yezzi', 'brabi', 'rabi',
    ];

    /** Mots courts ou ambigus (ils existent dans d'autres langues) : un seul ne suffit pas */
    private const FAIBLES = ['fi', 'fel', 'win', 'ena', 'w', 'wala', 'walla', 'ya', '3la', '3al', 'lel', 'bel', 'ama', 'hak', 'inti', 'enti', 'salam', 'slm', 'slt', 'ahla', 'win', 'elli', 'eli', 'bch', 'tab'];

    /** Salutations et remerciements */
    private const SALUTS  = ['3aslema', 'aslema', '3asslema', '3slema', 'sba7', 'sbe7', 'ahla', 'salam', 'slm', 'labes', 'عسلامه', 'سلام', 'اهلا', 'مرحبا', 'لاباس', 'صباح', 'مساء'];
    private const MERCIS  = ['3aychek', '3aychk', 'y3aychek', 'aychek', 'ya3tik', 'barakallahou', 'chokran', 'choukran', 'عيشك', 'يعيشك', 'شكرا', 'يعطيك'];

    /** Mots français et anglais qui montrent que la phrase n'est pas en derja (« aslema, je cherche un stage ») */
    private const AUTRES = ['je', 'j', 'cherche', 'comment', 'un', 'une', 'les', 'des', 'du', 'est', 'sont', 'suis', 'veux', 'voudrais', 'vous', 'nous', 'quelles', 'quels', 'avec', 'pour', 'dans',
        'i', 'the', 'want', 'how', 'my', 'is', 'are', 'you', 'looking', 'for', 'with'];

    /** Réponses : sujet => [lettres latines, lettres arabes, pages proposées] */
    private const REPONSES = [
        'salut' => [
            "3aslema ! Ena l'assistant mta3 Mahara. Najem n3awnek tal9a mission, offre walla formation, tfhem kifeh ye5dem el paiement, walla t7assen el CV mte3ek. Chnowa t7eb ta3mel ?",
            'عسلامة! أنا المساعد متاع مهارة. نجم نعاونك تلقى مهمة، عرض خدمة ولا تكوين، تفهم كيفاش يخدم الخلاص، ولا تحسّن السيفي متاعك. شنوة تحب تعمل؟', null],
        'merci' => ['Marhba bik ! Ken t7eb 7aja o5ra, ena lahne.', 'مرحبا بيك! كان تحب حاجة أخرى، أنا لهنا.', []],
        'defaut' => [
            "Ma fhemtekch mli7. Najem n3awnek fi : missions, offres (stage w 5edma), formations, candidatures, paiement, CV w réclamations. Ekteb mathalan : « nlawej 3la stage fi Sfax ».",
            'ما فهمتكش مليح. نجم نعاونك في: المهمات، عروض الخدمة والستاج، التكوين، الترشحات، الخلاص، السيفي والشكاوي. اكتب مثلا: «نلوّج على ستاج في صفاقس».', null],
        'cv' => [
            "7ell l'onglet « Mon CV », 7ott fih el texte mta3 el CV mte3ek, w ena nchoufou w n9ollek chnowa lezem yet7assen.",
            'حلّ «Mon CV»، حطّ فيها النص متاع السيفي متاعك، وأنا نشوفو ونقلّك شنوة لازم يتحسّن.', []],
        'motdepasse' => [
            "Fi page mta3 connexion, enzel 3la « Mot de passe oublié » w tabba3 les étapes.",
            'في صفحة الدخول، انزل على «Mot de passe oublié» وتبّع المراحل.', ['mot-de-passe-oublie', 'parametres']],
        'compte' => [
            "A3mel compte w e5tar chnowa enti : étudiant, client walla recruteur. Ynajem administrateur lezem yvalidi el compte 9bal awel connexion.",
            'اعمل حساب واختار شنوة إنت: طالب، حريف ولا مشغّل. ينجم يلزم المسؤول يقبل الحساب قبل أول دخول.', ['inscription', 'connexion', 'profil']],
        'postuler' => [
            "Bech t9addem 3la mission : 7ell el mission, enzel 3la « Postuler », ekteb message w 9oul el soum mte3ek. Ba3d tabba3 el réponse fi « Mes candidatures ». Lel offres mta3 stage walla 5edma : 7ell l'offre w eb3ath el CV mte3ek bel email lel recruteur.",
            'باش تقدّم على مهمة: حلّ المهمة، انزل على «Postuler»، اكتب رسالة وقول السوم متاعك. بعد تبّع الإجابة في «Mes candidatures». لعروض الستاج ولا الخدمة: حلّ العرض وابعث السيفي متاعك بالإيميل للمشغّل.',
            ['missions', 'offres', 'mes-candidatures', 'candidatures-recues']],
        'paiement' => [
            "El client y5alles el mission ba3d ma ya9bel étudiant. El flous yo93dou bloqués, w yemchiw lel étudiant ki el 5edma tetsallem w tetconfirma. El facture tal9aha ba3d el paiement.",
            'الحريف يخلّص المهمة بعد ما يقبل طالب. الفلوس يقعدو محجوزين، ويمشيو للطالب كي الخدمة تتسلّم وتتأكّد. الفاتورة تلقاها بعد الخلاص.', ['mes-paiements', 'mes-candidatures', 'reclamation-form']],
        'publier' => [
            "3ammer el formulaire : titre wadhe7 w description mfassla. Lel mission zid el budget, el délai w el ville. Kol ma tfasser akther, kol ma tjik réponses a7sen.",
            'عمّر الفورميلار: عنوان واضح ووصف مفصّل. للمهمة زيد الميزانية، المدّة والبلاصة. كل ما تفسّر أكثر، كل ما تجيك إجابات أحسن.', ['publier-mission', 'publier-offre']],
        'portfolio' => [
            "Zid les réalisations mte3ek w orbot kol wa7da b compétence. Portfolio m3ammer y5alli les missions elli no9tor7ouhom 3lik a7sen.",
            'زيد الأعمال متاعك واربط كل واحد بكفاءة. بورتفوليو معمّر يخلّي المهمات اللي نقترحوهم عليك أحسن.', ['portfolio', 'ajouter-realisation']],
        'verifier' => [
            "Eb3ath taswira mta3 el carte étudiant mte3ek : tet7allel automatiquement w ba3d tetvalida. El client ythi9 akther fi étudiant vérifié.",
            'ابعث تصويرة متاع بطاقة الطالب متاعك: تتحلّل أوتوماتيك وبعد تتقبل. الحريف يثيق أكثر في طالب موثّق.', ['verification-etudiant']],
        'probleme' => [
            "A3mel réclamation : e5tar el module w el 7aja elli fiha el mochkla. Administrateur yjewbek, w tnajem ttabba3ha.",
            'اعمل شكوى: اختار القسم والحاجة اللي فيها المشكلة. المسؤول يجاوبك، وتنجم تتبّعها.', ['reclamation-form', 'mes-reclamations']],
        'accessible' => [
            "Fi « Paramètres » tnajem tbaddel el thème, kobr el ktiba, el lo8a w les options d'accessibilité. W fi page les offres, famma filtre « Postes accessibles ».",
            'في «Paramètres» تنجم تبدّل الألوان، كبر الكتيبة، اللغة وخيارات الوصول. وفي صفحة العروض، فمّا فلتر «Postes accessibles».', ['parametres', 'offres']],
        'entreprise' => [
            "3ammer el fiche mta3 el charika mte3ek fi « Mon entreprise ». Les offres mte3ek ybenou lel étudiants ki tkoun el charika vérifiée.",
            'عمّر الفيش متاع الشركة متاعك في «Mon entreprise». العروض متاعك يبانو للطلبة كي تكون الشركة موثّقة.', ['mon-entreprise', 'publier-offre', 'offres']],
    ];

    /** Phrases des recherches : [lettres latines, lettres arabes] */
    private const PHRASES = [
        'trouve'    => ['Hedhom %s elli l9ithom fel site :', 'هاذم %s اللي لقيتهم في السيت:'],
        'proche'    => ["Ma l9itech 7aja kima t7eb bedhabt, ama hedhom %s el mawjoudin tawa :", 'ما لقيتش حاجة كيما تحب بالضبط، أما هاذم %s الموجودين توّا:'],
        'rien'      => ['Ma famma 7atta 7aja fi %s tawa. Arja3 ba3d chwaya.', 'ما فمّا حتى حاجة في %s توّا. ارجع بعد شوية.'],
        'situation' => ['Hedhi el situation mte3ek tawa :', 'هاذي الوضعية متاعك توّا:'],
        'accessibles' => ["Ey, najem nwarrik les offres accessibles lel mou3a9in. Enzel 3la el bouton bech tchoufhom.", 'إي، نجم نوريك العروض المناسبة لذوي الإعاقة. انزل على البوطونة باش تشوفهم.'],
        'missions'  => ['les missions', 'المهمات'],
        'offres'    => ['les offres', 'العروض'],
        'formations' => ['les formations', 'الدورات'],
    ];

    private static ?array $index = null;

    /* ---------- 1. Reconnaître la derja ---------- */

    /** 'arabe', 'latin', ou null si la question n'est pas en derja */
    public static function ecriture(string $question): ?string
    {
        if (preg_match('/\p{Arabic}/u', $question)) {
            return 'arabe';
        }
        $score  = 0;
        $autres = 0;
        foreach (self::decouper($question) as $mot) {
            if (in_array($mot, self::AUTRES, true)) {
                $autres++;
                continue;
            }
            $score += self::index()[self::cle($mot)]['poids'] ?? 0;
        }
        return $score >= 2 && $score > $autres ? 'latin' : null;
    }

    /** @return string[] mots en minuscules, sans accents, voyelles arabes ni ponctuation */
    private static function decouper(string $texte): array
    {
        $texte = preg_replace('/[\p{Mn}\x{0640}]+/u', '', $texte) ?? $texte;          // تَكوين -> تكوين
        $texte = strtr($texte, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ڨ' => 'ق']);
        return preg_split("/[\\s']+/u", Assistant::simplifier($texte), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** Une seule clé pour toutes les façons d'écrire : « n7eb » = « nheb », « 5edma » = « khedma », « famma » = « fama » */
    private static function cle(string $mot): string
    {
        if (preg_match('/[a-z]/', $mot)) {
            $mot = strtr($mot, ['7' => 'h', '9' => 'k', 'q' => 'k', '5' => 'kh', '3' => 'a', '8' => 'gh', '2' => '']);
            return preg_replace('/(.)\1+/u', '$1', $mot) ?? $mot;
        }
        return $mot;
    }

    /** @return array<string, array{fr: string, poids: int}> clé => mot-clé français ('' = mot de liaison) */
    private static function index(): array
    {
        if (self::$index === null) {
            self::$index = [];
            foreach ([[self::FAIBLES, 1], [self::LIAISON, 2], [self::MERCIS, 2], [self::SALUTS, 2]] as [$mots, $poids]) {
                foreach ($mots as $m) {
                    self::$index[self::cle($m)] ??= ['fr' => '', 'poids' => $poids];
                }
            }
            foreach (self::DICO as $fr => $mots) {
                // Un nom de ville ou de métier peut se trouver dans une phrase française : il compte peu
                $poids = in_array($fr, ['stage', 'motdepasse', 'cv', 'carte', 'tunis', 'sfax', 'sousse', 'bizerte', 'nabeul', 'monastir', 'kairouan', 'ariana', 'gabes', 'gafsa', 'mahdia', 'djerba'], true) ? 0 : 2;
                foreach ($mots as $m) {
                    self::$index[self::cle($m)] = ['fr' => $fr, 'poids' => $poids];
                }
            }
        }
        return self::$index;
    }

    /* ---------- 2. Traduire les mots-clés ---------- */

    /** « nlawej 3la staj fi sfa9es » -> « stage sfax » */
    public static function versFrancais(string $question): string
    {
        $mots = [];
        foreach (self::decouper($question) as $mot) {
            $connu = self::index()[self::cle($mot)] ?? null;
            if ($connu === null && preg_match('/^\p{Arabic}/u', $mot)) {
                // Préfixes collés : و (et), ب (avec), ل (pour), ف (dans), ال (le) : « والخدمة » -> « خدمة »
                $sans  = preg_replace('/^(?:[وبف]?ال|لل|[وبلف])(?=\p{Arabic}{3,})/u', '', $mot) ?? $mot;
                $connu = self::index()[$sans] ?? ['fr' => ''];            // mot arabe inconnu : inutile pour la recherche
            }
            $mots[] = $connu === null ? $mot : $connu['fr'];              // mot inconnu en lettres latines : gardé (« react »)
        }
        return trim(preg_replace('/\s+/', ' ', implode(' ', $mots)) ?? '');
    }

    /* ---------- 3. Répondre ---------- */

    /** @return array{0: string, 1: array} texte et liens */
    public static function reponse(string $question, string $ecriture, ?array $user): array
    {
        $i    = $ecriture === 'arabe' ? 1 : 0;
        $role = $user['role'] ?? '';
        $fr   = self::versFrancais($question);
        $q    = ' ' . $fr . ' ';
        $brut = ' ' . implode(' ', self::decouper($question)) . ' ';
        $a    = function (string ...$mots) use ($q): bool {
            foreach ($mots as $m) {
                if (str_contains($q, ' ' . $m)) {
                    return true;
                }
            }
            return false;
        };
        $type = match (true) {
            $a('stage', 'offre', 'emploi', 'job')  => 'offres',
            $a('mission', 'freelance')             => 'missions',
            $a('formation', 'cours')               => 'formations',
            default                                => null,
        };

        // Sujets précis d'abord : « n9addem 3la mission » demande une explication, pas une liste
        if ($a('cv ')) {
            return self::texte('cv', $i, $role);
        }
        if ($a('motdepasse', 'mot de pas')) {
            return self::texte('motdepasse', $i, $role);
        }
        if ($user && ($a('candidature') || preg_match('/ (win (wsel|wosl|wossl)\w*|وين (وصل|وصلت)\p{L}*) /u', $brut))) {
            $s = Assistant::situation($user['id'], $role);
            if ($s) {
                return [self::PHRASES['situation'][$i] . "\n- " . implode("\n- ", $s),
                    Assistant::liens(['mes-candidatures', 'candidatures-recues', 'mes-paiements', 'mon-entreprise'], $role)];
            }
        }
        foreach (['publier' => ['publier'], 'postuler' => ['postul', 'candidature'], 'probleme' => ['probleme', 'reclam']] as $sujet => $mots) {
            if ($a(...$mots)) {
                return self::texte($sujet, $i, $role);
            }
        }

        // Postes accessibles : la page des offres a déjà le filtre
        if ($type === 'offres' && $a('accessib', 'handicap')) {
            return [self::PHRASES['accessibles'][$i], [['url' => 'index.php?page=offres&accessible=1', 'libelle' => 'Postes accessibles']]];
        }

        // Une recherche, sauf si la question commence par « kifeh » ou « 3lech »
        if ($type !== null && !$a('comment', 'pourquoi')) {
            return self::rechercher($type, $fr, $i, $role);
        }
        $sujets = ['paiement' => ['paie', 'facture', 'rembours'], 'verifier' => ['verif', 'carte'], 'entreprise' => ['entreprise', 'logo'],
            'compte' => ['compte', 'inscri'], 'portfolio' => ['portfolio', 'realisation', 'competence'], 'accessible' => ['accessib', 'handicap']];
        // « Kifeh nverifi el charika » : l'entreprise passe avant la carte étudiante
        if ($a('entreprise')) {
            return self::texte('entreprise', $i, $role);
        }
        foreach ($sujets as $sujet => $mots) {
            if ($a(...$mots)) {
                return self::texte($sujet, $i, $role);
            }
        }
        if ($type !== null) {
            return self::rechercher($type, $fr, $i, $role);
        }
        $cles = array_map(self::cle(...), self::decouper($question));
        if (array_intersect($cles, array_map(self::cle(...), self::MERCIS))) {
            return self::texte('merci', $i, $role);
        }
        if (array_intersect($cles, array_map(self::cle(...), self::SALUTS)) || str_contains($brut, 'mahara') || str_contains($brut, 'مهاره')) {
            return self::texte('salut', $i, $role);
        }
        return self::texte('defaut', $i, $role);
    }

    private static function texte(string $sujet, int $i, string $role): array
    {
        // Le texte cite une page précise : si elle n'existe pas sur le site, on répond autrement
        if ($sujet === 'accessible' && !Assistant::pageExiste('parametres')) {
            return [self::PHRASES['accessibles'][$i], [['url' => 'index.php?page=offres&accessible=1', 'libelle' => 'Postes accessibles']]];
        }
        $requise = ['motdepasse' => 'mot-de-passe-oublie', 'verifier' => 'verification-etudiant'][$sujet] ?? null;
        if ($requise !== null && !Assistant::pageExiste($requise)) {
            $sujet = 'defaut';
        }
        $pages = self::REPONSES[$sujet][2] ?? match ($role) {
            'etudiant'  => ['missions', 'offres', 'mes-candidatures'],
            'client'    => ['publier-mission', 'candidatures-recues', 'mes-paiements'],
            'recruteur' => ['publier-offre', 'talents', 'mon-entreprise'],
            'admin'     => ['dashboard', 'admin-reclamations'],
            default     => ['inscription', 'missions', 'formations'],
        };
        return [self::REPONSES[$sujet][$i], array_slice(Assistant::liens($pages, $role), 0, 3)];
    }

    /** Cherche dans la base ; si rien ne correspond, montre les derniers éléments en le disant */
    private static function rechercher(string $type, string $fr, int $i, string $role): array
    {
        $nom    = self::PHRASES[$type][$i];
        $voir   = Assistant::liens([$type], $role);
        $phrase = 'trouve';
        $lignes = Assistant::{$type}($fr);
        if (!$lignes) {
            $phrase = 'proche';
            $lignes = Assistant::{$type}(str_contains($fr, 'stage') ? 'stage' : '');   // un stage reste un stage
        }
        if (!$lignes) {
            return [sprintf(self::PHRASES['rien'][$i], $nom), $voir];
        }
        return [sprintf(self::PHRASES[$phrase][$i], $nom) . "\n- " . implode("\n- ", array_map(fn(array $r): string => Assistant::ligne($type, $r), $lignes)),
            array_merge(array_slice(array_map(fn(array $r): array => Assistant::lienElement($type, $r), $lignes), 0, 3), $voir)];
    }
}
