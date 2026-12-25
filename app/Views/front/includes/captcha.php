<?php
/**
 * Détecteur d'humain (métier avancé) : image du code + champ de saisie + champ piège invisible.
 * À inclure dans un formulaire. Le code est vérifié par App\Models\Securite::verifierCaptcha().
 */
?>
                <div class="form-group captcha-groupe" style="margin-bottom:16px">
                    <label for="captcha">Vérification : recopiez le code</label>
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:8px">
                        <img src="index.php?page=captcha&amp;t=<?= time() ?>" alt="Code de vérification à recopier" width="220" height="72" data-captcha-image style="border-radius:10px;border:1px solid var(--border)">
                        <button type="button" class="btn btn-outline btn-sm" data-captcha-nouveau>Autre code</button>
                    </div>
                    <input id="captcha" name="captcha" type="text" class="form-control" maxlength="5" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="5 caractères" required>
                </div>
                <!-- Champ piège : invisible pour un humain, rempli par les robots -->
                <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
                    <label for="site_web">Ne pas remplir</label>
                    <input id="site_web" name="site_web" type="text" tabindex="-1" autocomplete="off">
                </div>
