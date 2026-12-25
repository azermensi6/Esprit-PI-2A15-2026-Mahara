<?php
/**
 * Métier avancé · carte Google Maps d'une mission + position de l'utilisateur, distance et itinéraire.
 * Reçoit : $point (lat, lng, exact), $cle (clé API, '' = carte intégrée simple), $titreCarte, $adresseCarte (si exact)
 * La page doit appeler autoriserService('cartes') et charger assets/js/carte-google.js.
 */
$destination = $point['lat'] . ',' . $point['lng'];
?>
                    <div class="carte-mission" data-carte-mission data-lat="<?= e((string) $point['lat']) ?>" data-lng="<?= e((string) $point['lng']) ?>"
                         data-exact="<?= $point['exact'] ? '1' : '0' ?>" data-cle="<?= e($cle) ?>" data-titre="<?= e($titreCarte ?? 'Mission') ?>">
                        <div class="carte-zone" data-carte-zone role="img" aria-label="Carte du lieu de la mission"></div>
                        <div class="carte-outils">
                            <button type="button" class="btn btn-outline btn-sm" data-ma-position>📍 Ma position</button>
                            <span class="carte-distance" data-carte-distance aria-live="polite"></span>
                            <a class="btn btn-primary btn-sm" data-itineraire target="_blank" rel="noopener noreferrer"
                               href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e(urlencode($destination)) ?>">🧭 Itinéraire</a>
                        </div>
<?php if ($point['exact']): ?>
                        <p class="form-help">📌 Lieu exact<?= !empty($adresseCarte) ? ' : <strong>' . e($adresseCarte) . '</strong>' : '' ?></p>
<?php else: ?>
                        <p class="form-help">🟠 Zone approximative (≈ 1 km) : l'adresse exacte est communiquée quand votre candidature est acceptée.</p>
<?php endif; ?>
                        <p class="form-help">🔒 Votre position sert seulement à calculer la distance, dans votre navigateur : Mahara ne l'enregistre pas.</p>
                    </div>
