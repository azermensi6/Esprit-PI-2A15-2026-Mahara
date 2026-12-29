<?php
/**
 * Vue : profil public d'un étudiant (note de confiance, avis, réalisations, badges).
 * Reçoit : $etudiant, $confiance, $avis, $realisations, $recompenses, $estMoi
 */
use App\Models\Confiance;

$pageTitle   = 'Mahara | ' . $etudiant['prenom'] . ' ' . $etudiant['nom'];
$currentPage = 'profil-etudiant';
$c = $confiance;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="section section-alt">
        <div class="container">
<?php if ($estMoi): ?>
            <div class="alert alert-info">C'est ainsi que les clients et les recruteurs voient votre profil.</div>
<?php endif; ?>
            <div class="detail-grid">
                <div class="card">
                    <?= avatar((int) $etudiant['id_utilisateur'], $etudiant['prenom'], $etudiant['nom'], '', 'width:88px;height:88px;font-size:30px') ?>
                    <h1 style="font-size:clamp(28px,3vw,38px);margin-top:12px"><?= e($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></h1>
                    <p class="text-muted"><?= $c['verifie'] ? '✓ Étudiant vérifié · ' : '' ?><?= e($etudiant['ville'] ?: 'Tunisie') ?> · membre depuis <?= e(dateFr($etudiant['date_inscription'])) ?> · <?= e($recompenses['niveau']) ?> (<?= (int) $recompenses['points'] ?> pts)</p>

                    <h2 style="font-size:22px;margin:24px 0 10px">Réalisations</h2>
<?php if ($realisations === []): ?>
                    <p class="text-muted">Aucune réalisation publiée pour le moment.</p>
<?php else: ?>
<?php $avecImage = array_filter(array_map(fn(array $r): array => $r + ['url' => App\Models\ImageRealisation::url($images[$r['id_realisation']] ?? null)], $realisations), fn(array $r): bool => $r['url'] !== null); ?>
<?php if ($avecImage !== []): ?>
                    <div class="rea-images">
<?php foreach ($avecImage as $r): ?>
                        <img class="rea-image" src="<?= e($r['url']) ?>" alt="<?= e($r['titre']) ?>" loading="lazy">
<?php endforeach; ?>
                    </div>
<?php endif; ?>
                    <ul class="raisons" style="font-size:15px">
<?php foreach ($realisations as $r): ?>
                        <li><strong><?= e($r['titre']) ?></strong> · <?= e($r['competence']) ?><?= $r['lien'] ? ' · <a href="' . e($r['lien']) . '" target="_blank" rel="noopener noreferrer">voir</a>' : '' ?></li>
<?php endforeach; ?>
                    </ul>
<?php endif; ?>

                    <h2 style="font-size:22px;margin:24px 0 10px">Avis des clients</h2>
<?php if ($avis === []): ?>
                    <p class="text-muted">Pas encore d'avis : ils apparaissent après une mission payée.</p>
<?php endif; ?>
<?php foreach ($avis as $a): ?>
                    <div class="forum-message">
                        <div class="entete"><span><?= Confiance::etoiles((float) $a['note']) ?> · <?= e($a['client']) ?></span><span><?= e(dateFr($a['date_avis'])) ?></span></div>
                        <div class="contenu"><?= e($a['commentaire'] ?: 'Aucun commentaire.') ?></div>
                        <small class="text-muted">Mission : <?= e($a['titre']) ?></small>
                    </div>
<?php endforeach; ?>
                </div>

                <aside class="card">
                    <h3>Note de confiance</h3>
                    <p style="font-family:var(--font-title);font-size:56px;font-weight:800;line-height:1;margin:10px 0" class="confiance"><strong class="niveau-<?= $c['niveau'] ?>" style="font-size:56px"><?= (int) $c['score'] ?></strong><small>/100</small></p>
                    <p><strong><?= e($c['libelle']) ?></strong></p>
                    <p><?= Confiance::etoiles($c['moyenne']) ?> <?= $c['moyenne'] !== null ? e(number_format($c['moyenne'], 1, ',', '')) . '/5' : '' ?> · <?= (int) $c['nb_avis'] ?> avis</p>
<?php foreach ($c['detail'] as $libelle => $valeur): ?>
                    <div class="info-row"><span><?= e($libelle) ?></span><strong><?= e($valeur) ?></strong></div>
<?php endforeach; ?>
                    <p class="form-help" style="margin-top:12px">Calculée automatiquement : seuls les clients ayant payé une mission peuvent laisser un avis (un par mission).</p>
                    <h3 style="margin-top:20px">Badges</h3>
                    <p style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
<?php foreach (array_filter($recompenses['badges'], fn($b) => $b['obtenu']) as $b): ?>
                        <span class="badge <?= $b['code'] === 'citoyen' ? 'badge-citoyen' : '' ?>"><?= e($b['titre']) ?></span>
<?php endforeach; ?>
                    </p>
                </aside>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
