    <!-- Footer Start -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a href="index.php?page=accueil" class="navbar-brand">
                        <img src="app/Views/front/assets/img/logo-icone.png" alt="">
                        <span>MAHARA</span>
                    </a>
                    <p style="margin-top:12px"><?= e(t('footer.slogan')) ?></p>
                </div>
                <div>
                    <h4><?= e(t('footer.liens')) ?></h4>
                    <ul>
<?php if (isLoggedIn()): ?>
<?php foreach (array_slice($liensMembre ?? [], 0, 4, true) as $lienPage => $lienLibelle): ?>
                        <li><a href="index.php?page=<?= $lienPage ?>"><?= e($lienLibelle) ?></a></li>
<?php endforeach; ?>
                        <li><a href="index.php?page=profil"><?= e(t('nav.profil')) ?></a></li>
<?php else: ?>
                        <li><a href="index.php?page=connexion"><?= e(t('nav.connexion')) ?></a></li>
                        <li><a href="index.php?page=inscription"><?= e(t('nav.inscription')) ?></a></li>
                        <li><a href="index.php?page=accueil#espaces">Les espaces</a></li>
                        <li><a href="index.php?page=accueil#comment-ca-marche"><?= e(t('nav.comment')) ?></a></li>
<?php endif; ?>
                        <li><a href="index.php?page=parametres"><?= e(t('footer.accessibilite')) ?></a></li>
                        <li><a href="index.php?page=verifier-certificat"><?= langue() === 'en' ? 'Verify a certificate' : 'Vérifier un certificat' ?></a></li>
                    </ul>
                </div>
                <div>
                    <h4><?= e(t('footer.contact')) ?></h4>
                    <ul>
                        <li><span>Ariana, Tunisie</span></li>
                        <li><a href="mailto:contact@mahara.tn">contact@mahara.tn</a></li>
                        <li><a href="tel:+21670000000">+216 70 000 000</a></li>
                    </ul>
                </div>
                <div>
                    <h4><?= e(t('footer.newsletter')) ?></h4>
                    <p><?= e(t('footer.newsletter_texte')) ?></p>
                    <form class="newsletter" action="#" data-no-submit>
                        <label for="newsletter-email" class="visually-hidden">Email</label>
                        <input id="newsletter-email" type="email" class="form-control" placeholder="Votre email" required>
                        <button type="submit" class="btn btn-dark btn-sm">OK</button>
                    </form>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; 2026 Mahara · Projet Technologies Web 2A · Esprit</span>
                <span><a href="<?= isLoggedIn() ? 'index.php?page=reclamation-form' : 'mailto:contact@mahara.tn' ?>">Nous contacter</a></span>
            </div>
        </div>
    </footer>
    <!-- Footer End -->


    <!-- Back to Top -->
    <a href="#" class="back-to-top" aria-label="Retour en haut"><svg class="icon" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg></a>
