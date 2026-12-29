<?php
// Assistant Mahara : bouton flottant et fenêtre de discussion (inclus par scripts.php, sur toutes les pages)
$aEn = langue() === 'en';
$aT = fn(string $fr, string $en): string => e($aEn ? $en : $fr);
$aRole = currentUser()['role'] ?? '';
$aSuggestions = [
    ''          => [['Comment ça marche ?', 'How does it work?'], ['Montre-moi des missions', 'Show me missions'], ['Quelles formations ?', 'Which courses?']],
    'etudiant'  => [['Trouvez-moi une mission', 'Find me a mission'], ['Où en sont mes candidatures ?', 'My applications status'], ['Je cherche un stage', 'I want an internship']],
    'client'    => [['Comment publier une mission ?', 'How do I post a mission?'], ['Où en sont mes missions ?', 'My status'], ['Comment marche le paiement ?', 'How does payment work?']],
    'recruteur' => [['Comment publier une offre ?', 'How do I post a job offer?'], ['Comment vérifier mon entreprise ?', 'How is my company verified?']],
    'admin'     => [['Montre-moi des missions', 'Show me missions'], ['Montre-moi des offres', 'Show me job offers']],
][$aRole] ?? [];
?>
    <!-- Assistant Mahara -->
    <link href="app/Views/front/assets/css/assistant.css?v=<?= @filemtime(__DIR__ . '/../assets/css/assistant.css') ?>" rel="stylesheet">
    <div class="assistant" data-assistant data-csrf="<?= e(\App\Controllers\AuthController::getCsrfToken()) ?>" data-membre="<?= (int) ($_SESSION['user_id'] ?? 0) ?>"
         data-copier="<?= $aT('Copier', 'Copy') ?>" data-copie="<?= $aT('Copié', 'Copied') ?>" data-panne="<?= $aT('Connexion perdue : réessayez.', 'Connection lost: try again.') ?>">
        <button type="button" class="assistant-bouton" data-ouvrir aria-expanded="false" aria-controls="assistant-fenetre">
            <svg class="icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 12h.01M13 12h.01M17 12h.01"/></svg>
            <span><?= $aT('Assistant', 'Assistant') ?></span>
        </button>
        <section class="assistant-fenetre" id="assistant-fenetre" role="dialog" aria-label="<?= $aT('Assistant Mahara', 'Mahara assistant') ?>" hidden>
            <header>
                <strong><?= $aT('Assistant Mahara', 'Mahara assistant') ?></strong>
                <button type="button" class="assistant-fermer" data-fermer aria-label="<?= $aT('Fermer', 'Close') ?>"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </header>
            <div class="assistant-onglets">
                <button type="button" data-onglet="discussion" aria-pressed="true"><?= $aT('Discussion', 'Chat') ?></button>
                <button type="button" data-onglet="cv" aria-pressed="false"><?= $aT('Mon CV', 'My CV') ?></button>
            </div>
            <div class="assistant-fil" data-fil aria-live="polite">
                <div class="assistant-bulle"><p><?= $aT('Bonjour' . ($aRole !== '' ? ' ' . currentUser()['prenom'] : '') . ' ! Que voulez-vous faire sur Mahara ?', 'Hello' . ($aRole !== '' ? ' ' . currentUser()['prenom'] : '') . '! What would you like to do on Mahara?') ?></p></div>
                <div class="assistant-liens" data-suggestions>
<?php foreach ($aSuggestions as [$fr, $en]): ?>
                    <button type="button" data-suggestion><?= $aT($fr, $en) ?></button>
<?php endforeach; ?>
                </div>
            </div>
            <form class="assistant-saisie" data-form-discussion>
                <label class="visually-hidden" for="assistant-message"><?= $aT('Votre message', 'Your message') ?></label>
                <textarea id="assistant-message" rows="1" maxlength="1000" placeholder="<?= $aT('Écrivez votre question', 'Type your question') ?>" required></textarea>
                <button type="submit" class="btn btn-primary btn-sm"><?= $aT('Envoyer', 'Send') ?></button>
            </form>
            <form class="assistant-cv" data-form-cv hidden>
                <label for="assistant-poste"><?= $aT('Poste visé (facultatif)', 'Target job (optional)') ?></label>
                <input id="assistant-poste" class="form-control" maxlength="120" placeholder="<?= $aT('Ex : stage développeur web', 'E.g. web developer internship') ?>">
                <label for="assistant-texte-cv"><?= $aT('Texte de votre CV', 'Text of your CV') ?></label>
                <textarea id="assistant-texte-cv" class="form-control" rows="9" minlength="40" maxlength="8000" required placeholder="<?= $aT('Copiez le texte de votre CV et collez-le ici', 'Copy the text of your CV and paste it here') ?>"></textarea>
                <div class="assistant-actions">
<?php if ($aRole === 'etudiant'): ?>
                    <button type="button" class="btn btn-outline btn-sm" data-brouillon><?= $aT('Partir de mon portfolio', 'Start from my portfolio') ?></button>
<?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-sm"><?= $aT('Améliorer mon CV', 'Improve my CV') ?></button>
                </div>
            </form>
            <p class="assistant-erreur" data-erreur role="alert"></p>
            <p class="assistant-note"><?= $aT("L'assistant peut se tromper. N'envoyez ni mot de passe ni numéro de carte.", 'The assistant can make mistakes. Never send passwords or card numbers.') ?></p>
        </section>
    </div>
    <script src="app/Views/front/assets/js/assistant.js?v=<?= @filemtime(__DIR__ . '/../assets/js/assistant.js') ?>"></script>
