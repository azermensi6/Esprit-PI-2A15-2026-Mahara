/* ==========================================================
   Mahara · Google Maps sur les missions
     [data-carte-mission] : affiche le lieu (point exact ou zone ≈ 1 km), la position de l'utilisateur,
                            la distance et le lien d'itinéraire Google Maps
     [data-carte-choix]   : publier une mission « sur place » : cliquer / déplacer le repère, ma position, chercher l'adresse
   Avec une clé API (back office > Paramètres du site) : carte interactive (Maps JavaScript API).
   Sans clé : carte Google intégrée simple + mêmes calculs de distance et d'itinéraire.
   La position de l'utilisateur reste dans le navigateur : elle n'est jamais envoyée à Mahara.
   ========================================================== */
(function () {
  'use strict';

  var chargement = null;

  /* ---------- Accord du visiteur (cookies.js) : rien n'est demandé à Google avant ---------- */
  function accord() { return !!(window.MaharaCookies && window.MaharaCookies.autorise('cartes')); }

  // Appelle afficher() quand la carte est acceptée, bloquer() quand elle est refusée ; suit les changements d'avis
  function avecAccord(zone, afficher, bloquer) {
    var visible = null, role = zone.getAttribute('role');
    function mettreAJour() {
      var oui = accord();
      if (oui === visible) return;
      visible = oui;
      zone.innerHTML = '';
      zone.classList.toggle('carte-attente', !oui);
      if (oui) {
        if (role) zone.setAttribute('role', role);
        afficher();
        return;
      }
      zone.setAttribute('role', 'group');                    // role="img" cacherait le bouton aux lecteurs d'écran
      if (bloquer) bloquer();
      var p = document.createElement('p');
      p.textContent = 'La carte vient de Google Maps, qui peut déposer des cookies. Elle s\'affiche seulement si vous l\'acceptez.';
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'btn btn-dark';
      b.textContent = 'Accepter et afficher la carte';
      b.addEventListener('click', function () { window.MaharaCookies.enregistrer('cartes'); });
      zone.appendChild(p);
      if (window.MaharaCookies) zone.appendChild(b);
    }
    document.addEventListener('mahara:cookies', mettreAJour);
    mettreAJour();
  }

  function chargerGoogleMaps(cle) {
    if (window.google && window.google.maps && window.google.maps.Map) return Promise.resolve(window.google.maps);
    if (!chargement) {
      chargement = new Promise(function (ok, ko) {
        window.__maharaCarte = function () { ok(window.google.maps); };
        window.gm_authFailure = function () { ko(new Error('cle')); };    // clé refusée par Google
        var s = document.createElement('script');
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(cle) +
                '&callback=__maharaCarte&loading=async&v=weekly&language=fr&region=TN';
        s.async = true;
        s.onerror = function () { ko(new Error('reseau')); };
        document.head.appendChild(s);
      });
    }
    return chargement;
  }

  // Carte Google intégrée (fonctionne sans clé API)
  function carteIntegree(zone, lat, lng, zoom) {
    if (!accord()) return;
    var f = zone.querySelector('iframe');
    if (!f) {
      f = document.createElement('iframe');
      f.loading = 'lazy';
      f.referrerPolicy = 'no-referrer-when-downgrade';
      f.title = 'Carte Google Maps';
      zone.innerHTML = '';
      zone.appendChild(f);
    }
    f.src = 'https://maps.google.com/maps?q=' + lat + ',' + lng + '&z=' + zoom + '&output=embed&hl=fr';
  }

  function distanceKm(a, b) {
    var R = 6371, rad = Math.PI / 180;
    var dLat = (b.lat - a.lat) * rad, dLng = (b.lng - a.lng) * rad;
    var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return 2 * R * Math.asin(Math.sqrt(h));
  }
  function formatKm(km) {
    return km < 1 ? Math.round(km * 1000) + ' m' : km.toLocaleString('fr-FR', { maximumFractionDigits: km < 10 ? 1 : 0 }) + ' km';
  }

  function maPosition() {
    return new Promise(function (ok, ko) {
      if (!navigator.geolocation) { ko(new Error('Votre navigateur ne permet pas la géolocalisation.')); return; }
      navigator.geolocation.getCurrentPosition(function (p) {
        ok({ lat: p.coords.latitude, lng: p.coords.longitude, precision: p.coords.accuracy });
      }, function (e) {
        ko(new Error(e.code === 1 ? 'Localisation refusée : autorisez-la dans la barre d\'adresse du navigateur.' :
                     'Position introuvable pour le moment. Réessayez.'));
      }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    });
  }
  function dejaAutorise() {
    if (!navigator.permissions || !navigator.permissions.query) return Promise.resolve(false);
    return navigator.permissions.query({ name: 'geolocation' }).then(function (r) { return r.state === 'granted'; }, function () { return false; });
  }

  /* ---------- Affichage du lieu d'une mission ---------- */
  function initAffichage(bloc) {
    var mission = { lat: parseFloat(bloc.getAttribute('data-lat')), lng: parseFloat(bloc.getAttribute('data-lng')) };
    var exact = bloc.getAttribute('data-exact') === '1';
    var cle = bloc.getAttribute('data-cle');
    var zone = bloc.querySelector('[data-carte-zone]');
    var bouton = bloc.querySelector('[data-ma-position]');
    var texte = bloc.querySelector('[data-carte-distance]');
    var lien = bloc.querySelector('[data-itineraire]');
    var carte = null, gm = null, repereMoi = null;

    function simple() { carteIntegree(zone, mission.lat, mission.lng, exact ? 16 : 14); }

    avecAccord(zone, function () {
      if (!cle) { simple(); return; }
      chargerGoogleMaps(cle).then(function (maps) {
        if (!accord()) return;
        gm = maps;
        carte = new maps.Map(zone, { center: mission, zoom: exact ? 15 : 14, mapTypeControl: false, streetViewControl: false, fullscreenControl: true });
        if (exact) {
          new maps.Marker({ position: mission, map: carte, title: bloc.getAttribute('data-titre') });
        } else {
          new maps.Circle({ center: mission, radius: 1000, map: carte, fillColor: '#F3852C', fillOpacity: 0.18, strokeColor: '#F3852C', strokeWeight: 2 });
        }
      }).catch(simple);
    }, function () { carte = gm = repereMoi = null; });

    function afficher(moi) {
      var km = distanceKm(moi, mission);
      texte.textContent = '📏 ' + (exact ? '' : '≈ ') + formatKm(km) + ' à vol d\'oiseau';
      lien.href = 'https://www.google.com/maps/dir/?api=1&origin=' + moi.lat.toFixed(5) + ',' + moi.lng.toFixed(5) +
                  '&destination=' + mission.lat + ',' + mission.lng;
      if (carte && gm) {
        if (repereMoi) repereMoi.setMap(null);
        repereMoi = new gm.Marker({
          position: moi, map: carte, title: 'Vous',
          icon: { path: gm.SymbolPath.CIRCLE, scale: 8, fillColor: '#1A73E8', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 3 }
        });
        var cadre = new gm.LatLngBounds();
        cadre.extend(moi); cadre.extend(mission);
        carte.fitBounds(cadre, 60);
      }
    }
    function localiser() {
      bouton.disabled = true;
      texte.textContent = 'Localisation…';
      maPosition().then(afficher).catch(function (e) { texte.textContent = e.message; })
        .then(function () { bouton.disabled = false; });
    }
    bouton.addEventListener('click', localiser);
    dejaAutorise().then(function (oui) { if (oui) localiser(); });   // pas de fenêtre surprise : seulement si déjà autorisé
  }

  /* ---------- Choix du lieu (publier une mission) ---------- */
  function initChoix(bloc) {
    var form = bloc.closest('form');
    var groupe = bloc.closest('[data-si-sur-place]');
    var cle = bloc.getAttribute('data-cle');
    var zone = bloc.querySelector('[data-carte-zone]');
    var lat = form.querySelector('[name="latitude"]'), lng = form.querySelector('[name="longitude"]');
    var adresse = form.querySelector('[name="adresse"]');
    var statut = form.querySelector('[data-choix-statut]');
    var centre = { lat: parseFloat(bloc.getAttribute('data-centre-lat')), lng: parseFloat(bloc.getAttribute('data-centre-lng')) };
    var zoomDepart = parseInt(bloc.getAttribute('data-centre-zoom'), 10);
    var carte = null, gm = null, repere = null, geocodeur = null, demarre = false;

    function point() {
      var a = parseFloat(lat.value), b = parseFloat(lng.value);
      return isFinite(a) && isFinite(b) ? { lat: a, lng: b } : null;
    }
    function dire(t) { if (statut) statut.textContent = t; }

    function placer(p, remplirAdresse) {
      lat.value = p.lat.toFixed(6);
      lng.value = p.lng.toFixed(6);
      if (carte && gm) {
        if (!repere) {
          repere = new gm.Marker({ position: p, map: carte, draggable: true, title: 'Lieu de la mission' });
          repere.addListener('dragend', function (e) { placer({ lat: e.latLng.lat(), lng: e.latLng.lng() }, true); });
        } else {
          repere.setPosition(p);
        }
        if (remplirAdresse && geocodeur) {
          geocodeur.geocode({ location: p }).then(function (r) {
            if (r.results && r.results[0]) adresse.value = r.results[0].formatted_address;
          }).catch(function () { /* Geocoding API non activée : l'adresse reste à saisir */ });
        }
      } else {
        carteIntegree(zone, p.lat, p.lng, 16);
      }
      dire('✓ Lieu placé.' + (carte ? ' Vous pouvez déplacer le repère.' : ''));
    }

    function demarrer() {
      if (demarre) return;
      demarre = true;
      avecAccord(zone, montrerCarte, function () {
        carte = gm = repere = geocodeur = null;
        dire('Sans la carte, utilisez votre position actuelle ou saisissez les coordonnées.');
      });
    }
    function montrerCarte() {
      var depart = point();
      if (cle) {
        chargerGoogleMaps(cle).then(function (maps) {
          if (!accord()) return;
          gm = maps;
          geocodeur = new maps.Geocoder();
          carte = new maps.Map(zone, { center: depart || centre, zoom: depart ? 16 : zoomDepart, mapTypeControl: false, streetViewControl: false, clickableIcons: false });
          carte.addListener('click', function (e) { placer({ lat: e.latLng.lat(), lng: e.latLng.lng() }, true); });
          if (depart) placer(depart, false);
        }).catch(function () {
          dire('Clé Google Maps refusée : carte simple utilisée (placez le lieu avec votre position ou les coordonnées).');
          carteIntegree(zone, (depart || centre).lat, (depart || centre).lng, depart ? 16 : zoomDepart);
        });
      } else {
        carteIntegree(zone, (depart || centre).lat, (depart || centre).lng, depart ? 16 : zoomDepart);
        dire('Utilisez votre position actuelle, ou saisissez les coordonnées (clic droit sur Google Maps → coordonnées).');
      }
    }

    // Afficher / masquer selon « à distance » / « sur place »
    Array.prototype.forEach.call(form.querySelectorAll('[data-lieu]'), function (radio) {
      radio.addEventListener('change', function () {
        var surPlace = form.querySelector('[data-lieu]:checked').value === 'sur_place';
        groupe.hidden = !surPlace;
        if (surPlace) demarrer();
      });
    });
    if (!groupe.hidden) demarrer();

    form.querySelector('[data-choix-ma-position]').addEventListener('click', function (e) {
      var b = e.currentTarget;
      b.disabled = true;
      dire('Localisation…');
      maPosition().then(function (p) {
        placer(p, true);
        if (carte) { carte.setCenter(p); carte.setZoom(17); }
        if (p.precision > 200) dire('✓ Position trouvée, précise à ' + Math.round(p.precision) + ' m : vérifiez le repère.');
      }).catch(function (err) { dire(err.message); }).then(function () { b.disabled = false; });
    });

    var chercher = form.querySelector('[data-chercher-adresse]');
    if (chercher) {
      chercher.addEventListener('click', function () {
        if (!accord()) { dire('Affichez d\'abord la carte Google, ou saisissez les coordonnées.'); return; }
        if (!geocodeur || adresse.value.trim().length < 3) { dire('Saisissez une adresse.'); return; }
        geocodeur.geocode({ address: adresse.value, componentRestrictions: { country: 'TN' } }).then(function (r) {
          var loc = r.results[0].geometry.location;
          placer({ lat: loc.lat(), lng: loc.lng() }, false);
          carte.setCenter(loc); carte.setZoom(17);
        }).catch(function () { dire('Adresse introuvable (ou Geocoding API non activée) : cliquez plutôt sur la carte.'); });
      });
    }

    // Coordonnées saisies à la main : mettre la carte à jour
    var minuteur = null;
    Array.prototype.forEach.call(form.querySelectorAll('[data-coord]'), function (champ) {
      champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(function () {
          var p = point();
          if (p) { placer(p, false); if (carte) carte.setCenter(p); }
        }, 600);
      });
    });

    // Sur place sans point choisi : on bloque l'envoi avec un message clair
    form.addEventListener('submit', function (e) {
      if (!groupe.hidden && !point()) {
        e.preventDefault();
        var err = form.querySelector('[data-erreur="lieu"]');
        if (err) err.textContent = 'Placez le lieu de la mission sur la carte (ou utilisez votre position).';
        bloc.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('[data-carte-mission]'), initAffichage);
    Array.prototype.forEach.call(document.querySelectorAll('[data-carte-choix]'), initChoix);
  });
})();
