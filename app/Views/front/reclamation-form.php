<?php
/**
 * Vue : déposer / modifier une réclamation (front office).
 * Reçoit : $id, $old, $errors, $types (modules proposés à ce rôle), $elements ([module => [id => titre]]),
 *          $libellesElement ([module => « Mission », « Offre d'emploi »…]), $csrfToken
 *          $motifsRemboursement (P4 · client : motifs si le module « Remboursement » est choisi, sinon [])
 *          $pieceActuelle (Reclamation avec pièce jointe, en modification, sinon null), $taillePieceMax
 * Validation JavaScript : assets/js/validation.js (formulaire #form-reclamation).
 * Liste « Élément concerné » qui suit le module choisi : assets/js/reclamation.js.
 */
$pageTitle   = 'Mahara | ' . ($id > 0 ? 'Modifier ma réclamation' : 'Nouvelle réclamation');
$currentPage = 'mes-reclamations';
$action = 'index.php?page=reclamation-form' . ($id > 0 ? '&id=' . $id : '');
$motifsRemboursement = $motifsRemboursement ?? [];
$pieceActuelle = $pieceActuelle ?? null;
$taillePieceMax = $taillePieceMax ?? 5242880;
$err    = fn(string $champ) => '<small data-erreur="' . $champ . '" style="color:#a61b1b;font-weight:600">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=mes-reclamations">Mes réclamations</a></li><li><?= $id > 0 ? 'Modifier' : 'Nouvelle réclamation' ?></li></ol>
            <h1><?= $id > 0 ? 'Modifier ma réclamation' : 'Nouvelle réclamation' ?></h1>
            <p>Décrivez le problème le plus précisément possible : l'équipe Mahara vous répondra ici.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-reclamation" class="card form-card" action="<?= e($action) ?>" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="sujet">Sujet</label>
                        <input id="sujet" name="sujet" type="text" class="form-control" maxlength="150" placeholder="Ex. Paiement non reçu" value="<?= e($old['sujet']) ?>">
                        <?= $err('sujet') ?>
                    </div>
                    <div class="form-group">
                        <label for="type">Module concerné</label>
                        <select id="type" name="type_probleme" class="form-control">
                            <option value="">Choisir…</option>
                            <?php foreach ($types as $valeur => $libelle): ?>
                                <option value="<?= e($valeur) ?>"<?= $old['type_probleme'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('type_probleme') ?>
                    </div>
                    <!-- Élément précis du module : seul le groupe du module choisi est affiché (reclamation.js) -->
                    <div class="form-group full" data-champ-element>
                        <label for="id_element">Élément concerné <span class="text-muted" data-mention-element>(facultatif)</span></label>
                        <select id="id_element" name="id_element" class="form-control">
                            <option value="">Aucun en particulier</option>
                            <?php foreach ($elements as $module => $liste): ?>
                                <optgroup label="<?= e($libellesElement[$module] ?? $types[$module] ?? $module) ?>" data-module="<?= e($module) ?>">
                                    <?php foreach ($liste as $idElement => $titre): ?>
                                        <option value="<?= (int) $idElement ?>"<?= $old['type_probleme'] === $module && $old['id_element'] === (string) $idElement ? ' selected' : '' ?>><?= e($titre) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-help" data-aide-element>Choisissez la mission, l'offre, la formation ou le paiement concerné : l'équipe le retrouvera tout de suite.</small>
                        <?= $err('id_element') ?>
                    </div>
<?php if ($motifsRemboursement !== []): ?>
                    <!-- P4 · Remboursement : affiché seulement si ce module est choisi (reclamation.js) -->
                    <div class="form-group full" data-champ-remboursement>
                        <label for="motif">Motif du remboursement</label>
                        <select id="motif" name="motif" class="form-control">
                            <option value="">Choisir…</option>
                            <?php foreach ($motifsRemboursement as $valeur => $libelle): ?>
                                <option value="<?= e($valeur) ?>"<?= $old['motif'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('motif') ?>
                        <small class="form-help">Mahara ne garde pas de « solde » : chaque paiement reste bloqué jusqu'à la validation du travail.
                            Seul un paiement <strong>encore bloqué</strong> peut être remboursé ; un administrateur décide et vous suivez la demande dans
                            <a href="index.php?page=mes-paiements">Mes paiements</a>. Si l'argent a déjà été versé à l'étudiant, choisissez plutôt le module « Paiements ».</small>
<?php if (empty($elements['remboursement'])): ?>
                        <small class="form-help" style="color:#a61b1b">Vous n'avez actuellement aucun paiement remboursable (bloqué et sans demande en cours).</small>
<?php endif; ?>
                    </div>
<?php endif; ?>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="6" maxlength="2000" data-compteur="compteur" placeholder="Que s'est-il passé ? Depuis quand ? Qu'avez-vous déjà essayé ?"><?= e($old['description']) ?></textarea>
                        <small class="form-help"><span id="compteur">0</span> / 2000 caractères (20 minimum)</small>
                        <?= $err('description') ?>
                    </div>
                    <!-- Pièce jointe facultative (cachée pour un remboursement : reclamation.js) -->
                    <div class="form-group full" data-champ-piece>
                        <label for="piece_jointe">Pièce jointe <span class="text-muted">(facultatif)</span></label>
<?php if ($pieceActuelle !== null): ?>
                        <p class="form-help" style="margin-bottom:6px">
                            Fichier actuel : <a href="<?= e($pieceActuelle->getLienPieceJointe()) ?>" target="_blank" rel="noopener">📎 <?= e($pieceActuelle->getNomPieceJointe()) ?></a>
                            · <label style="display:inline;font-weight:400"><input type="checkbox" name="retirer_piece" value="1"> retirer ce fichier</label>
                        </p>
<?php endif; ?>
                        <input id="piece_jointe" type="file" name="piece_jointe" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp" data-taille-max="<?= (int) $taillePieceMax ?>">
                        <small class="form-help">Capture d'écran, facture, document… PDF, JPG, PNG ou WEBP · <?= (int) round($taillePieceMax / 1048576) ?> Mo maximum<?= $pieceActuelle !== null ? ' · un nouveau fichier remplace l\'actuel' : '' ?>. Seuls vous et l'équipe Mahara pourrez l'ouvrir.</small>
                        <?= $err('piece_jointe') ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $id > 0 ? 'Enregistrer' : 'Envoyer la réclamation' ?></button>
                    <a href="index.php?page=mes-reclamations" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/reclamation.js"></script>
</body>

</html>
