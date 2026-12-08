<section class="section">
    <div class="container-fluid">

        <div class="title-wrapper pt-30 mb-30">
            <div class="row">
                <div>
                    <h2>Paiements</h2>
                    <p>Gestion des paiements des candidatures acceptées.</p>
                </div>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="admin-paiements"><input type="hidden" name="p" value="1"><label>Recherche <input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="ID, transaction, mission, étudiant ou client"></label><button class="main-btn primary-btn btn-sm">Rechercher</button></form>

        <div class="tables-wrapper">
            <div class="card-style mb-30">

                <div class="mb-20">
                    <a href="index.php?page=admin-paiement-form"
                       class="main-btn primary-btn btn-sm">
                        Ajouter un paiement
                    </a>
                </div>

                <?php if ($total > 0): ?><nav aria-label="Pagination des paiements" style="display:flex;gap:12px;align-items:center;margin:20px 0"><span>Page <?= (int)$page ?> / <?= (int)$pages ?> · <?= (int)$total ?> paiement(s)</span><?php if($page>1): ?><a class="main-btn light-btn btn-sm" href="index.php?page=admin-paiements&amp;p=<?= (int)($page-1) ?>&amp;q=<?= rawurlencode($q) ?>">Précédent</a><?php endif; ?><?php if($page<$pages): ?><a class="main-btn light-btn btn-sm" href="index.php?page=admin-paiements&amp;p=<?= (int)($page+1) ?>&amp;q=<?= rawurlencode($q) ?>">Suivant</a><?php endif; ?></nav><?php endif; ?>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mission</th>
                                <th>Étudiant</th>
                                <th>Client</th>
                                <th>Montant</th>
                                <th>Prix étudiant</th>
                                <th>Commission</th>
                                <th>Référence</th>
                                <th>Mode</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($paiements)): ?>
                            <tr>
                                <td colspan="12">
                                    Aucun paiement enregistré.
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($paiements as $p): ?>
                                <tr>
                                    <td>
                                        <?= (int) $p['id_paiement'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($p['mission']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $p['prenom_etudiant'] . ' ' .
                                            $p['nom_etudiant']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $p['prenom_client'] . ' ' .
                                            $p['nom_client']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float) $p['montant'],
                                            2
                                        ) ?> TND
                                    </td>

                                    <td><?= $p['prix_etudiant'] !== null ? number_format((float) $p['prix_etudiant'], 2, ',', ' ') . ' TND' : '—' ?></td>
                                    <td><?= $p['montant_commission'] !== null ? number_format((float) $p['montant_commission'], 2, ',', ' ') . ' TND (' . number_format((float) $p['taux_commission'], 2, ',', ' ') . '%)' : '—' ?></td>
                                    <td><?= e($p['reference_transaction'] ?? '—') ?></td>

                                    <td>
                                        <?= htmlspecialchars($p['mode_paiement']) ?>
                                    </td>

                                    <td>
                                        <?= !empty($p['date_paiement'])
                                            ? date(
                                                'd/m/Y',
                                                strtotime($p['date_paiement'])
                                            )
                                            : '—' ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($p['statut']) ?>
                                        <span class="badge"><?= !empty($p['mode_test']) ? 'TEST · non encaissé' : 'RÉEL' ?></span>
                                    </td>

                                    <td>
                                        <div class="action">
                                            <a href="index.php?page=admin-paiement-form&id=<?= (int) $p['id_paiement'] ?>"
                                               class="main-btn light-btn btn-sm">
                                                Modifier
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</section>
