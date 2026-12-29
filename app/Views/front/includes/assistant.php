<?php
// Assistant Mahara : bouton flottant et fenêtre de discussion (inclus par scripts.php, sur toutes les pages)
$aEn = langue() === 'en';
$aT = fn(string $fr, string $en): string => e($aEn ? $en : $fr);
$aRole = currentUser()['role'] ?? '';
$aSuggestions = [
    ''          => [['Comment ça marche ?', 'How does it work?'], ['Montre-moi des missions', 'Show me missions'], ['Quelles formations ?', 'Which courses?'], ['Chnowa Mahara ?', 'Chnowa Mahara ?']],
    'etudiant'  => [['Trouvez-moi une mission', 'Find me a mission'], ['Où en sont mes candidatures ?', 'My applications status'], ['Je cherche un stage', 'I want an internship'], ['Nlawej 3la 5edma', 'Nlawej 3la 5edma']],
    'client'    => [['Comment publier une mission ?', 'How do I post a mission?'], ['Où en sont mes missions ?', 'My status'], ['Comment marche le paiement ?', 'How does payment work?'], ['Kifeh nanchar mission ?', 'Kifeh nanchar mission ?']],
    'recruteur' => [['Comment publier une offre ?', 'How do I post a job offer?'], ['Comment vérifier mon entreprise ?', 'How is my company verified?'], ['Kifeh nanchar offre ?', 'Kifeh nanchar offre ?']],
    'admin'     => [['Montre-moi des missions', 'Show me missions'], ['Montre-moi des offres', 'Show me job offers']],
][$aRole] ?? [];
?>
    <!-- Assistant Mahara -->
    <link href="app/Views/front/assets/css/assistant.css?v=<?= @filemtime(__DIR__ . '/../assets/css/assistant.css') ?>" rel="stylesheet">
    <div class="assistant" data-assistant data-csrf="<?= e(\App\Controllers\AuthController::getCsrfToken()) ?>" data-membre="<?= (int) ($_SESSION['user_id'] ?? 0) ?>"
         data-copier="<?= $aT('Copier', 'Copy') ?>" data-copie="<?= $aT('Copié', 'Copied') ?>" data-langue="<?= $aEn ? 'en-US' : 'fr-FR' ?>"
         data-ecouter="<?= $aT('Écouter', 'Listen') ?>" data-arreter="<?= $aT('Arrêter', 'Stop') ?>" data-parlez="<?= $aT('Parlez maintenant…', 'Speak now…') ?>"
         data-micro-refuse="<?= $aT('Autorisez le micro dans votre navigateur.', 'Allow the microphone in your browser.') ?>"
         data-micro-panne="<?= $aT('La reconnaissance vocale ne répond pas : vérifiez votre connexion ou écrivez votre question.', 'Speech recognition is not responding: check your connection or type your question.') ?>"
         data-micro-vide="<?= $aT("Je n'ai rien entendu, réessayez.", 'I heard nothing, try again.') ?>"
         data-sans-voix="<?= $aT("Aucune voix arabe sur ce navigateur : essayez avec Microsoft Edge.", 'No Arabic voice in this browser: try Microsoft Edge.') ?>" data-panne="<?= $aT('Connexion perdue : réessayez.', 'Connection lost: try again.') ?>">
        <button type="button" class="assistant-bouton" data-ouvrir aria-expanded="false" aria-controls="assistant-fenetre">
            <i class="assistant-logo" aria-hidden="true"></i>
            <span><?= $aT('Assistant', 'Assistant') ?></span>
        </button>
        <section class="assistant-fenetre" id="assistant-fenetre" role="dialog" aria-label="<?= $aT('Assistant Mahara', 'Mahara assistant') ?>" hidden>
            <header>
                <i class="assistant-logo" aria-hidden="true"></i>
                <p class="assistant-titre"><strong><?= $aT('Assistant Mahara', 'Mahara assistant') ?></strong><span>Français, derja, English</span></p>
                <button type="button" class="assistant-fermer" data-fermer aria-label="<?= $aT('Fermer', 'Close') ?>"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </header>
            <div class="assistant-onglets">
                <button type="button" data-onglet="discussion" aria-pressed="true"><?= $aT('Discussion', 'Chat') ?></button>
                <button type="button" data-onglet="cv" aria-pressed="false"><?= $aT('Mon CV', 'My CV') ?></button>
            </div>
            <div class="assistant-fil" data-fil aria-live="polite">
                <div class="assistant-bulle"><p><?= $aT('Bonjour' . ($aRole !== '' ? ' ' . currentUser()['prenom'] : '') . ' ! Que voulez-vous faire sur Mahara ?', 'Hello' . ($aRole !== '' ? ' ' . currentUser()['prenom'] : '') . '! What would you like to do on Mahara?') ?></p></div>
                <div class="assistant-suggestions" data-suggestions>
<?php foreach ($aSuggestions as [$fr, $en]): ?>
                    <button type="button" data-suggestion><?= $aT($fr, $en) ?></button>
<?php endforeach; ?>
                </div>
            </div>
            <form class="assistant-saisie" data-form-discussion>
                <label class="visually-hidden" for="assistant-message"><?= $aT('Votre message', 'Your message') ?></label>
                <textarea id="assistant-message" dir="auto" rows="1" maxlength="1000" placeholder="<?= $aT('Votre question…', 'Your question…') ?>" required></textarea>
                <div class="assistant-outils">
                    <!-- Assistant vocal : affiché par assistant.js seulement si le navigateur sait le faire -->
                    <div class="assistant-voix" data-voix hidden>
                        <label class="visually-hidden" for="assistant-langue-voix"><?= $aT('Langue parlée', 'Spoken language') ?></label>
                        <select id="assistant-langue-voix" data-langue-voix title="<?= $aT('Langue parlée', 'Spoken language') ?>">
                            <option value="fr-FR">Français</option>
                            <option value="ar-TN">Derja (تونسي)</option>
                            <option value="en-US">English</option>
                        </select>
                        <span data-etat-voix role="status"></span>
                    </div>
                    <button type="button" class="assistant-rond assistant-micro" data-micro-assistant aria-pressed="false" aria-label="<?= $aT('Parler', 'Speak') ?>" title="<?= $aT('Parler', 'Speak') ?>" hidden>
                        <svg class="icon" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"/></svg>
                    </button>
                    <button type="submit" class="assistant-rond assistant-envoyer" aria-label="<?= $aT('Envoyer', 'Send') ?>" title="<?= $aT('Envoyer', 'Send') ?>">
                        <svg class="icon" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>
                    </button>
                </div>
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
