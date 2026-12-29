<?php
/** Message flash du back office (après une redirection). Reçoit : $flash (['type', 'message'] ou null) */
if (!empty($flash)): ?>
          <div role="alert" class="message-flash<?= $flash['type'] === 'success' ? '' : ' erreur' ?>">
            <?= e($flash['message']) ?>
          </div>
<?php endif;
