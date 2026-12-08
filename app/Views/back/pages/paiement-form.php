<?php

$paiement = $paiement ?? null;
$candidatures = $candidatures ?? [];
$erreur = $erreur ?? null;

$isEdit = !empty($paiement['id_paiement']);

?>

<section class="section">
    <div class="container-fluid">

        <div class="title-wrapper pt-30 mb-30">
            <h2>
                <?= $isEdit ? 'Modifier un paiement' : 'Ajouter un paiement' ?>
            </h2>

            <p>Outil de test uniquement. Ces opérations ne déclenchent ni débit, ni encaissement, ni libération réelle.</p>
        </div>

        <?php if ($erreur): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <div class="form-elements-wrapper">
            <form class="card-style mb-30"
                  action="index.php?page=admin-paiement-form<?= $isEdit ? '&id=' . (int) $paiement['id_paiement'] : '' ?>"
                  method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                <?php if (!$isEdit): ?>
                    <div class="input-style">
                        <label for="id_candidature">
                            Candidature acceptée
                        </label>

                        <select id="id_candidature"
                                name="id_candidature"
                                required>

                            <option value="">
                                Choisir une candidature
                            </option>

                            <?php foreach ($candidatures as $c): ?>
                                <option
                                    value="<?= (int) $c['id_candidature'] ?>"
                                    <?= (($paiement['id_candidature'] ?? '') == $c['id_candidature'])
                                        ? 'selected'
                                        : '' ?>>

                                    <?= htmlspecialchars(
                                        $c['prenom'] . ' ' .
                                        $c['nom'] . ' - ' .
                                        $c['mission'] . ' (' .
                                        $c['prix_propose'] . ' TND)'
                                    ) ?>

                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="input-style">
                        <label>Candidature associée</label>
                        <p>
                            Identifiant :
                            <?= (int) $paiement['id_candidature'] ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="input-style">
                    <label for="montant">Montant (TND)</label>

                    <input type="number"
                           id="montant"
                           name="montant"
                           min="0.01"
                           step="0.01"
                           required
                           value="<?= htmlspecialchars(
                               (string) ($paiement['montant'] ?? '')
                           ) ?>">
                </div>

                <div class="input-style">
                    <label for="mode_paiement">
                        Mode de paiement
                    </label>

                    <select id="mode_paiement"
                            name="mode_paiement"
                            required>

                        <option value="carte"
                            <?= ($paiement['mode_paiement'] ?? '') === 'carte'
                                ? 'selected'
                                : '' ?>>
                            Carte
                        </option>

                        <option value="virement"
                            <?= ($paiement['mode_paiement'] ?? '') === 'virement'
                                ? 'selected'
                                : '' ?>>
                            Virement
                        </option>

                        <option value="especes"
                            <?= ($paiement['mode_paiement'] ?? '') === 'especes'
                                ? 'selected'
                                : '' ?>>
                            Espèces
                        </option>
                    </select>
                </div>

                <div class="input-style">
                    <label for="statut">
                        Statut du paiement
                    </label>

                    <select id="statut"
                            name="statut"
                            required>

                        <option value="bloque"
                            <?= ($paiement['statut'] ?? 'bloque') === 'bloque'
                                ? 'selected'
                                : '' ?>>
                            Bloqué
                        </option>

                        <option value="libere"
                            <?= ($paiement['statut'] ?? '') === 'libere'
                                ? 'selected'
                                : '' ?>>
                            Libéré
                        </option>

                        <option value="rembourse"
                            <?= ($paiement['statut'] ?? '') === 'rembourse'
                                ? 'selected'
                                : '' ?>>
                            Remboursé
                        </option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit"
                            class="main-btn primary-btn">
                        Enregistrer
                    </button>

                    <a href="index.php?page=admin-paiements"
                       class="main-btn light-btn">
                        Annuler
                    </a>
                </div>

            </form>
        </div>
    </div>
</section>
