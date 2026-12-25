/* ==========================================================
   Mahara · Hero 3D de l'accueil (WebGL pur, aucune bibliothèque)
   Un nuage de particules qui se transforme :
     1. toque de diplômé (l'étudiant)
     2. ordinateur + flèche montante (ses compétences)
     3. carte de la Tunisie (les missions ouvertes, par ville)
   - survol : les particules s'écartent de la souris puis reviennent
   - clic : explosion et passage à la forme suivante
   - données : data-villes = {"ville": nombre de missions} (PageController::missionsParVille)
   - repli : sans WebGL, la classe .morph-off réaffiche la carte de mission
   ========================================================== */
(function () {
  'use strict';

  var wrap = document.getElementById('mahara-morph');
  if (!wrap) return;
  var hero = wrap.closest('.hero-morph');
  function fallback() { if (hero) hero.classList.add('morph-off'); }

  var canvas = document.createElement('canvas');
  var gl = canvas.getContext('webgl', { alpha: true, antialias: true, premultipliedAlpha: false }) ||
           canvas.getContext('experimental-webgl', { alpha: true, premultipliedAlpha: false });
  if (!gl) { fallback(); return; }
  wrap.appendChild(canvas);

  // ---------------- Réglages ----------------
  var COUNT = window.innerWidth < 992 ? 9000 : 14000;  // nombre de particules des formes
  var RAIN = 1200;                                     // particules en réserve pour la pluie « nouvelle mission »
  var TOTAL = COUNT + RAIN;
  var POLL_SECONDES = 10, POLL_MAX_MINUTES = 20;       // vérification des nouvelles missions
  var DURATION = 5;                                    // secondes par forme
  var MAX_VILLES = 7;                                  // étiquettes affichées sur la carte
  var FOV = 35 * Math.PI / 180, CAM_Z = 11, POINT_SIZE = 0.055;
  var CAPTIONS = [
    ['01 · Étudiant', 'Vous avez un talent'],
    ['02 · Compétences', 'Vous le transformez en revenu'],
    ['03 · Missions', 'Près de chez vous, partout en Tunisie']
  ];

  // ---------------- Petite bibliothèque de maths 3D ----------------
  // matrices 4x4 en colonnes (comme WebGL)
  function matRot(rx, ry, rz) {           // rotation d'Euler dans l'ordre X, Y, Z
    var a = Math.cos(rx), b = Math.sin(rx), c = Math.cos(ry), d = Math.sin(ry), e = Math.cos(rz), f = Math.sin(rz);
    var ae = a * e, af = a * f, be = b * e, bf = b * f;
    return [c * e, af + be * d, bf - ae * d, 0,
            -c * f, ae - bf * d, be + af * d, 0,
            d, -b * c, a * c, 0,
            0, 0, 0, 1];
  }
  function mat(rx, ry, rz, x, y, z, s) {  // rotation + échelle + translation
    var m = matRot(rx || 0, ry || 0, rz || 0); s = s || 1;
    for (var i = 0; i < 11; i++) if (i % 4 !== 3) m[i] *= s;
    m[12] = x || 0; m[13] = y || 0; m[14] = z || 0;
    return m;
  }
  function mul(a, b) {
    var o = new Array(16);
    for (var c = 0; c < 4; c++) for (var r = 0; r < 4; r++) {
      o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3];
    }
    return o;
  }
  function apply(m, p) {
    return [m[0] * p[0] + m[4] * p[1] + m[8] * p[2] + m[12],
            m[1] * p[0] + m[5] * p[1] + m[9] * p[2] + m[13],
            m[2] * p[0] + m[6] * p[1] + m[10] * p[2] + m[14]];
  }
  function perspective(fov, aspect, near, far) {
    var f = 1 / Math.tan(fov / 2), nf = 1 / (near - far);
    return [f / aspect, 0, 0, 0, 0, f, 0, 0, 0, 0, (far + near) * nf, -1, 0, 0, 2 * far * near * nf, 0];
  }
  function lerp3(a, b, k) { return [a[0] + (b[0] - a[0]) * k, a[1] + (b[1] - a[1]) * k, a[2] + (b[2] - a[2]) * k]; }
  function dist3(a, b) { var x = a[0] - b[0], y = a[1] - b[1], z = a[2] - b[2]; return Math.sqrt(x * x + y * y + z * z); }
  function hex(h) { return [(h >> 16 & 255) / 255, (h >> 8 & 255) / 255, (h & 255) / 255]; }
  function smoothstep(x, a, b) { var t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); }

  // ---------------- Couleurs (palette Mahara) ----------------
  var NAVY = hex(0x1C335F), NAVY2 = hex(0x2B4A7E), BLUE = hex(0x2675B8),
      LIGHT = hex(0x6FA8DC), ORANGE = hex(0xF3852C), METAL = hex(0x9FB3C8);

  // ---------------- Villes (mêmes coordonnées que OffreController::VILLES_TN :
  //  les 4 villes du Grand Tunis sont un peu écartées pour rester lisibles) ----------------
  var VILLES_TN = {
    'tunis': ['Tunis', 36.81, 10.18], 'ariana': ['Ariana', 37.10, 10.36], 'ben arous': ['Ben Arous', 36.58, 10.33],
    'manouba': ['Manouba', 36.86, 9.90], 'nabeul': ['Nabeul', 36.45, 10.74], 'hammamet': ['Hammamet', 36.40, 10.62],
    'zaghouan': ['Zaghouan', 36.40, 10.14], 'bizerte': ['Bizerte', 37.27, 9.87], 'beja': ['Béja', 36.73, 9.18],
    'jendouba': ['Jendouba', 36.50, 8.78], 'kef': ['Le Kef', 36.18, 8.71], 'siliana': ['Siliana', 36.08, 9.37],
    'sousse': ['Sousse', 35.83, 10.64], 'monastir': ['Monastir', 35.77, 10.83], 'mahdia': ['Mahdia', 35.50, 11.06],
    'kairouan': ['Kairouan', 35.68, 10.10], 'kasserine': ['Kasserine', 35.17, 8.84], 'sidi bouzid': ['Sidi Bouzid', 35.04, 9.49],
    'sfax': ['Sfax', 34.74, 10.76], 'gafsa': ['Gafsa', 34.42, 8.78], 'tozeur': ['Tozeur', 33.92, 8.13],
    'kebili': ['Kébili', 33.70, 8.97], 'gabes': ['Gabès', 33.88, 10.10], 'medenine': ['Médenine', 33.35, 10.50],
    'djerba': ['Djerba', 33.88, 10.86], 'zarzis': ['Zarzis', 33.50, 11.11], 'tataouine': ['Tataouine', 32.93, 10.45]
  };
  var ALIAS_VILLES = {
    'le kef': 'kef', 'la manouba': 'manouba', 'manubah': 'manouba', 'sidi bou zid': 'sidi bouzid',
    'houmt souk': 'djerba', 'jerba': 'djerba', 'kassrine': 'kasserine', 'gabes ville': 'gabes'
  };
  function cleVille(v) {
    v = String(v).toLowerCase().trim().normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[-']/g, ' ').replace(/\s+/g, ' ');
    return ALIAS_VILLES[v] || v;
  }

  // Missions ouvertes par ville, venant de PHP
  var brut = {};
  try { brut = JSON.parse(wrap.getAttribute('data-villes') || '{}') || {}; } catch (e) { brut = {}; }
  var compte = {};
  Object.keys(brut).forEach(function (v) {
    var k = cleVille(v);
    if (VILLES_TN[k]) compte[k] = (compte[k] || 0) + (parseInt(brut[v], 10) || 0);
  });
  var CITIES = Object.keys(compte)
    .sort(function (a, b) { return compte[b] - compte[a]; })
    .slice(0, MAX_VILLES)
    .map(function (k) { return { name: VILLES_TN[k][0], lat: VILLES_TN[k][1], lon: VILLES_TN[k][2], n: compte[k] }; });
  if (CITIES.length === 0) {
    // aucune mission localisée : villes d'exemple, sans chiffre
    CITIES = ['tunis', 'sousse', 'sfax', 'bizerte', 'nabeul'].map(function (k) {
      return { name: VILLES_TN[k][0], lat: VILLES_TN[k][1], lon: VILLES_TN[k][2], n: null };
    });
  }

  // ---------------- Surfaces simples à échantillonner ----------------
  // chaque surface : { area, sample() -> [x,y,z] local, m: matrice, color: couleur ou fonction(point) }
  function box(w, h, d) {
    var faces = [[h * d, 0], [h * d, 1], [w * d, 2], [w * d, 3], [w * h, 4], [w * h, 5]];
    var area = 2 * (h * d + w * d + w * h);
    return { area: area, sample: function () {
      var r = Math.random() * area, i = 0;
      while (r > faces[i][0]) { r -= faces[i][0]; i++; }
      var u = Math.random() - 0.5, v = Math.random() - 0.5;
      switch (i) {
        case 0: return [w / 2, u * h, v * d];  case 1: return [-w / 2, u * h, v * d];
        case 2: return [u * w, h / 2, v * d];  case 3: return [u * w, -h / 2, v * d];
        case 4: return [u * w, v * h, d / 2];  default: return [u * w, v * h, -d / 2];
      }
    } };
  }
  function tube(rTop, rBot, h) {          // cylindre ouvert (côtés seulement)
    var slant = Math.sqrt(h * h + (rBot - rTop) * (rBot - rTop));
    return { area: Math.PI * (rTop + rBot) * slant, sample: function () {
      var t = Math.random(), a = Math.random() * Math.PI * 2, r = rBot + (rTop - rBot) * t;
      return [Math.cos(a) * r, -h / 2 + t * h, Math.sin(a) * r];
    } };
  }
  function cone(r, h) {                   // pointe en haut
    return { area: Math.PI * r * Math.sqrt(r * r + h * h), sample: function () {
      var t = Math.sqrt(Math.random()), a = Math.random() * Math.PI * 2;
      return [Math.cos(a) * r * t, h / 2 - t * h, Math.sin(a) * r * t];
    } };
  }
  function disk(r) {                      // disque horizontal
    return { area: Math.PI * r * r, sample: function () {
      var t = Math.sqrt(Math.random()) * r, a = Math.random() * Math.PI * 2;
      return [Math.cos(a) * t, 0, Math.sin(a) * t];
    } };
  }
  function plane(w, h) {                  // rectangle dans le plan XY
    return { area: w * h, sample: function () { return [(Math.random() - 0.5) * w, (Math.random() - 0.5) * h, 0]; } };
  }
  function part(shape, m, color) { shape.m = m; shape.color = color; return shape; }

  function writePoint(P, Cl, k, p, col, jitter) {
    var i = k * 3, j = 1 + (Math.random() - 0.5) * (jitter || 0.2);
    P[i] = p[0]; P[i + 1] = p[1]; P[i + 2] = p[2];
    Cl[i] = Math.min(1, col[0] * j); Cl[i + 1] = Math.min(1, col[1] * j); Cl[i + 2] = Math.min(1, col[2] * j);
  }
  // points répartis sur plusieurs surfaces, proportionnellement à leur aire
  function sampleParts(parts, P, Cl, start, n) {
    var total = parts.reduce(function (s, p) { return s + p.area; }, 0);
    for (var k = 0; k < n; k++) {
      var r = Math.random() * total, i = 0;
      while (r > parts[i].area && i < parts.length - 1) { r -= parts[i].area; i++; }
      var p = apply(parts[i].m, parts[i].sample());
      writePoint(P, Cl, start + k, p, typeof parts[i].color === 'function' ? parts[i].color(p) : parts[i].color);
    }
  }
  // points le long d'une ligne brisée (l'épaisseur vient de "jit")
  function sampleLine(pts, P, Cl, start, n, color, jit) {
    var lens = [], total = 0, i;
    for (i = 0; i < pts.length - 1; i++) { total += dist3(pts[i], pts[i + 1]); lens.push(total); }
    for (var k = 0; k < n; k++) {
      var r = Math.random() * total, s = 0;
      while (lens[s] < r) s++;
      var segStart = s ? lens[s - 1] : 0;
      var p = lerp3(pts[s], pts[s + 1], (r - segStart) / ((lens[s] - segStart) || 1));
      p[0] += (Math.random() - 0.5) * jit; p[1] += (Math.random() - 0.5) * jit; p[2] += (Math.random() - 0.5) * jit;
      writePoint(P, Cl, start + k, p, color);
    }
  }
  function transformAll(P, m) {
    for (var k = 0; k < COUNT; k++) {
      var p = apply(m, [P[k * 3], P[k * 3 + 1], P[k * 3 + 2]]);
      P[k * 3] = p[0]; P[k * 3 + 1] = p[1]; P[k * 3 + 2] = p[2];
    }
  }

  // ---------------- Forme 1 : toque de diplômé ----------------
  function buildCap(P, Cl) {
    var nLines = Math.floor(COUNT * 0.05), nMesh = COUNT - nLines;
    sampleParts([
      part(box(3.2, 0.14, 3.2), mat(0, Math.PI / 4, 0, 0, 0.7, 0), NAVY),
      part(tube(1.25, 1.4, 1.0), mat(0, 0, 0, 0, 0.15, 0),
           function (p) { return lerp3(NAVY2, BLUE, Math.max(0, (0.65 - p[1]) * 0.35)); }),
      part(disk(0.14), mat(0, 0, 0, 0, 0.82, 0), ORANGE),
      part(cone(0.17, 0.55), mat(0, 0, 0, 2.15, -0.55, 0), ORANGE)
    ], P, Cl, 0, nMesh);
    // cordon du pompon
    sampleLine([[0, 0.84, 0], [2.2, 0.8, 0], [2.15, -0.3, 0]], P, Cl, nMesh, nLines, ORANGE, 0.05);
    transformAll(P, mat(0.5, 0, 0, 0, 0.1, 0, 1.05));
  }

  // ---------------- Forme 2 : ordinateur + flèche de croissance ----------------
  function buildLaptop(P, Cl) {
    var screenM = mat(-0.2, 0, 0, 0, 0.287, -1.428);
    var front = mul(screenM, mat(0, 0, 0, 0, 0, 0.07));
    var nArrow = Math.floor(COUNT * 0.1), nMesh = COUNT - nArrow;
    sampleParts([
      part(box(3.6, 0.12, 2.4), mat(0, 0, 0, 0, -0.9, 0), NAVY2),
      part(plane(3.0, 1.5), mat(-Math.PI / 2, 0, 0, 0, -0.83, 0.15), METAL),   // clavier
      part(box(3.6, 2.3, 0.1), screenM, NAVY),
      part(plane(3.2, 1.95), front, function () { return lerp3(BLUE, LIGHT, Math.random() * 0.4); })
    ], P, Cl, 0, nMesh);
    var arrow = [[-1.25, -0.65], [-0.55, 0.0], [-0.05, -0.3], [1.05, 0.62], [0.62, 0.6], [1.05, 0.62], [1.0, 0.2]]
      .map(function (p) { return apply(screenM, [p[0], p[1], 0.1]); });
    sampleLine(arrow, P, Cl, nMesh, nArrow, ORANGE, 0.07);
    transformAll(P, mat(0.35, 0, 0, 0, -0.1, 0.6, 1.0));
  }

  // ---------------- Forme 3 : carte de la Tunisie ----------------
  var TN = [[8.6,36.95],[9.2,37.15],[9.87,37.33],[10.2,37.2],[10.25,36.95],[10.35,36.75],[10.55,36.85],[10.85,37.0],
    [11.05,37.08],[11.12,36.85],[10.95,36.6],[10.75,36.45],[10.55,36.37],[10.5,36.1],[10.62,35.85],[10.83,35.76],
    [11.05,35.55],[11.12,35.25],[10.9,34.95],[10.72,34.72],[10.45,34.35],[10.1,33.92],[10.4,33.65],[10.75,33.55],
    [11.1,33.4],[11.56,33.17],[11.45,32.6],[11.5,32.35],[10.9,32.0],[10.3,31.6],[10.25,31.0],[9.55,30.25],[9.3,30.8],
    [9.05,32.1],[8.3,32.6],[7.6,33.3],[7.5,34.1],[8.25,34.65],[8.3,35.2],[8.4,35.75],[8.3,36.4],[8.4,36.8]];
  function proj(lon, lat) { return [(lon - 9.55) * 0.62 * 0.83, (lat - 33.75) * 0.62]; }
  var poly = TN.map(function (p) { return proj(p[0], p[1]); });
  function inside(x, y) {
    var ok = false;
    for (var i = 0, j = poly.length - 1; i < poly.length; j = i++) {
      var xi = poly[i][0], yi = poly[i][1], xj = poly[j][0], yj = poly[j][1];
      if ((yi > y) !== (yj > y) && x < (xj - xi) * (y - yi) / (yj - yi) + xi) ok = !ok;
    }
    return ok;
  }
  // position de chaque ville ; une ville côtière hors du contour simplifié est rapprochée de l'intérieur
  var cityLocal = CITIES.map(function (c) {
    var p = proj(c.lon, c.lat), x = p[0], y = p[1], step = 0;
    while (!inside(x, y) && step++ < 30) { x += (0 - x) * 0.08; y += (0.6 - y) * 0.03; }
    return [x, y, 0.12];
  });

  function buildMap(P, Cl) {
    var nCity = Math.floor(COUNT * 0.14), nEdge = Math.floor(COUNT * 0.22), nFill = COUNT - nCity - nEdge;
    var minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    poly.forEach(function (p) {
      minX = Math.min(minX, p[0]); maxX = Math.max(maxX, p[0]); minY = Math.min(minY, p[1]); maxY = Math.max(maxY, p[1]);
    });
    // remplissage du pays
    for (var k = 0; k < nFill;) {
      var x = minX + Math.random() * (maxX - minX), y = minY + Math.random() * (maxY - minY);
      if (!inside(x, y)) continue;
      writePoint(P, Cl, k, [x, y, (Math.random() - 0.5) * 0.12],
                 lerp3(NAVY2, BLUE, Math.min(1, (y - minY) / (maxY - minY) * 0.6 + Math.random() * 0.25)), 0.1);
      k++;
    }
    // contour
    var edge = poly.concat([poly[0]]).map(function (p) { return [p[0], p[1], 0]; });
    sampleLine(edge, P, Cl, nFill, nEdge, NAVY, 0.04);
    // villes lumineuses : plus de missions = point plus gros
    var poids = CITIES.map(function (c) { return Math.sqrt(c.n || 3); });
    var totalPoids = poids.reduce(function (s, w) { return s + w; }, 0);
    var i = nFill + nEdge;
    CITIES.forEach(function (c, ci) {
      var share = ci === CITIES.length - 1 ? COUNT - i : Math.floor(nCity * poids[ci] / totalPoids);
      var spread = 0.05 + 0.025 * Math.min(poids[ci], 5);
      for (var s = 0; s < share; s++, i++) {
        var r = spread * Math.sqrt(-2 * Math.log(Math.random() + 1e-6)) * 0.6, a = Math.random() * Math.PI * 2;
        writePoint(P, Cl, i, [cityLocal[ci][0] + Math.cos(a) * r, cityLocal[ci][1] + Math.sin(a) * r,
                              0.12 + (Math.random() - 0.5) * 0.15], ORANGE, 0.15);
      }
    });
  }

  // ---------------- Construction des 3 formes ----------------
  var TARGET = [0, 1, 2].map(function () { return new Float32Array(TOTAL * 3); });
  var TCOLOR = [0, 1, 2].map(function () { return new Float32Array(TOTAL * 3); });
  buildCap(TARGET[0], TCOLOR[0]);
  buildLaptop(TARGET[1], TCOLOR[1]);
  buildMap(TARGET[2], TCOLOR[2]);
  // particules de réserve : elles doublent des points existants (invisibles) jusqu'à une pluie
  [0, 1, 2].forEach(function (s) {
    for (var r = COUNT; r < TOTAL; r++) {
      var src = Math.floor(Math.random() * COUNT);
      for (var a = 0; a < 3; a++) { TARGET[s][r * 3 + a] = TARGET[s][src * 3 + a]; TCOLOR[s][r * 3 + a] = TCOLOR[s][src * 3 + a]; }
    }
  });
  // on mélange l'ordre des points des formes 2 et 3 : chaque particule voyage vers un endroit au hasard
  [1, 2].forEach(function (s) {
    for (var i = TOTAL - 1; i > 0; i--) {
      var j = Math.floor(Math.random() * (i + 1));
      for (var a = 0; a < 3; a++) {
        var t = TARGET[s][i * 3 + a]; TARGET[s][i * 3 + a] = TARGET[s][j * 3 + a]; TARGET[s][j * 3 + a] = t;
        t = TCOLOR[s][i * 3 + a]; TCOLOR[s][i * 3 + a] = TCOLOR[s][j * 3 + a]; TCOLOR[s][j * 3 + a] = t;
      }
    }
  });

  var pos = new Float32Array(TARGET[0]);
  var col = new Float32Array(TCOLOR[0]);
  var vel = new Float32Array(TOTAL * 3);
  var delay = new Float32Array(TOTAL);
  for (var di = 0; di < TOTAL; di++) delay[di] = Math.random() * 0.9;
  var shapeOf = new Uint8Array(TOTAL);

  // ---------------- WebGL : shaders et tampons ----------------
  var VS = 'attribute vec3 p; attribute vec3 c; uniform mat4 mvp; uniform float size; varying vec3 vc;' +
           'void main(){ vec4 q = mvp * vec4(p, 1.0); gl_Position = q; gl_PointSize = size / q.w; vc = c; }';
  var FS = 'precision mediump float; varying vec3 vc;' +
           'void main(){ float r = length(gl_PointCoord - 0.5); if (r > 0.5) discard;' +
           ' gl_FragColor = vec4(vc, 1.0 - smoothstep(0.3, 0.5, r)); }';
  function shader(type, src) {
    var s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s);
    return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
  }
  var vs = shader(gl.VERTEX_SHADER, VS), fs = shader(gl.FRAGMENT_SHADER, FS);
  var prog = gl.createProgram();
  if (vs && fs) { gl.attachShader(prog, vs); gl.attachShader(prog, fs); gl.linkProgram(prog); }
  if (!vs || !fs || !gl.getProgramParameter(prog, gl.LINK_STATUS)) { canvas.remove(); fallback(); return; }
  gl.useProgram(prog);

  var locP = gl.getAttribLocation(prog, 'p'), locC = gl.getAttribLocation(prog, 'c');
  var uMvp = gl.getUniformLocation(prog, 'mvp'), uSize = gl.getUniformLocation(prog, 'size');
  var bufP = gl.createBuffer(), bufC = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, bufP); gl.bufferData(gl.ARRAY_BUFFER, pos, gl.DYNAMIC_DRAW);
  gl.enableVertexAttribArray(locP); gl.vertexAttribPointer(locP, 3, gl.FLOAT, false, 0, 0);
  gl.bindBuffer(gl.ARRAY_BUFFER, bufC); gl.bufferData(gl.ARRAY_BUFFER, col, gl.DYNAMIC_DRAW);
  gl.enableVertexAttribArray(locC); gl.vertexAttribPointer(locC, 3, gl.FLOAT, false, 0, 0);
  gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
  gl.disable(gl.DEPTH_TEST);
  gl.clearColor(0, 0, 0, 0);

  // étiquettes HTML des villes
  function chipText(el, c) {
    el.textContent = c.name;
    if (c.n !== null) {
      var b = document.createElement('b');
      b.textContent = c.n;
      el.appendChild(b);
    }
  }
  function makeChip(c) {
    var el = document.createElement('div');
    el.className = 'city-chip';
    chipText(el, c);
    wrap.appendChild(el);
    return el;
  }
  var chips = CITIES.map(makeChip);

  // ---------------- Changement de forme ----------------
  var stepEl = document.getElementById('morph-step'), titleEl = document.getElementById('morph-title');
  var dotsEl = Array.prototype.slice.call(document.querySelectorAll('#morph-dots button'));
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var cur = 0, prev = 0, t = 0, switchT = -10, nextAt = DURATION, colorDirty = false, posDirty = false;

  function goTo(n) {
    if (n === cur) return;
    prev = cur; cur = n; switchT = t; nextAt = t + DURATION; colorDirty = true;
    dotsEl.forEach(function (b, i) { b.classList.toggle('on', i === n); });
    if (titleEl && stepEl) {
      titleEl.style.opacity = 0;
      setTimeout(function () {
        stepEl.textContent = CAPTIONS[n][0]; titleEl.textContent = CAPTIONS[n][1]; titleEl.style.opacity = 1;
      }, 300);
    }
    if (reduceMotion) {   // animations désactivées par l'utilisateur : changement direct
      pos.set(TARGET[n]); col.set(TCOLOR[n]); vel.fill(0); shapeOf.fill(n); posDirty = true;
    }
  }
  dotsEl.forEach(function (b, i) { b.addEventListener('click', function () { goTo(i); }); });

  // ---------------- Souris ----------------
  var ndcX = 0, ndcY = 0, hovering = false, mx = 0, my = 0, explode = false;
  wrap.addEventListener('pointermove', function (e) {
    var r = wrap.getBoundingClientRect();
    var nx = (e.clientX - r.left) / r.width, ny = (e.clientY - r.top) / r.height;
    ndcX = nx * 2 - 1; ndcY = -ny * 2 + 1; mx = nx - 0.5; my = ny - 0.5; hovering = true;
  });
  wrap.addEventListener('pointerleave', function () { hovering = false; mx = 0; my = 0; });
  wrap.addEventListener('click', function () { explode = true; goTo((cur + 1) % 3); });

  var visible = true;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; }).observe(wrap);
  }

  var W = 1, H = 1, dpr = 1, projM = perspective(FOV, 1, 0.1, 100);
  function resize() {
    W = wrap.clientWidth; H = wrap.clientHeight;
    if (!W || !H) return;
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
    gl.viewport(0, 0, canvas.width, canvas.height);
    projM = perspective(FOV, W / H, 0.1, 100);
  }
  window.addEventListener('resize', resize);
  resize();

  // ---------------- Animation ----------------
  var RADIUS = 0.8, R2 = RADIUS * RADIUS, PUSH = 0.15, SPRING = 0.03, DAMP = 0.87;
  var rotX = 0, rotY = 0, posY = 0, model = mat(0, 0, 0, 0, 0, 0), mvp = mul(projM, model);
  var last = performance.now(), chipAlpha = 0;

  function updateMatrices() {
    model = mul(mat(0, 0, 0, 0, posY, 0), matRot(rotX, rotY, 0));
    var view = mat(0, 0, 0, 0, 0, -CAM_Z);
    mvp = mul(projM, mul(view, model));
  }

  function frame(now) {
    requestAnimationFrame(frame);
    var dt = Math.min((now - last) / 1000, 0.05); last = now;
    if (!visible) return;
    t += dt;

    if (!reduceMotion) {
      // défilement automatique, en pause quand la souris est sur la scène
      if (hovering) nextAt += dt;
      if (t >= nextAt) goTo((cur + 1) % 3);
      rotY += (Math.sin(t * 0.6) * 0.3 + mx * 0.6 - rotY) * 0.05;
      rotX += (my * 0.35 - rotX) * 0.05;
      posY = Math.sin(t * 1.2) * 0.08;
    }
    updateMatrices();

    if (!reduceMotion) {
      // rayon de la souris, ramené dans le repère du nuage de points
      var ox = 0, oy = 0, oz = 0, dx0 = 0, dy0 = 0, dz0 = 0;
      if (hovering) {
        var tanH = Math.tan(FOV / 2);
        var wx = ndcX * tanH * (W / H), wy = ndcY * tanH, wz = -1;
        var wl = Math.sqrt(wx * wx + wy * wy + 1); wx /= wl; wy /= wl; wz /= wl;
        var R = model;                                // rotation = partie 3x3, transposée pour l'inverse
        var cx = 0, cy = -posY, cz = CAM_Z;           // caméra - translation du modèle
        ox = R[0] * cx + R[1] * cy + R[2] * cz; oy = R[4] * cx + R[5] * cy + R[6] * cz; oz = R[8] * cx + R[9] * cy + R[10] * cz;
        dx0 = R[0] * wx + R[1] * wy + R[2] * wz; dy0 = R[4] * wx + R[5] * wy + R[6] * wz; dz0 = R[8] * wx + R[9] * wy + R[10] * wz;
      }

      var since = t - switchT;
      var A = TARGET[prev], B = TARGET[cur], CA = TCOLOR[prev], CB = TCOLOR[cur];

      for (var n = 0, i = 0; n < TOTAL; n++, i += 3) {
        var local = since - delay[n];
        var useB = local > 0 || prev === cur;
        var T = useB ? B : A;

        // la particule part vers sa nouvelle forme : petite impulsion
        if (useB && shapeOf[n] !== cur) {
          shapeOf[n] = cur;
          vel[i] += (Math.random() - 0.5) * 0.22; vel[i + 1] += (Math.random() - 0.5) * 0.22; vel[i + 2] += Math.random() * 0.18;
        }

        var px = pos[i], py = pos[i + 1], pz = pos[i + 2];
        // ressort vers la position cible
        var vx = vel[i] + (T[i] - px) * SPRING, vy = vel[i + 1] + (T[i + 1] - py) * SPRING, vz = vel[i + 2] + (T[i + 2] - pz) * SPRING;

        // répulsion autour du rayon de la souris
        if (hovering) {
          var qx = px - ox, qy = py - oy, qz = pz - oz;
          var pr = qx * dx0 + qy * dy0 + qz * dz0;
          var ex = qx - dx0 * pr, ey = qy - dy0 * pr, ez = qz - dz0 * pr;
          var d2 = ex * ex + ey * ey + ez * ez;
          if (d2 < R2) {
            var dist = Math.sqrt(d2) + 1e-4, f = (1 - dist / RADIUS) * PUSH;
            vx += (ex / dist) * f + (Math.random() - 0.5) * f;
            vy += (ey / dist) * f + (Math.random() - 0.5) * f;
            vz += (ez / dist) * f + (Math.random() - 0.5) * f;
          }
        }
        // explosion au clic
        if (explode) {
          var len = Math.sqrt(px * px + py * py + pz * pz) + 1e-4, s = 0.2 + Math.random() * 0.3;
          vx += px / len * s; vy += py / len * s; vz += pz / len * s + 0.1;
        }

        vx *= DAMP; vy *= DAMP; vz *= DAMP;
        pos[i] = px + vx; pos[i + 1] = py + vy; pos[i + 2] = pz + vz;
        vel[i] = vx; vel[i + 1] = vy; vel[i + 2] = vz;

        if (colorDirty) {
          var k = useB ? Math.min(1, Math.max(0, local / 0.8)) : 0;
          col[i] = CA[i] + (CB[i] - CA[i]) * k;
          col[i + 1] = CA[i + 1] + (CB[i + 1] - CA[i + 1]) * k;
          col[i + 2] = CA[i + 2] + (CB[i + 2] - CA[i + 2]) * k;
        }
      }
      explode = false;
      posDirty = true;
    }

    // envoi des positions / couleurs à la carte graphique
    if (posDirty) { gl.bindBuffer(gl.ARRAY_BUFFER, bufP); gl.bufferSubData(gl.ARRAY_BUFFER, 0, pos); posDirty = false; }
    if (colorDirty || reduceMotion) {
      gl.bindBuffer(gl.ARRAY_BUFFER, bufC); gl.bufferSubData(gl.ARRAY_BUFFER, 0, col);
      if (t - switchT > 1.8) colorDirty = false;   // transition des couleurs terminée
    }

    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.uniformMatrix4fv(uMvp, false, new Float32Array(mvp));
    gl.uniform1f(uSize, POINT_SIZE * canvas.height / 2);
    gl.drawArrays(gl.POINTS, 0, TOTAL);

    updateChips();
  }

  // les étiquettes suivent les villes à l'écran, seulement sur la carte
  function updateChips() {
    var target = cur === 2 && (reduceMotion || t - switchT > 1.1) ? 1 : 0;
    chipAlpha += (target - chipAlpha) * (reduceMotion ? 1 : 0.08);
    chips.forEach(function (el, i) {
      if (chipAlpha < 0.01) { el.style.display = 'none'; return; }
      el.style.display = 'block';
      var p = cityLocal[i], m = mvp;
      var cx = m[0] * p[0] + m[4] * p[1] + m[8] * p[2] + m[12];
      var cy = m[1] * p[0] + m[5] * p[1] + m[9] * p[2] + m[13];
      var cw = m[3] * p[0] + m[7] * p[1] + m[11] * p[2] + m[15];
      var x = (cx / cw * 0.5 + 0.5) * W, y = (-cy / cw * 0.5 + 0.5) * H;
      // ouest du pays : étiquette à gauche ; côte : à droite
      var side = CITIES[i].lon < 9.95 ? 'translate(-112%, -50%)' : 'translate(16px, -50%)';
      el.style.transform = 'translate(' + x + 'px, ' + y + 'px) ' + side;
      el.style.opacity = chipAlpha.toFixed(2);
    });
  }

  // ==========================================================
  // Missions en direct : une mission publiée = une pluie orange sur sa ville
  // ==========================================================
  var rainNext = COUNT, RAIN_CHUNK = 300;
  var toast = null, toastTimer = null;

  // ajoute la ville sur la carte si elle n'y est pas encore, renvoie son index
  function villeIndex(nom) {
    var k = cleVille(nom);
    if (!VILLES_TN[k]) return -1;
    for (var i = 0; i < CITIES.length; i++) if (cleVille(CITIES[i].name) === k) return i;
    var c = { name: VILLES_TN[k][0], lat: VILLES_TN[k][1], lon: VILLES_TN[k][2], n: 0 };
    var p = proj(c.lon, c.lat), x = p[0], y = p[1], step = 0;
    while (!inside(x, y) && step++ < 30) { x += (0 - x) * 0.08; y += (0.6 - y) * 0.03; }
    CITIES.push(c); cityLocal.push([x, y, 0.12]); chips.push(makeChip(c));
    return CITIES.length - 1;
  }

  function pluie(ci) {
    var city = cityLocal[ci];
    for (var k = 0; k < RAIN_CHUNK; k++) {
      var n = rainNext, i = n * 3;
      rainNext = rainNext + 1 >= TOTAL ? COUNT : rainNext + 1;
      // arrivée : un nuage serré autour de la ville
      var r = 0.12 * Math.sqrt(-2 * Math.log(Math.random() + 1e-6)) * 0.6, a = Math.random() * Math.PI * 2;
      TARGET[2][i] = city[0] + Math.cos(a) * r; TARGET[2][i + 1] = city[1] + Math.sin(a) * r;
      TARGET[2][i + 2] = 0.15 + (Math.random() - 0.5) * 0.2;
      TCOLOR[2][i] = ORANGE[0]; TCOLOR[2][i + 1] = ORANGE[1]; TCOLOR[2][i + 2] = ORANGE[2];
      // départ : au-dessus de la ville, à des hauteurs différentes pour un effet de pluie
      pos[i] = city[0] + (Math.random() - 0.5) * 1.4;
      pos[i + 1] = city[1] + 2.5 + Math.random() * 3.5;
      pos[i + 2] = (Math.random() - 0.5) * 1.5;
      vel[i] = vel[i + 1] = vel[i + 2] = 0;
      col[i] = ORANGE[0]; col[i + 1] = ORANGE[1]; col[i + 2] = ORANGE[2];
      delay[n] = 0; shapeOf[n] = 2;
    }
    colorDirty = true; posDirty = true;
    if (reduceMotion) {   // sans animation : les points vont directement à la ville
      for (var j = 0; j < TOTAL * 3; j++) pos[j] = TARGET[2][j];
      col.set(TCOLOR[2]);
    }
  }

  function afficherToast(m) {
    if (!hero) return;
    if (!toast) {
      toast = document.createElement('a');
      toast.className = 'live-toast';
      hero.appendChild(toast);
    }
    toast.href = 'index.php?page=missions' + (m.ville ? '&ville=' + encodeURIComponent(m.ville) : '');
    toast.textContent = '';
    var tag = document.createElement('span'); tag.className = 'live-toast-tag'; tag.textContent = 'Nouvelle mission';
    var titre = document.createElement('strong'); titre.textContent = m.titre;
    var info = document.createElement('small');
    info.textContent = [m.ville || 'À distance', m.budget ? (+m.budget) + ' TND' : '', m.categorie || ''].filter(Boolean).join(' · ');
    toast.appendChild(tag); toast.appendChild(titre); toast.appendChild(info);
    toast.classList.remove('show'); void toast.offsetWidth; toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('show'); }, 6500);
  }

  // une nouvelle mission arrive : carte, pluie sur sa ville, compteur, notification
  function nouvelleMission(m) {
    goTo(2);
    nextAt = t + 9;                          // on reste sur la carte le temps de voir la pluie
    var ci = m.ville ? villeIndex(m.ville) : -1;
    if (ci >= 0) {
      CITIES[ci].n = (CITIES[ci].n || 0) + 1;
      chipText(chips[ci], CITIES[ci]);
      setTimeout(function () { pluie(ci); }, cur === 2 && t - switchT > 1 ? 0 : 900);
    }
    afficherToast(m);
  }
  // accessible depuis la console pour tester : MaharaLive.nouvelleMission({titre:'Test', ville:'Sfax', budget:100})
  window.MaharaLive = { nouvelleMission: nouvelleMission };

  // vérification régulière des missions publiées depuis l'ouverture de la page
  var derniere = parseInt(wrap.getAttribute('data-derniere') || '0', 10) || 0;
  var totalEl = document.querySelector('[data-live-total]');
  var file = [], debutPoll = Date.now();
  function verifier() {
    if (Date.now() - debutPoll > POLL_MAX_MINUTES * 60000) return;   // page oubliée ouverte : on arrête
    if (!document.hidden && visible && window.fetch) {
      fetch('index.php?page=missions-live&depuis=' + derniere, { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data) return;
          if (totalEl && typeof data.total === 'number') totalEl.textContent = data.total;
          (data.missions || []).forEach(function (m) {
            derniere = Math.max(derniere, m.id_mission | 0);
            file.push(m);
          });
        })
        .catch(function () { /* hors ligne : on réessaiera */ });
    }
    setTimeout(verifier, POLL_SECONDES * 1000);
  }
  // les missions arrivées ensemble sont montrées l'une après l'autre
  setInterval(function () { if (file.length) nouvelleMission(file.shift()); }, 4000);
  setTimeout(verifier, POLL_SECONDES * 1000);

  requestAnimationFrame(frame);
})();
