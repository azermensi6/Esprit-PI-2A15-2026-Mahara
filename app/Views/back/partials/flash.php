<?php
/** Message flash du back office (après une redirection). Reçoit : $flash (['type', 'message'] ou null) */
if (!empty($flash)): ?>
          <div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;font-weight:700;background:<?= $flash['type'] === 'success' ? '#2e9e5b' : '#d62828' ?>">
            <?= e($flash['message']) ?>
          </div>
<?php endif;
