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

        <div class="tables-wrapper">
            <div class="card-style mb-30">

                <div class="mb-20">
                    <a href="index.php?page=admin-paiement-form"
                       class="main-btn primary-btn btn-sm">
                        Ajouter un paiement
                    </a>
                </div>

                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mission</th>
                                <th>Étudiant</th>
                                <th>Client</th>
                                <th>Montant</th>
                                <th>Mode</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($paiements)): ?>
                            <tr>
                                <td colspan="9">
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
                                    </td>

                                    <td>
                                        <div class="action">
                                            <a href="index.php?page=admin-paiement-form&id=<?= (int) $p['id_paiement'] ?>"
                                               class="main-btn light-btn btn-sm">
                                                Modifier
                                            </a>

                                            <form method="post"
                                                  action="index.php?page=admin-paiements">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                                                <input type="hidden"
                                                       name="id_paiement"
                                                       value="<?= (int) $p['id_paiement'] ?>">

                                                <button data-confirm="Supprimer ce paiement ?" type="submit"
                                                        name="supprimer"
                                                        class="main-btn danger-btn btn-sm">
                                                    Supprimer
                                                </button>
                                            </form>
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
