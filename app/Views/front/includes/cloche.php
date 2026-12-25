<?php
/**
 * Cloche des notifications (navbar) : visible sur toutes les pages pour un membre connecté.
 * Le contenu est chargé et rafraîchi par assets/js/notifications.js (index.php?page=notifications-live).
 */
if (!isLoggedIn()) {
    return;
}
?>
                <div class="cloche" data-cloche data-csrf="<?= e(\App\Controllers\AuthController::getCsrfToken()) ?>">
                    <button type="button" class="cloche-bouton" aria-haspopup="true" aria-expanded="false" aria-label="<?= e(t('notif.titre')) ?>">
                        <svg class="icon" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <span class="cloche-badge" data-cloche-badge hidden>0</span>
                    </button>
                    <div class="cloche-panneau" data-cloche-panneau hidden>
                        <div class="cloche-entete">
                            <strong><?= e(t('notif.titre')) ?></strong>
                            <button type="button" class="cloche-tout-lire" data-cloche-tout-lire><?= e(t('notif.tout_lire')) ?></button>
                        </div>
                        <ul class="cloche-liste" data-cloche-liste>
                            <li class="cloche-vide"><?= e(t('notif.vide')) ?></li>
                        </ul>
                        <a class="cloche-pied" href="index.php?page=mes-notifications"><?= e(t('notif.voir_tout')) ?></a>
                    </div>
                </div>
