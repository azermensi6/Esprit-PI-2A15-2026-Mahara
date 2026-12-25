<?php
/**
 * Forum d'une formation (métier avancé P5) : sujets + réponses. Utilisé par formation-detail.php
 * et renvoyé seul par index.php?page=forum-fragment&id=… (rafraîchissement automatique).
 * Reçoit : $sujets, $idFormation, $csrfToken
 */
?>
<?php if ($sujets === []): ?>
                    <p class="text-muted">Aucun sujet pour le moment : posez la première question !</p>
<?php endif; ?>
<?php foreach ($sujets as $s): ?>
                    <div class="forum-message">
                        <div class="entete"><strong><?= e($s['auteur']) ?><?= $s['role'] === 'admin' ? ' · équipe Mahara' : '' ?></strong><span><?= e(dateFr($s['date_envoi'], true)) ?></span></div>
                        <div class="contenu"><?= e($s['contenu']) ?></div>
<?php if ($s['reponses'] !== []): ?>
                        <div class="forum-reponses">
<?php foreach ($s['reponses'] as $r): ?>
                            <div class="forum-message">
                                <div class="entete"><strong><?= e($r['auteur']) ?><?= $r['role'] === 'admin' ? ' · équipe Mahara' : '' ?></strong><span><?= e(dateFr($r['date_envoi'], true)) ?></span></div>
                                <div class="contenu"><?= e($r['contenu']) ?></div>
                            </div>
<?php endforeach; ?>
                        </div>
<?php endif; ?>
                        <details style="margin-top:8px">
                            <summary style="cursor:pointer;color:var(--blue);font-weight:700;font-size:14px">Répondre</summary>
                            <form method="post" action="index.php?page=formation-action" style="display:flex;gap:8px;margin-top:8px">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id_formation" value="<?= (int) $idFormation ?>">
                                <input type="hidden" name="action" value="forum">
                                <input type="hidden" name="id_parent" value="<?= (int) $s['id_forum'] ?>">
                                <label class="visually-hidden" style="position:absolute;left:-9999px" for="rep-<?= (int) $s['id_forum'] ?>">Votre réponse</label>
                                <input id="rep-<?= (int) $s['id_forum'] ?>" name="contenu" class="form-control" maxlength="2000" required placeholder="Votre réponse…">
                                <button type="submit" class="btn btn-dark btn-sm">Envoyer</button>
                            </form>
                        </details>
                    </div>
<?php endforeach; ?>
