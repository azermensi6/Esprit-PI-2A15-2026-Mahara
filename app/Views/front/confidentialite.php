<?php
/**
 * Vue : politique de confidentialité (index.php?page=confidentialite), page publique.
 * Reçoit : $serviceIA (nom du serveur d'IA si l'assistant en utilise un, sinon null), $emails (bool : envoi d'emails configuré)
 * À METTRE À JOUR dès que le site enregistre une nouvelle donnée ou appelle un nouveau service.
 */
$pageTitle   = 'Mahara | Confidentialité et cookies';
$currentPage = 'confidentialite';

$sommaire = [
    'responsable' => 'Qui est responsable',
    'donnees'     => 'Vos données',
    'services'    => 'Services extérieurs',
    'cookies'     => 'Cookies',
    'durees'      => 'Durée de conservation',
    'droits'      => 'Vos droits',
];

// [donnée, pourquoi, qui la voit]
$donnees = [
    ['Compte', 'Nom, prénom, email, téléphone (facultatif), ville et type de compte. Le mot de passe est haché : personne ne peut le lire.', 'Vous et les administrateurs. Votre nom et votre ville sont aussi visibles des autres membres ; l\'email d\'un recruteur apparaît sur ses offres.'],
    ['Photo de profil', 'Facultative. Elle remplace vos initiales.', 'Les membres, sur les pages où votre nom apparaît.'],
    ['Portfolio et avis', 'Montrer vos réalisations, vos notes et vos certificats.', 'Les membres. Si vous cochez « Afficher sur la page d\'accueil », l\'image, le titre et la compétence sont visibles de tous, sans votre nom. Un certificat peut être vérifié par toute personne qui a son code.'],
    ['Carte étudiante', 'Prouver que vous êtes étudiant. Votre navigateur lit la carte, puis envoie la photo et le texte lu à Mahara.', 'Vous et les administrateurs.'],
    ['Missions', 'Titre, description, prix et ville servent à trouver un étudiant.', 'Tout le monde. L\'adresse exacte est réservée à l\'étudiant accepté ; les autres voient une zone d\'environ 1 km.'],
    ['Candidatures, messages, livraisons', 'Permettre au client et à l\'étudiant de travailler ensemble.', 'Le client et l\'étudiant concernés, et les administrateurs en cas de réclamation.'],
    ['Paiements et factures', 'Montant, mode de paiement, commission et facture. Mahara ne demande et n\'enregistre aucun numéro de carte bancaire.', 'Le client, l\'étudiant payé et les administrateurs.'],
    ['Empreinte du visage', 'Facultative, avec votre accord, pour vous connecter avec Face ID. Mahara reçoit 128 nombres, jamais la photo ni la vidéo.', 'Personne : elle sert seulement à la comparaison automatique.'],
    ['Sécurité', 'Adresse IP et email des connexions ratées, adresse IP des codes de paiement, pour bloquer les tentatives de fraude.', 'Les administrateurs.'],
];

// [nom, rôle, durée]
$cookies = [
    ['PHPSESSID', 'Vous garder connecté et protéger les formulaires.', 'Jusqu\'à la fermeture du navigateur. La connexion expire après 30 minutes sans activité.'],
    ['mahara_cookies', 'Retenir votre choix sur les cookies.', '6 mois'],
    ['mahara_lang', 'Retenir la langue, seulement si vous la changez.', '1 an'],
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Confidentialité</li></ol>
            <h1>Confidentialité et cookies</h1>
            <p>Mahara n'affiche pas de publicité, ne vend pas vos données et ne mesure pas votre navigation.</p>
        </div>
    </section>

    <section class="section">
        <div class="container confid">
            <nav class="confid-sommaire" aria-label="Sommaire">
                <ol>
<?php foreach ($sommaire as $id => $titre): ?>
                    <li><a href="#<?= $id ?>"><?= e($titre) ?></a></li>
<?php endforeach; ?>
                </ol>
            </nav>

            <div class="confid-texte">
                <section id="responsable">
                    <h2><?= $sommaire['responsable'] ?></h2>
                    <p>Mahara est un projet étudiant réalisé à Esprit (Ariana, Tunisie). L'équipe du projet décide pourquoi et comment vos données sont utilisées. Pour toute question : <a href="mailto:contact@mahara.tn">contact@mahara.tn</a>.</p>
                </section>

                <section id="donnees">
                    <h2><?= $sommaire['donnees'] ?></h2>
                    <p>Voici ce que Mahara enregistre, selon ce que vous utilisez.</p>
                    <table class="confid-tableau">
                        <thead><tr><th scope="col">Donnée</th><th scope="col">Pourquoi</th><th scope="col">Qui la voit</th></tr></thead>
                        <tbody>
<?php foreach ($donnees as [$nom, $pourquoi, $qui]): ?>
                            <tr><th scope="row"><?= e($nom) ?></th><td data-titre="Pourquoi"><?= e($pourquoi) ?></td><td data-titre="Qui la voit"><?= e($qui) ?></td></tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                    <p>Le bouton « Ma position » calcule la distance dans votre navigateur. Mahara n'enregistre pas votre position, sauf si vous la choisissez comme lieu d'une mission que vous publiez.</p>
                </section>

                <section id="services">
                    <h2><?= $sommaire['services'] ?></h2>
                    <p>Certaines fonctions passent par une autre entreprise, qui reçoit alors au moins votre adresse IP.</p>
                    <ul>
                        <li><strong>Google Fonts</strong> fournit les polices du site, sur toutes les pages.</li>
                        <li><strong>Google Maps</strong> affiche le lieu des missions, seulement si vous l'acceptez. Google peut alors déposer ses propres cookies, selon <a href="https://policies.google.com/privacy?hl=fr" target="_blank" rel="noopener noreferrer">ses règles</a>. Le bouton « Itinéraire » ouvre Google Maps avec le lieu de la mission et, si vous l'avez affichée, votre position.</li>
                        <li><strong>jsDelivr</strong> fournit le programme de reconnaissance du visage, seulement quand vous utilisez Face ID.</li>
<?php if ($serviceIA !== null): ?>
                        <li><strong>L'assistant</strong> envoie les questions des membres connectés et les CV à améliorer à un service d'intelligence artificielle (<?= e($serviceIA) ?>), avec les titres du portfolio pour un étudiant. Les emails et les numéros de téléphone sont masqués avant l'envoi. N'y écrivez pas d'information confidentielle.</li>
<?php endif; ?>
<?php if ($emails): ?>
                        <li><strong>Un service d'envoi d'emails</strong> transmet les codes de paiement et les liens de mot de passe à votre adresse.</li>
<?php endif; ?>
                    </ul>
<?php if ($serviceIA === null): ?>
                    <p>L'assistant répond directement depuis Mahara : vos questions ne sont envoyées à aucune autre entreprise.</p>
<?php endif; ?>
                </section>

                <section id="cookies">
                    <h2><?= $sommaire['cookies'] ?></h2>
                    <p>Ces trois cookies sont nécessaires au site ou à un réglage que vous avez demandé. Ils ne servent pas à vous suivre.</p>
                    <table class="confid-tableau">
                        <thead><tr><th scope="col">Cookie</th><th scope="col">Rôle</th><th scope="col">Durée</th></tr></thead>
                        <tbody>
<?php foreach ($cookies as [$nom, $roleCookie, $duree]): ?>
                            <tr><th scope="row"><code><?= $nom ?></code></th><td data-titre="Rôle"><?= e($roleCookie) ?></td><td data-titre="Durée"><?= e($duree) ?></td></tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                    <p>Votre navigateur garde aussi, sur votre appareil, vos réglages d'affichage (thème, taille du texte, devise) et, jusqu'à la fermeture de l'onglet, la conversation avec l'assistant.</p>
                    <p>Les cartes Google Maps restent bloquées tant que vous ne les acceptez pas. Vous pouvez changer d'avis à tout moment. Les cookies déjà déposés par Google s'effacent dans les réglages de votre navigateur.</p>
                    <button type="button" class="btn btn-dark" data-cookies-ouvrir>Gérer les cookies</button>
                </section>

                <section id="durees">
                    <h2><?= $sommaire['durees'] ?></h2>
                    <ul>
                        <li><strong>Compte et activité :</strong> tant que votre compte existe.</li>
                        <li><strong>Connexions ratées :</strong> effacées après un jour, à la prochaine connexion ratée sur le site.</li>
                        <li><strong>Lien de mot de passe oublié :</strong> valable 30 minutes.</li>
                        <li><strong>Photo de profil et empreinte du visage :</strong> jusqu'à ce que vous les supprimiez.</li>
                        <li><strong>Paiements, factures et journal de sécurité :</strong> pas de suppression automatique pour le moment.</li>
                    </ul>
                </section>

                <section id="droits">
                    <h2><?= $sommaire['droits'] ?></h2>
                    <p>La loi organique tunisienne n° 2004-63 du 27 juillet 2004 protège vos données personnelles. Vous pouvez les consulter, les corriger et vous opposer à leur utilisation.</p>
                    <ul>
                        <li><strong>Corriger</strong> votre nom, votre email, votre téléphone ou votre photo : dans <a href="index.php?page=profil">Mon profil</a>.</li>
                        <li><strong>Supprimer</strong> l'empreinte de votre visage : dans <a href="index.php?page=parametres#face-id">Paramètres</a>.</li>
                        <li><strong>Obtenir une copie</strong> de vos données ou demander la suppression de votre compte : <a href="index.php?page=reclamation-form">écrivez-nous</a> en choisissant « Mon compte », ou par email à <a href="mailto:contact@mahara.tn">contact@mahara.tn</a>.</li>
                    </ul>
                    <p>Si notre réponse ne vous convient pas, vous pouvez saisir l'Instance nationale de protection des données à caractère personnel (INPDP).</p>
                    <p class="text-muted">Dernière mise à jour : 27 décembre 2026.</p>
                </section>
            </div>
        </div>
    </section>
    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
