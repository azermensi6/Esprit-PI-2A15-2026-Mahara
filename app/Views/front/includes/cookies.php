<?php
/**
 * Bandeau et fenêtre « Cookies » (toutes les pages du front office, inclus par scripts.php).
 * Le choix est gardé dans le cookie mahara_cookies par assets/js/cookies.js ; assets/js/carte-google.js le respecte :
 * aucune carte Google n'est chargée sans accord. Sans JavaScript : ni bandeau, ni carte.
 */
?>
<section class="cookies-bandeau" aria-labelledby="cookies-titre" data-cookies-bandeau hidden>
    <h2 id="cookies-titre"><?= e(t('cookies.titre')) ?></h2>
    <p><?= e(t('cookies.texte')) ?> <a href="index.php?page=confidentialite#cookies"><?= e(t('cookies.en_savoir_plus')) ?></a></p>
    <div class="cookies-actions">
        <button type="button" class="btn btn-outline" data-cookies="necessaires"><?= e(t('cookies.refuser')) ?></button>
        <button type="button" class="btn btn-outline" data-cookies="cartes"><?= e(t('cookies.accepter')) ?></button>
    </div>
    <button type="button" class="cookies-lien" data-cookies-ouvrir><?= e(t('cookies.choisir')) ?></button>
</section>

<dialog class="cookies-fenetre" aria-labelledby="cookies-fenetre-titre" data-cookies-fenetre data-message="<?= e(t('cookies.enregistre')) ?>">
    <form method="dialog">
        <h2 id="cookies-fenetre-titre"><?= e(t('cookies.gerer')) ?></h2>
        <div class="cookies-choix">
            <span><strong><?= e(t('cookies.necessaires')) ?></strong><small><?= e(t('cookies.necessaires_texte')) ?></small></span>
            <span class="cookies-toujours"><?= e(t('cookies.toujours')) ?></span>
        </div>
        <label class="cookies-choix" for="cookies-cartes">
            <span><strong><?= e(t('cookies.cartes')) ?></strong><small><?= e(t('cookies.cartes_texte')) ?></small></span>
            <input id="cookies-cartes" class="param-interrupteur" type="checkbox" role="switch">
        </label>
        <div class="cookies-actions">
            <button type="button" class="btn btn-outline" data-cookies-fermer><?= e(t('cookies.fermer')) ?></button>
            <button type="submit" class="btn btn-dark" data-cookies-enregistrer><?= e(t('cookies.enregistrer')) ?></button>
        </div>
    </form>
</dialog>
<script src="app/Views/front/assets/js/cookies.js?v=<?= @filemtime(__DIR__ . '/../assets/js/cookies.js') ?>"></script>
