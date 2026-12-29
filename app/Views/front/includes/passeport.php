<?php
/**
 * Fragment : le Mahara Pass (couverture, 3 doubles pages). Affiché dans la page mahara-pass ou dans une fenêtre.
 * Reçoit : $pass, $etat (specimen | public | actif | inactif | attente : compte pas encore validé), $lien, $qr (SVG ou null), $depart (page ouverte), $csrfToken. Ouverture et pages : assets/js/mahara-pass.js
 *   feuille 1 : couverture | identité      feuille 2 : compétences | tampons
 *   feuille 3 : réalisations | confiance   fond      : QR code
 */
$L = fn(string $fr, string $en): string => e(langue() === 'en' ? $en : $fr);
$c = $pass['confiance'];
$types = ['mission' => $L('Mission réussie', 'Mission completed'), 'certificat' => $L('Certificat', 'Certificate'), 'citoyenne' => $L('Mission citoyenne', 'Civic mission')];
$mrz = strtoupper((string) preg_replace('/[^A-Za-z]+/', '<', strtr($pass['nom'] . '<<' . $pass['prenom'],
    ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c', 'É' => 'E'])));
?>
<div class="pass" data-pass data-depart="<?= (int) $depart ?>" data-pages="<?= $L('Passeport fermé|Identité|Compétences|Tampons|Réalisations|Confiance|Partager', 'Passport closed|Identity|Skills|Stamps|Work|Trust|Share') ?>"
     data-ouvrir="<?= $L('Ouvrir le passeport', 'Open the passport') ?>" data-fermer="<?= $L('Fermer le passeport', 'Close the passport') ?>">
    <div class="pass-scene">
        <div class="pass-livre">
            <!-- Fond du passeport : QR code et réglages -->
            <section class="pass-face pass-fond pass-fond-<?= e($etat) ?>" data-face="6" aria-label="<?= $L('Partager', 'Share') ?>">
<?php if ($etat === 'attente'): ?>
                <h2><?= $L('Bientôt prêt', 'Almost ready') ?></h2>
                <p><?= $L('Votre compte attend la validation d\'un administrateur. Vous pourrez ensuite activer votre Pass et obtenir votre QR code.', 'Your account is waiting for an administrator to approve it. You can then turn on your Pass and get your QR code.') ?></p>
<?php elseif ($etat === 'inactif'): ?>
                <h2><?= $L('Partagez votre Pass', 'Share your Pass') ?></h2>
                <p><?= $L('Activez-le pour obtenir votre QR code et le lien de votre carte NFC.', 'Turn it on to get your QR code and the link for your NFC card.') ?></p>
                <p><?= $L('Toute personne qui a le lien verra les pages de ce passeport : nom, ville, compétences, missions réussies et avis. Jamais votre email ni votre téléphone.', 'Anyone with the link will see the pages of this passport: name, city, skills, completed missions and reviews. Never your email or phone number.') ?></p>
                <form method="post" action="index.php?page=mahara-pass-reglage">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" name="action" value="activer" class="pass-basculer"><?= $L('Activer mon Pass', 'Turn on my Pass') ?></button>
                </form>
<?php else: ?>
                <h2><?= $L('Scannez, il s\'ouvre', 'Scan to open') ?></h2>
<?php if ($qr !== null): ?>
                <div class="pass-qr"><?= $qr ?></div>
<?php endif; ?>
<?php if ($etat === 'actif'): ?>
                <label class="pass-lien"><?= $L('Lien pour votre carte NFC', 'Link for your NFC card') ?>
                    <span><input type="text" readonly value="<?= e($lien) ?>"><button type="button" data-pass-copier data-copie="<?= $L('Copié', 'Copied') ?>"><?= $L('Copier', 'Copy') ?></button></span></label>
                <form method="post" action="index.php?page=mahara-pass-reglage" class="pass-reglages">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" name="action" value="changer" data-confirm="<?= $L('Changer le code ? L\'ancien QR code et l\'ancienne carte NFC ne marcheront plus.', 'Change the code? The old QR code and NFC card will stop working.') ?>"><?= $L('Changer le code', 'Change code') ?></button>
                    <button type="submit" name="action" value="desactiver"><?= $L('Désactiver', 'Turn off') ?></button>
                </form>
<?php elseif ($etat === 'specimen'): ?>
                <p class="pass-note"><?= $L('Ce code ouvre le passeport spécimen. Chaque étudiant connecté peut activer le sien.', 'This code opens the specimen passport. Every signed-in student can turn on their own.') ?></p>
<?php else: ?>
                <p class="pass-note"><?= $L('Compétences, missions et avis enregistrés sur Mahara.', 'Skills, missions and reviews recorded on Mahara.') ?></p>
<?php endif; ?>
<?php endif; ?>
            </section>

            <div class="pass-feuille" data-feuille="2">
                <section class="pass-face pass-recto" data-face="4" aria-label="<?= $L('Réalisations', 'Work') ?>">
                    <h2><?= $L('Réalisations', 'Work') ?></h2>
<?php if ($pass['realisations'] === []): ?>
                    <p class="pass-vide"><?= $L('Ajoutez une réalisation à votre portfolio : elle apparaîtra ici.', 'Add a project to your portfolio and it will show up here.') ?></p>
<?php endif; ?>
                    <ul class="pass-realisations">
<?php foreach ($pass['realisations'] as $r): ?>
                        <li><?php if ($r['image'] !== null): ?><img src="<?= e($r['image']) ?>" alt=""><?php else: ?><span class="pass-sans-image"><?= e(mb_substr($r['titre'], 0, 1)) ?></span><?php endif; ?>
                            <span><strong><?= e($r['titre']) ?></strong><?= e($r['competence']) ?></span></li>
<?php endforeach; ?>
                    </ul>
                </section>
                <section class="pass-face pass-verso" data-face="5" aria-label="<?= $L('Confiance', 'Trust') ?>">
                    <h2><?= $L('Confiance', 'Trust') ?></h2>
                    <p class="pass-score"><strong><?= (int) $c['score'] ?></strong>/100</p>
                    <p class="pass-score-libelle"><?= e($c['libelle']) ?></p>
                    <dl class="pass-infos">
                        <div><dt><?= $L('Missions réussies', 'Missions completed') ?></dt><dd><?= (int) $c['reussies'] ?></dd></div>
                        <div><dt><?= $L('Avis de clients', 'Client reviews') ?></dt><dd><?= (int) $c['nb_avis'] ?><?= $c['moyenne'] !== null ? ' · ' . e(number_format((float) $c['moyenne'], 1, ',', '')) . '/5' : '' ?></dd></div>
                    </dl>
<?php if ($pass['avis'] !== null): ?>
                    <blockquote class="pass-avis"><p>« <?= e(mb_strimwidth($pass['avis']['commentaire'], 0, 120, '…')) ?> »</p><footer><?= e($pass['avis']['client']) ?></footer></blockquote>
<?php endif; ?>
                </section>
            </div>

            <div class="pass-feuille" data-feuille="1">
                <section class="pass-face pass-recto" data-face="2" aria-label="<?= $L('Compétences', 'Skills') ?>">
                    <h2><?= $L('Compétences', 'Skills') ?></h2>
<?php if ($pass['competences'] === []): ?>
                    <p class="pass-vide"><?= $L('Vos compétences viennent de votre portfolio.', 'Your skills come from your portfolio.') ?></p>
<?php endif; ?>
                    <ul class="pass-competences">
<?php foreach ($pass['competences'] as $k): $nb = (int) $k['nb']; ?>
                        <li><strong><?= e($k['nom']) ?></strong>
                            <span class="pass-points" aria-hidden="true"><?php for ($i = 1; $i <= 5; $i++): ?><i<?= $i <= $nb ? ' class="plein"' : '' ?>></i><?php endfor; ?></span>
                            <small><?= $nb ?> <?= $nb > 1 ? $L('réalisations au portfolio', 'portfolio projects') : $L('réalisation au portfolio', 'portfolio project') ?></small></li>
<?php endforeach; ?>
                    </ul>
                </section>
                <section class="pass-face pass-verso" data-face="3" aria-label="<?= $L('Tampons', 'Stamps') ?>">
                    <h2><?= $L('Tampons', 'Stamps') ?></h2>
<?php if ($pass['tampons'] === []): ?>
                    <p class="pass-vide"><?= $L('Votre première mission réussie laissera un tampon ici.', 'Your first completed mission will leave a stamp here.') ?></p>
<?php endif; ?>
                    <ul class="pass-tampons">
<?php foreach ($pass['tampons'] as $i => $t): ?>
                        <li class="tampon tampon-<?= e($t['type']) ?>">
<?php if ($t['type'] === 'mission'): ?>
                            <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="58"/><circle cx="60" cy="60" r="55" class="fin"/><circle cx="60" cy="60" r="41" class="fin"/>
                                <g transform="rotate(84 60 60)"><path id="tampon-arc-<?= $i ?>" class="arc" d="M60 105.500a45.500 45.500 0 1 1 .1 0"/><text><textPath href="#tampon-arc-<?= $i ?>" textLength="276"><?= mb_strtoupper($types['mission']) ?> ★ MAHARA ★ </textPath></text></g></svg>
                            <small class="pass-lecteur"><?= $types['mission'] ?></small>
<?php else: ?>
                            <small><?= $types[$t['type']] ?></small>
<?php endif; ?>
                            <strong><?= e(mb_strimwidth($t['titre'], 0, 40, '…')) ?></strong><time><?= e(dateFr($t['date'])) ?></time></li>
<?php endforeach; ?>
                    </ul>
                </section>
            </div>

            <div class="pass-feuille" data-feuille="0">
                <section class="pass-face pass-recto pass-couverture" data-face="0">
                    <button type="button" data-pass-basculer aria-label="<?= $L('Ouvrir le passeport', 'Open the passport') ?>">
                        <span class="pass-marque">Mahara Pass</span>
                        <?php require __DIR__ . '/chapeau.php'; ?>
                        <span class="pass-sous-titre"><?= $L('Passeport de compétences', 'Skills passport') ?></span>
                    </button>
                </section>
                <section class="pass-face pass-verso pass-identite" data-face="1" aria-label="<?= $L('Identité', 'Identity') ?>">
                    <h2><?= $L('Identité', 'Identity') ?></h2>
                    <div class="pass-haut">
                        <?= avatar($pass['id'], $pass['prenom'], $pass['nom'], 'pass-photo') ?>
                        <p><span class="pass-prenom"><?= e($pass['prenom']) ?></span><span class="pass-nom"><?= e($pass['nom']) ?></span>
<?php if ($c['verifie']): ?>
                            <span class="pass-verifie"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.500l4.500 4.500L19 7.500"/></svg><?= $L('Carte étudiante vérifiée', 'Student card verified') ?></span>
<?php endif; ?></p>
                    </div>
                    <dl class="pass-infos">
                        <div><dt><?= $L('Ville', 'City') ?></dt><dd><?= e($pass['ville']) ?></dd></div>
                        <div><dt><?= $L('Niveau', 'Level') ?></dt><dd><?= e($pass['niveau']) ?></dd></div>
                        <div><dt><?= $L('Membre depuis', 'Member since') ?></dt><dd><?= e(dateFr($pass['depuis'])) ?></dd></div>
                    </dl>
<?php if ($pass['specimen']): ?>
                    <p class="pass-specimen" aria-hidden="true"><?= $L('Spécimen', 'Specimen') ?></p>
<?php endif; ?>
                    <p class="pass-mrz" aria-hidden="true"><?= e(str_pad(substr('MAHARA<' . $mrz, 0, 28), 28, '<')) ?><br><?= $pass['specimen'] ? 'SPECIMEN<<<<<<<<<<<<<<<<<<<<' : e(str_pad('PASS<' . date('Y'), 28, '<')) ?></p>
                    <p class="pass-note"><?= $pass['specimen'] ? $L('Spécimen : personne fictive. ', 'Specimen: fictional person. ') : '' ?><?= $L('Ce n\'est pas une pièce d\'identité.', 'This is not an identity document.') ?></p>
                </section>
            </div>
        </div>
    </div>

    <div class="pass-commandes">
        <button type="button" class="pass-fleche" data-pass-pas="-1" aria-label="<?= $L('Page précédente', 'Previous page') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button type="button" class="pass-basculer" data-pass-basculer data-pass-texte><?= $L('Ouvrir le passeport', 'Open the passport') ?></button>
        <button type="button" class="pass-fleche" data-pass-pas="1" aria-label="<?= $L('Page suivante', 'Next page') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    </div>
    <p class="pass-page-courante" data-pass-statut role="status"></p>
</div>
