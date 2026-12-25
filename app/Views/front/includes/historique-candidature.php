<?php
/**
 * P4 · Historique d'une candidature (liste repliable), inclus dans « Mes candidatures » et « Candidatures reçues ».
 * Reçoit : $historique (événements du plus ancien au plus récent, voir App\Models\Historique::pourCandidatures)
 */
use App\Models\Historique;
?>
<details class="p4-details p4-historique">
    <summary>Historique (<?= count($historique) ?>)</summary>
    <ol class="p4-timeline">
<?php foreach ($historique as $evenement): ?>
        <li>
            <strong><?= e(Historique::transition($evenement)) ?></strong>
            <small><?= e(dateFr($evenement['date_action'], true)) ?> · <?= e(Historique::acteur($evenement)) ?></small>
<?php if (!empty($evenement['raison'])): ?>
            <span><?= e($evenement['raison']) ?></span>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ol>
</details>
