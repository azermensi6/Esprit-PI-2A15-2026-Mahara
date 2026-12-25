<?php
/**
 * Vue : vérification de la carte étudiante par OCR (P1, métier avancé).
 * Reçoit : $verification (ligne existante ou null), $statuts, $erreur, $seuil, $csrfToken
 * Script : assets/js/verification.js (Tesseract.js lit la carte dans le navigateur).
 * Sans JavaScript, le formulaire fonctionne quand même : la carte part en vérification manuelle.
 */
$pageTitle   = 'Mahara | Vérifier ma carte étudiante';
$currentPage = 'portfolio';
$user        = currentUser();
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

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=portfolio">Mon portfolio</a></li><li>Vérifier ma carte</li></ol>
            <h1>Vérifier ma carte étudiante</h1>
            <p>Une photo de votre carte suffit : la lecture automatique (OCR) compare ce qui est écrit dessus à votre compte.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Verification Start -->
    <section class="section">
        <div class="container">
<?php if ($verification !== null && $verification['statut'] === 'verifiee'): ?>
            <div class="card empty-state">
                <h3>Votre carte est déjà vérifiée</h3>
                <p class="text-muted">Le badge « Étudiant vérifié » est affiché sur votre portfolio et sur vos candidatures.</p>
                <a href="index.php?page=portfolio" class="btn btn-primary">Retour au portfolio</a>
            </div>
<?php else: ?>
<?php if ($verification !== null && $verification['statut'] === 'refusee'): ?>
            <div class="alert alert-danger" role="alert">Votre carte précédente a été refusée : <?= e($verification['motif_refus'] ?? '') ?> Envoyez une nouvelle photo.</div>
<?php elseif ($verification !== null): ?>
            <div class="alert alert-info" role="status">Une carte est déjà en attente de validation (score <?= (int) $verification['score'] ?>/100). Vous pouvez la remplacer par une photo plus nette.</div>
<?php endif; ?>
<?php if ($erreur !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

            <div class="verif-layout">
                <form id="form-verification" class="card" action="index.php?page=verification-etudiant" method="post" enctype="multipart/form-data"
                      data-prenom="<?= e($user['prenom']) ?>" data-nom="<?= e($user['nom']) ?>" data-seuil="<?= (int) $seuil ?>"
                      data-lib="app/Views/front/assets/lib/tesseract/">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="MAX_FILE_SIZE" value="4194304">

                    <label class="drop-zone" for="carte">
                        <input id="carte" name="carte" type="file" accept="image/jpeg,image/png,image/webp" required>
                        <span class="drop-empty">
                            <svg class="icon" width="40" height="40" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M5 16c1-2 5-2 6 0"/><path d="M14 10h5"/><path d="M14 14h3"/></svg>
                            <strong>Glissez la photo de votre carte ici</strong>
                            <small>ou cliquez pour la choisir · JPG, PNG ou WEBP · 4 Mo maximum</small>
                        </span>
                        <img class="drop-preview" alt="Aperçu de votre carte" hidden>
                        <span class="scan-line" aria-hidden="true"></span>
                    </label>

                    <div class="ocr-status" aria-live="polite" hidden>
                        <div class="ocr-bar"><span></span></div>
                        <p class="ocr-message">Préparation de la lecture…</p>
                    </div>

                    <ul class="ocr-checks" hidden>
                        <li data-critere="prenom">Prénom « <?= e($user['prenom']) ?> »</li>
                        <li data-critere="nom">Nom « <?= e($user['nom']) ?> »</li>
                        <li data-critere="etablissement">Établissement (université, institut, école…)</li>
                        <li data-critere="etudiant">Mention « étudiant » ou « carte »</li>
                        <li data-critere="annee">Année universitaire (ex. 2026/2027)</li>
                    </ul>

                    <details class="ocr-texte" hidden>
                        <summary>Texte lu sur la carte</summary>
                        <textarea name="texte_ocr" class="form-control" rows="6" readonly></textarea>
                    </details>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Envoyer ma carte</button>
                        <a href="index.php?page=portfolio" class="btn btn-outline">Annuler</a>
                    </div>
                </form>

                <aside class="card verif-aside">
                    <h3>Comment ça marche ?</h3>
                    <ol class="verif-steps">
                        <li><strong>Prenez votre carte en photo</strong><span>À plat, bien éclairée, sans reflet, le texte lisible.</span></li>
                        <li><strong>Lecture automatique</strong><span>Votre navigateur lit le texte de la carte (OCR) et le compare à votre compte.</span></li>
                        <li><strong>Résultat</strong><span>Prénom et nom reconnus avec un score d'au moins <?= (int) $seuil ?>/100 : validation immédiate. Sinon un administrateur vérifie la photo.</span></li>
                    </ol>
                    <p class="verif-privacy">
                        <svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        La lecture se fait sur votre ordinateur : la photo n'est envoyée qu'à Mahara, où seuls vous et les administrateurs peuvent la voir.
                    </p>
                </aside>
            </div>
<?php endif; ?>
        </div>
    </section>
    <!-- Verification End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/lib/tesseract/tesseract.min.js"></script>
<script src="app/Views/front/assets/js/verification.js"></script>
</body>

</html>
