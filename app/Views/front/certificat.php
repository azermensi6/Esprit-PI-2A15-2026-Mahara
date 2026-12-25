<?php
/**
 * Vue : certificat de formation imprimable (PDF : bouton « Télécharger / Imprimer en PDF »).
 * Reçoit : $c (inscription terminée + formation + étudiant)
 */
$pageTitle   = 'Mahara | Certificat · ' . $c['titre'];
$currentPage = 'formations';
$niveaux = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
$urlVerif = 'index.php?page=verifier-certificat&code=' . $c['code_certificat'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
<style>
.certificat { max-width: 960px; margin: 30px auto; padding: 56px 64px; background: #fff; color: #1C335F; text-align: center;
              border: 3px solid #1C335F; outline: 10px solid #F3852C; outline-offset: -22px; border-radius: 6px; position: relative; }
.certificat .logo { font-family: 'Baloo 2', sans-serif; font-weight: 800; font-size: 30px; letter-spacing: 2px; }
.certificat h1 { font-size: 46px; margin: 18px 0 6px; color: #1C335F; }
.certificat .sous { text-transform: uppercase; letter-spacing: 4px; font-size: 13px; color: #3C4E6E; }
.certificat .nom { font-family: 'Baloo 2', sans-serif; font-size: 44px; font-weight: 800; color: #F3852C; margin: 18px 0 8px; border-bottom: 2px solid #D5DEEA; display: inline-block; padding: 0 30px 4px; }
.certificat .formation { font-size: 24px; font-weight: 800; margin: 8px 0 4px; }
.certificat .details { color: #3C4E6E; margin-top: 6px; }
.certificat .pied { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; margin-top: 44px; text-align: left; font-size: 13px; color: #3C4E6E; }
.certificat .code { font-family: Consolas, monospace; font-size: 16px; letter-spacing: 2px; color: #1C335F; font-weight: 700; }
.certificat .sceau { width: 96px; height: 96px; border-radius: 50%; background: #F3852C; color: #fff; display: grid; place-items: center;
                     font-weight: 800; font-size: 13px; line-height: 1.2; text-align: center; box-shadow: 0 0 0 6px #FFE4C9; }
.certificat-actions { display: flex; justify-content: center; gap: 12px; margin: 10px auto 30px; }
@media print {
  @page { size: A4 landscape; margin: 10mm; }
  nav, footer, .certificat-actions, .back-to-top, .lien-evitement, #spinner { display: none !important; }
  body { background: #fff !important; }
  html.theme-sombre body { background: #fff !important; }
  .certificat { margin: 0 auto; box-shadow: none; }
}
@media (max-width: 700px) { .certificat { padding: 36px 22px; } .certificat h1 { font-size: 32px; } .certificat .nom { font-size: 30px; } .certificat .pied { flex-direction: column; align-items: center; text-align: center; } }
</style>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="section">
        <div class="container">
            <div class="certificat">
                <div class="logo">MAHARA</div>
                <div class="sous">La plateforme freelance des étudiants tunisiens</div>
                <h1>Certificat de réussite</h1>
                <div class="sous">décerné à</div>
                <div class="nom"><?= e($c['prenom'] . ' ' . $c['nom']) ?></div>
                <p class="details">pour avoir suivi avec succès la formation</p>
                <p class="formation">« <?= e($c['titre']) ?> »</p>
                <p class="details"><?= e($c['categorie']) ?> · niveau <?= e(mb_strtolower($niveaux[$c['niveau']] ?? $c['niveau'])) ?> · <?= (int) $c['duree_heures'] ?> heures</p>
                <div class="pied">
                    <div>
                        Délivré le <strong><?= e(dateFr($c['date_fin'])) ?></strong><br>
                        Inscription le <?= e(dateFr($c['date_inscription'])) ?>
                    </div>
                    <div class="sceau" aria-hidden="true">MAHARA<br>CERTIFIÉ</div>
                    <div style="text-align:right">
                        Code de vérification<br><span class="code"><?= e(trim(chunk_split($c['code_certificat'], 4, ' '))) ?></span><br>
                        à vérifier sur Mahara : « Vérifier un certificat »
                    </div>
                </div>
            </div>
            <div class="certificat-actions">
                <button type="button" class="btn btn-primary" data-print>Télécharger / Imprimer en PDF</button>
                <a class="btn btn-outline" href="<?= e($urlVerif) ?>">Page de vérification</a>
                <a class="btn btn-outline" href="index.php?page=formations">Retour aux formations</a>
            </div>
            <p class="form-help" style="text-align:center">Astuce : dans la fenêtre d'impression, choisissez « Enregistrer au format PDF » et l'orientation paysage.</p>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
