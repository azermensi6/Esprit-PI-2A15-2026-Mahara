<?php
/**
 * Vue : fil de discussion d'une candidature (messagerie intégrée).
 * Reçoit : $conv, $interlocuteur, $messages (id, texte, date, moi), $user, $csrfToken
 */
$pageTitle   = 'Mahara | Discussion avec ' . $interlocuteur;
$currentPage = 'messages';
$dernierId   = $messages === [] ? 0 : end($messages)['id'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="section">
        <div class="container" style="max-width:860px">
            <p><a href="index.php?page=messages">← Toutes les conversations</a></p>
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end;margin:10px 0 16px">
                <div>
                    <h1 style="font-size:clamp(26px,3vw,34px)"><?= e($interlocuteur) ?></h1>
                    <p class="text-muted">Mission : <strong><?= e($conv['titre']) ?></strong></p>
                </div>
                <a class="btn btn-outline btn-sm" href="index.php?page=<?= (int) $conv['id_etudiant'] === $user['id'] ? 'mes-candidatures' : 'candidatures-recues' ?>">Voir la candidature</a>
            </div>

            <div class="chat" data-chat data-id="<?= (int) $conv['id_candidature'] ?>" data-depuis="<?= (int) $dernierId ?>" data-csrf="<?= e($csrfToken) ?>">
                <div class="chat-fil" data-chat-fil aria-live="polite">
<?php if ($messages === []): ?>
                    <p class="text-muted" data-chat-vide style="text-align:center;margin:auto">Aucun message. Présentez-vous, posez vos questions sur la mission 👋</p>
<?php endif; ?>
<?php foreach ($messages as $m): ?>
                    <div class="chat-bulle<?= $m['moi'] ? ' moi' : '' ?>"><?= e($m['texte']) ?><small><?= e($m['date']) ?></small></div>
<?php endforeach; ?>
                </div>
                <form class="chat-form" data-chat-form>
                    <label for="chat-texte" class="visually-hidden" style="position:absolute;left:-9999px">Votre message</label>
                    <textarea id="chat-texte" class="form-control" maxlength="2000" placeholder="Écrivez votre message… (Entrée pour envoyer, Maj+Entrée pour aller à la ligne)" required></textarea>
                    <button type="submit" class="btn btn-primary">Envoyer</button>
                </form>
                <p class="text-muted" data-chat-erreur role="alert" style="padding:0 12px 10px;font-size:13px"></p>
            </div>
            <p class="form-help" style="margin-top:10px">🔒 Pour votre sécurité, gardez les échanges et les paiements sur Mahara : en cas de problème, l'administration peut consulter la conversation.</p>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
    <script src="app/Views/front/assets/js/chat.js"></script>
</body>

</html>
