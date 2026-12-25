<?php
/**
 * Métier avancé · choix du lieu d'une mission (publier-mission) : à distance, ou sur place avec Google Maps.
 * Reçoit : $old (lieu, latitude, longitude, adresse, ville), $errors, $cle (clé API Google Maps, '' = sans clé)
 */
use App\Models\Tunisie;
$surPlace = ($old['lieu'] ?? 'distance') === 'sur_place';
$centre = ['lat' => 34.0, 'lng' => 9.6, 'zoom' => 6];                     // toute la Tunisie
if (Tunisie::connue($old['ville'] ?? '')) {
    $v = Tunisie::VILLES[Tunisie::cle($old['ville'])];
    $centre = ['lat' => $v[1], 'lng' => $v[2], 'zoom' => 13];
}
?>
                    <div class="form-group full">
                        <span class="label-groupe" style="display:block;font-weight:800;margin-bottom:8px">Lieu de la mission</span>
                        <div class="choix-type">
                            <input type="radio" id="lieu-distance" name="lieu" value="distance" <?= $surPlace ? '' : 'checked' ?> data-lieu><label for="lieu-distance">💻 À distance</label>
                            <input type="radio" id="lieu-place" name="lieu" value="sur_place" <?= $surPlace ? 'checked' : '' ?> data-lieu><label for="lieu-place">📍 Sur place (adresse précise)</label>
                        </div>
                        <div class="choix-lieu" data-si-sur-place <?= $surPlace ? '' : 'hidden' ?>>
                            <div class="carte-choix" data-carte-choix data-cle="<?= e($cle) ?>"
                                 data-centre-lat="<?= e((string) $centre['lat']) ?>" data-centre-lng="<?= e((string) $centre['lng']) ?>" data-centre-zoom="<?= (int) $centre['zoom'] ?>">
                                <div class="carte-zone" data-carte-zone role="application" aria-label="Carte : cliquez pour placer le lieu de la mission"></div>
                            </div>
                            <div class="carte-outils">
                                <button type="button" class="btn btn-outline btn-sm" data-choix-ma-position>📍 Utiliser ma position actuelle</button>
                                <span class="carte-distance" data-choix-statut aria-live="polite"><?= $cle !== '' ? 'Cliquez sur la carte ou déplacez le repère.' : '' ?></span>
                            </div>
                            <div class="form-grid" style="margin-top:10px">
                                <div class="form-group full">
                                    <label for="adresse">Adresse <small class="text-muted">(rue, quartier, repère)</small></label>
                                    <div style="display:flex;gap:8px">
                                        <input id="adresse" name="adresse" type="text" class="form-control" maxlength="255" placeholder="Ex. Rue de Marseille, Tunis" value="<?= e($old['adresse'] ?? '') ?>">
<?php if ($cle !== ''): ?>
                                        <button type="button" class="btn btn-outline btn-sm" data-chercher-adresse>Chercher</button>
<?php endif; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="latitude">Latitude</label>
                                    <input id="latitude" name="latitude" type="number" step="any" min="30.2" max="37.6" class="form-control" value="<?= e($old['latitude'] ?? '') ?>" data-coord>
                                </div>
                                <div class="form-group">
                                    <label for="longitude">Longitude</label>
                                    <input id="longitude" name="longitude" type="number" step="any" min="7.5" max="11.7" class="form-control" value="<?= e($old['longitude'] ?? '') ?>" data-coord>
                                </div>
                            </div>
                            <span class="form-help">🔒 Le lieu exact n'est montré qu'à l'étudiant que vous acceptez ; les autres voient une zone d'environ 1 km.</span>
                        </div>
<small class="form-error" data-erreur="lieu"><?= e($errors['lieu'] ?? '') ?></small>
                    </div>
