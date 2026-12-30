(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var fmt = function (n) { return Number(n).toLocaleString('fr-FR'); };
  var dateFR = function (iso, withTime) {
    var d = new Date(iso);
    var o = { day: 'numeric', month: 'short' };
    if (withTime) { o.hour = '2-digit'; o.minute = '2-digit'; }
    return d.toLocaleDateString('fr-FR', o);
  };
  var CSRF = $('meta[name="csrf"]').content;

  /* ---------- Appels à l'API ---------- */
  function api(action, body, query) {
    var opt = { credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF } };
    if (body instanceof FormData) { opt.method = 'POST'; opt.body = body; }
    else if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch('api.php?action=' + action + (query || ''), opt).then(function (r) {
      if (r.status === 401) { location.href = 'login.php'; throw new Error('Non connecté'); }
      return r.json().then(function (j) { if (!j.ok) throw new Error(j.erreur || 'Erreur'); return j; });
    });
  }

  var range = 30, stats = null, devis = [], filter = 'tous', selected = null;

  /* ---------- Statistiques ---------- */
  function delta(a, b) {
    if (!b) return '<span class="kpi__d muted">période précédente : 0</span>';
    var p = Math.round((a - b) / b * 100);
    return '<span class="kpi__d ' + (p >= 0 ? 'up' : 'down') + '">' + (p >= 0 ? '▲ +' : '▼ ') + p + ' % <span class="muted" style="font-weight:600">vs période préc.</span></span>';
  }

  function loadStats() {
    return api('stats', null, '&range=' + range).then(function (s) {
      stats = s;
      var texte = s.erreur || (s.relie.ga ? '' : 'Les visites et les appels s\'afficheront ici dès que Google Analytics sera relié à cet espace.');
      $('#stats-text').textContent = texte;
      $('#stats-note').hidden = !texte;
      renderKpis(); renderChart(); renderSources(); renderQueries();
    }).catch(function (e) { toast(e.message); });
  }

  function renderKpis() {
    // Un chiffre que Google n'a pas donné s'affiche « — » : zéro voudrait dire « aucune visite »
    var k = stats.kpis, ga = !!k.visiteurs, v = k.visiteurs || { cur: 0, prev: 0 }, c = k.appels || { cur: 0, prev: 0 }, d = k.devis;
    var vide = '<span class="kpi__d muted">pas encore de données</span>';
    var conv = v.cur ? (c.cur + d.cur) / v.cur * 100 : 0;
    var pconv = v.prev ? (c.prev + d.prev) / v.prev * 100 : 0;
    $('#kpis').innerHTML = [
      ['Visiteurs', ga ? fmt(v.cur) : '—', ga ? delta(v.cur, v.prev) : vide],
      ['Clics sur « Appeler »', ga ? fmt(c.cur) : '—', ga ? delta(c.cur, c.prev) : vide],
      ['Demandes de devis', fmt(d.cur), delta(d.cur, d.prev)],
      ['Taux de contact', v.cur ? conv.toFixed(1).replace('.', ',') + ' %' : '—', v.cur ? delta(conv, pconv) : vide]
    ].map(function (x) { return '<div class="kpi"><div class="kpi__l">' + x[0] + '</div><div class="kpi__v">' + x[1] + '</div>' + x[2] + '</div>'; }).join('');
    $('#range-label').textContent = range + ' derniers jours';
  }

  /* Graphique : une seule série, survol avec repère et infobulle */
  function renderChart() {
    var box = $('#chart');
    if (!stats || !box.clientWidth) return;
    var data = stats.daily.map(function (p) { return { date: new Date(p.date + 'T12:00:00'), v: p.v }; });
    if (!data.length) { box.innerHTML = '<div class="empty">Pas encore de données.</div>'; return; }
    var W = box.clientWidth, H = box.clientHeight || 260;
    var m = { t: 10, r: 8, b: 26, l: 34 };
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    var max = Math.max.apply(null, data.map(function (x) { return x.v; })) || 1;
    var step = max > 400 ? 100 : max > 150 ? 50 : max > 40 ? 25 : 5;
    var top = Math.ceil(max / step) * step;
    var x = function (i) { return m.l + (data.length === 1 ? iw / 2 : i * iw / (data.length - 1)); };
    var y = function (v) { return m.t + ih - v / top * ih; };
    var pts = data.map(function (p, i) { return x(i).toFixed(1) + ',' + y(p.v).toFixed(1); });
    var grid = '', ax = '';
    for (var g = 0; g <= top; g += step) {
      grid += '<line x1="' + m.l + '" x2="' + (W - m.r) + '" y1="' + y(g) + '" y2="' + y(g) + '"/>';
      ax += '<text x="' + (m.l - 8) + '" y="' + (y(g) + 4) + '" text-anchor="end">' + g + '</text>';
    }
    var every = Math.ceil(data.length / 6);
    data.forEach(function (p, i) {
      if (i % every === 0 || i === data.length - 1) ax += '<text x="' + x(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + dateFR(p.date) + '</text>';
    });
    box.innerHTML =
      '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Visiteurs par jour sur ' + range + ' jours">' +
      '<defs><linearGradient id="ga" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#3D4BC4" stop-opacity=".22"/><stop offset="1" stop-color="#3D4BC4" stop-opacity="0"/></linearGradient></defs>' +
      '<g class="grid">' + grid + '</g><g class="axis">' + ax + '</g>' +
      '<path class="area" d="M' + x(0) + ',' + y(0) + ' L' + pts.join(' L') + ' L' + x(data.length - 1) + ',' + y(0) + 'Z"/>' +
      '<polyline class="line" points="' + pts.join(' ') + '"/>' +
      '<line class="xh" y1="' + m.t + '" y2="' + (m.t + ih) + '" visibility="hidden"/>' +
      '<circle class="dot" r="5" visibility="hidden"/>' +
      '<rect x="' + m.l + '" y="0" width="' + iw + '" height="' + H + '" fill="transparent" class="hit"/>' +
      '</svg><div class="tip" hidden></div>';
    var svg = $('svg', box), xh = $('.xh', box), dot = $('.dot', box), tip = $('.tip', box), hit = $('.hit', box);
    hit.addEventListener('mousemove', function (evt) {
      var rect = svg.getBoundingClientRect();
      var px = (evt.clientX - rect.left) * (W / rect.width);
      var i = Math.max(0, Math.min(data.length - 1, Math.round((px - m.l) / iw * (data.length - 1))));
      var cx = x(i), cy = y(data[i].v);
      xh.setAttribute('x1', cx); xh.setAttribute('x2', cx); xh.setAttribute('visibility', 'visible');
      dot.setAttribute('cx', cx); dot.setAttribute('cy', cy); dot.setAttribute('visibility', 'visible');
      tip.hidden = false;
      tip.style.left = (cx * rect.width / W) + 'px';
      tip.style.top = (cy * rect.height / H) + 'px';
      tip.innerHTML = '<b>' + fmt(data[i].v) + (data[i].v > 1 ? ' visiteurs</b>' : ' visiteur</b>') + data[i].date.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
    });
    hit.addEventListener('mouseleave', function () { xh.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); tip.hidden = true; });
  }

  function renderSources() {
    var src = stats.sources || [];
    var total = src.reduce(function (s, x) { return s + x.v; }, 0) || 1;
    var max = Math.max.apply(null, src.map(function (x) { return x.v; }).concat([1]));
    $('#sources').innerHTML = src.map(function (s) {
      return '<div class="bar"><div class="bar__top"><span>' + esc(s.label) + '</span><span>' + fmt(s.v) + ' · ' + Math.round(s.v / total * 100) + ' %</span></div>' +
        '<div class="bar__track"><div class="bar__fill" style="width:' + (s.v / max * 100) + '%"></div></div></div>';
    }).join('') || '<p class="muted">Pas encore de données.</p>';
  }

  function renderQueries() {
    var q = stats.queries || [];
    $('#queries tbody').innerHTML = q.map(function (x) {
      return '<tr><td>' + esc(x.q) + '</td><td class="num">' + fmt(x.clics) + '</td><td class="num">' + String(x.position).replace('.', ',') + '</td></tr>';
    }).join('') || '<tr><td colspan="3" class="muted">' + (stats.relie.gsc && stats.queries ? 'Aucune recherche pour le moment.' : 'Pas encore de données.') + '</td></tr>';
  }

  /* ---------- Devis ---------- */
  var LABEL = { nouveau: 'Nouveau', repondu: 'Répondu', accepte: 'Accepté', refuse: 'Refusé' };
  function statusChip(s) { return '<span class="st st--' + esc(s) + '">' + (LABEL[s] || esc(s)) + '</span>'; }

  function loadDevis() {
    return api('devis').then(function (j) { devis = j.devis; renderDevis(); }).catch(function (e) { toast(e.message); });
  }

  function renderDevis() {
    var n = devis.filter(function (d) { return d.statut === 'nouveau'; }).length;
    var b = $('#badge-new'); b.textContent = n; b.dataset.n = n;
    $('#mini-devis').innerHTML = devis.slice(0, 5).map(function (d) {
      return '<li data-id="' + esc(d.id) + '"><div><b>' + esc(d.nom) + '</b><small>' + esc(d.service) + ' · ' + esc(d.ville) + '</small></div>' + statusChip(d.statut) + '</li>';
    }).join('') || '<li class="muted">Aucune demande pour le moment.</li>';

    var shown = devis.filter(function (d) { return filter === 'tous' || d.statut === filter; });
    if (!shown.some(function (d) { return d.id === selected; })) selected = shown[0] ? shown[0].id : null;
    $('#inbox-list').innerHTML = shown.map(function (d) {
      return '<li class="inbox__item' + (d.id === selected ? ' is-sel' : '') + '" data-id="' + esc(d.id) + '">' +
        '<div class="inbox__row"><b>' + esc(d.nom) + '</b>' + statusChip(d.statut) + '</div>' +
        '<small>' + esc(d.service) + ' · ' + esc(d.ville) + ' · ' + dateFR(d.created_at, true) + '</small>' +
        '<p>' + esc(d.message || '—') + '</p></li>';
    }).join('') || '<li class="empty">Aucun devis dans ce filtre.</li>';
    renderDetail(devis.filter(function (d) { return d.id === selected; })[0]);
  }

  var TPL = {
    rdv: "Bonjour,\n\nMerci pour votre demande. Nous pouvons intervenir à la date indiquée ci-dessous.\nLe montant comprend les pièces, la main-d'œuvre et le déplacement.\n\nPour confirmer, répondez simplement à cet e-mail ou appelez-nous.\n\nCordialement,",
    info: "Bonjour,\n\nPour vous faire un devis précis, pouvez-vous nous envoyer une photo de la serrure (vue de face et de profil) en réponse à cet e-mail ?\n\nCordialement,",
    urgence: "Bonjour,\n\nNous pouvons être chez vous rapidement. Le prix indiqué ci-dessous comprend le déplacement.\nMerci de nous confirmer par téléphone pour que l'on parte tout de suite.\n\nCordialement,"
  };

  function renderDetail(d) {
    var box = $('#inbox-detail');
    if (!d) { box.innerHTML = '<div class="empty">Sélectionnez une demande.</div>'; return; }
    box.innerHTML =
      '<div class="d__head"><div><p class="muted small">' + esc(d.id) + ' · reçu le ' + dateFR(d.created_at, true) + '</p><h2>' + esc(d.nom) + '</h2></div>' +
      '<div class="d__actions">' + statusChip(d.statut) +
      '<a class="btn btn--line" href="tel:' + esc(String(d.tel).replace(/[^0-9+]/g, '')) + '">Appeler</a>' +
      (d.statut === 'repondu' ? '<button class="btn btn--line" data-set="accepte">Marquer accepté</button><button class="btn btn--line" data-set="refuse">Refusé</button>' : '') +
      '<button class="btn btn--line btn--danger" data-del title="Supprimer cette demande">Supprimer</button>' +
      '</div></div>' +
      '<div class="d__meta"><div><span>Intervention</span><b>' + esc(d.service) + '</b></div><div><span>Ville</span><b>' + esc(d.ville) + '</b></div><div><span>Délai</span><b>' + esc(d.delai) + '</b></div><div><span>Contact</span><b>' + esc(d.tel) + '</b><br><small>' + esc(d.email || 'pas d\'e-mail') + '</small></div></div>' +
      '<div class="d__msg">' + esc(d.message || 'Pas de message.') + '</div>' +
      (d.reponse_at ? '<div class="sent"><h3>Réponse envoyée le ' + dateFR(d.reponse_at, true) + (d.reponse_montant ? ' · ' + esc(d.reponse_montant) + ' € TTC' : '') + (d.reponse_date ? ' · RDV le ' + new Date(d.reponse_date + 'T12:00:00').toLocaleDateString('fr-FR') : '') + '</h3>' + esc(d.reponse_message).replace(/\n/g, '<br>') + '</div>' : '') +
      (d.statut === 'nouveau' ?
        '<form class="reply" id="reply"><h3>Répondre avec un devis</h3>' +
        '<div class="tpls"><button type="button" data-tpl="rdv">Proposer un RDV</button><button type="button" data-tpl="urgence">Intervention urgente</button><button type="button" data-tpl="info">Demander une photo</button></div>' +
        '<div class="reply__row"><label>Montant TTC (€)<input name="montant" inputmode="decimal" placeholder="Ex. 180"></label><label>Date proposée<input name="date" type="date"></label><label>Envoyer à<input name="to" type="email" required value="' + esc(d.email) + '" placeholder="e-mail du client"></label></div>' +
        '<label>Message<textarea name="message" rows="7" required>' + esc(TPL.rdv) + '</textarea></label>' +
        '<p class="muted small">Le montant, la date et vos coordonnées sont ajoutés automatiquement à la fin de l\'e-mail.</p>' +
        '<p class="reply__err" hidden></p>' +
        '<div class="d__actions"><button class="btn btn--primary" type="submit">Envoyer le devis par e-mail</button></div></form>' : '');
  }

  function toast(t) { var el = $('#toast'); el.textContent = t; el.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { el.hidden = true; }, 3200); }

  document.addEventListener('click', function (e) {
    var it = e.target.closest('.inbox__item, .mini-devis li[data-id]');
    if (it) { selected = it.dataset.id; if (it.closest('.mini-devis')) go('devis'); renderDevis(); return; }
    var tpl = e.target.closest('[data-tpl]');
    if (tpl) { $('#reply textarea').value = TPL[tpl.dataset.tpl]; return; }
    var set = e.target.closest('[data-set]');
    if (set) { api('statut', { id: selected, statut: set.dataset.set }).then(function () { toast('Statut mis à jour'); return loadDevis(); }).catch(function (er) { toast(er.message); }); return; }
    if (e.target.closest('[data-del]')) {
      if (!confirm('Supprimer définitivement cette demande de devis ?')) return;
      api('supprimer', { id: selected }).then(function () { selected = null; toast('Demande supprimée'); return loadDevis(); }).catch(function (er) { toast(er.message); });
      return;
    }
    var nav = e.target.closest('[data-view]'); if (nav) { go(nav.dataset.view); return; }
    var gt = e.target.closest('[data-goto]'); if (gt) { go(gt.dataset.goto); return; }
    var rg = e.target.closest('[data-range]');
    if (rg) { range = +rg.dataset.range; $$('[data-range]').forEach(function (b) { b.classList.toggle('is-on', b === rg); }); loadStats(); return; }
    var fl = e.target.closest('[data-filter]');
    if (fl) { filter = fl.dataset.filter; selected = null; $$('[data-filter]').forEach(function (b) { b.classList.toggle('is-on', b === fl); }); renderDevis(); }
  });

  document.addEventListener('submit', function (e) {
    if (e.target.id !== 'reply') return;
    e.preventDefault();
    var f = e.target, btn = $('button[type="submit"]', f), err = $('.reply__err', f);
    var fd = new FormData(f);
    btn.disabled = true; btn.textContent = 'Envoi…'; err.hidden = true;
    api('repondre', { id: selected, to: fd.get('to'), montant: fd.get('montant'), date: fd.get('date'), message: fd.get('message') })
      .then(function () { toast('Devis envoyé à ' + fd.get('to')); return loadDevis(); })
      .catch(function (er) { err.textContent = er.message; err.hidden = false; btn.disabled = false; btn.textContent = 'Envoyer le devis par e-mail'; });
  });

  /* ---------- Administrateurs (vue présente seulement pour le super-administrateur) ---------- */
  function loadAdmins() {
    return api('admins').then(function (j) {
      $('#admins-list').innerHTML = j.admins.map(function (a) {
        var etat = a.super ? 'Super-administrateur' : (a.actif ? 'Actif' : 'Invitation envoyée, mot de passe pas encore créé');
        return '<li><div><b>' + esc(a.email) + '</b><small>' + esc(etat) + (a.added_by ? ' · ajouté par ' + esc(a.added_by) : '') + '</small></div>' +
          (a.super ? statusChip('accepte').replace('Accepté', 'Vous') : '<button class="btn btn--line btn--danger" data-retirer="' + esc(a.email) + '">Retirer</button>') + '</li>';
      }).join('');
    }).catch(function (e) { toast(e.message); });
  }

  document.addEventListener('submit', function (e) {
    if (e.target.id !== 'admin-add') return;
    e.preventDefault();
    var f = e.target, err = $('#admin-err'), btn = $('button', f);
    err.hidden = true; btn.disabled = true; $('#admin-lien').hidden = true;
    api('admin_ajouter', { email: f.email.value })
      .then(function (j) {
        if (j.lien) { $('#admin-lien-url').value = j.lien; $('#admin-lien').hidden = false; }
        toast(j.invitation ? 'Invitation envoyée à ' + f.email.value : "Ajouté, mais l'e-mail n'est pas parti : envoyez le lien");
        f.reset(); return loadAdmins();
      })
      .catch(function (er) { err.textContent = er.message; err.hidden = false; })
      .finally(function () { btn.disabled = false; });
  });

  document.addEventListener('click', function (e) {
    var r = e.target.closest('[data-retirer]');
    if (!r) return;
    if (!confirm('Retirer l\'accès de ' + r.dataset.retirer + ' ? Cette personne sera déconnectée immédiatement.')) return;
    api('admin_retirer', { email: r.dataset.retirer }).then(function () { toast('Accès retiré'); return loadAdmins(); }).catch(function (er) { toast(er.message); });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('#admin-lien-copier')) return;
    var i = $('#admin-lien-url'); i.select();
    navigator.clipboard.writeText(i.value).then(function () { toast('Lien copié'); }).catch(function () { toast('Sélectionnez le lien puis copiez-le'); });
  });

  /* ---------- Google et API (super-administrateur) ---------- */
  function fillGoogle(r) {
    var f = $('#google-form');
    ['ga_measurement_id', 'ga4_property_id', 'gsc_site_url'].forEach(function (k) { f.elements[k].value = r[k] || ''; });
    f.elements.cle.value = '';
    $('#google-compte').textContent = r.compte ? 'Clé enregistrée : ' + r.compte + '. Choisissez un fichier seulement pour la remplacer.' : 'Aucune clé enregistrée.';
  }
  function testGoogle() {
    $('#google-etat').innerHTML = '<li class="muted">Test en cours…</li>';
    return api('google_tester').then(function (j) {
      $('#google-etat').innerHTML = j.tests.map(function (t) {
        return '<li><div><b>' + esc(t.nom) + '</b><small>' + esc(t.detail) + '</small></div><span class="st st--' + (t.ok ? 'accepte">Relié' : 'refuse">À régler') + '</span></li>';
      }).join('');
    }).catch(function (e) { $('#google-etat').innerHTML = ''; toast(e.message); });
  }
  function loadGoogle() { return api('google').then(function (j) { fillGoogle(j.reglages); return testGoogle(); }).catch(function (e) { toast(e.message); }); }
  document.addEventListener('click', function (e) { if (e.target.closest('#google-tester')) testGoogle(); });
  document.addEventListener('submit', function (e) {
    if (e.target.id !== 'google-form') return;
    e.preventDefault();
    var f = e.target, err = $('#google-err'), btn = $('button', f), fd = new FormData(f);
    if (!f.elements.cle.files.length) fd.delete('cle');
    err.hidden = true; btn.disabled = true;
    api('google_enregistrer', fd).then(function (j) { fillGoogle(j.reglages); toast('Réglages enregistrés'); loadStats(); return testGoogle(); })
      .catch(function (er) { err.textContent = er.message; err.hidden = false; })
      .finally(function () { btn.disabled = false; });
  });

  /* ---------- Photos du site ---------- */
  var photos = [], pcur = null, pblob = null;
  function loadPhotos() {
    return api('photos').then(function (j) { photos = j.photos; renderPhotos(); }).catch(function (e) { toast(e.message); });
  }
  function photoSrc(p) { return p.apercu || '../' + p.src; }
  function renderPhotos() {
    var rub = [];
    photos.forEach(function (p) { if (rub.indexOf(p.rubrique) < 0) rub.push(p.rubrique); });
    $('#photos-list').innerHTML = rub.map(function (r) {
      return '<h2 class="ph__rub">' + esc(r) + '</h2><div class="ph__grid">' + photos.filter(function (p) { return p.rubrique === r; }).map(function (p) {
        return '<button type="button" class="ph__c" data-photo="' + esc(p.id) + '"><img src="' + esc(photoSrc(p)) + '" alt="" loading="lazy"><b>' + esc(p.nom) + '</b><small>' + (p.modifiee ? 'Modifiée par vous' : 'Modifier') + '</small></button>';
      }).join('') + '</div>';
    }).join('');
  }
  /** Réduit la photo sur l'appareil avant l'envoi : rapide même en 4G, et sans la position GPS. */
  function reduire(file) {
    return new Promise(function (ok, ko) {
      var url = URL.createObjectURL(file), im = new Image();
      im.onload = function () {
        var r = Math.min(1, 1600 / Math.max(im.naturalWidth, im.naturalHeight));
        var c = document.createElement('canvas');
        c.width = Math.round(im.naturalWidth * r); c.height = Math.round(im.naturalHeight * r);
        c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { if (b) ok(b); else ko(new Error('Photo illisible.')); }, 'image/jpeg', 0.88);
      };
      im.onerror = function () { URL.revokeObjectURL(url); ko(new Error('Photo illisible sur cet appareil. Envoyez une photo JPG ou PNG.')); };
      im.src = url;
    });
  }
  function peditErr(t) { var e = $('#pedit-err'); e.textContent = t || ''; e.hidden = !t; }
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-photo]');
    if (c) {
      pcur = photos.filter(function (p) { return p.id === c.dataset.photo; })[0]; pblob = null; peditErr('');
      var f = $('#pedit-form'); f.reset();
      $('#pedit-nom').textContent = pcur.nom;
      $('#pedit-img').src = photoSrc(pcur);
      $('#pedit-txt').hidden = pcur.titre === null;
      f.titre.value = pcur.titre || ''; f.texte.value = pcur.texte || '';
      $('#pedit-reset').hidden = !pcur.modifiee;
      $('#pedit').showModal();
      return;
    }
    if (e.target.closest('[data-pedit-close]')) { $('#pedit').close(); return; }
    if (e.target.closest('#pedit-reset')) {
      if (!confirm("Remettre la photo et le texte d'origine ?")) return;
      api('photo_origine', { id: pcur.id }).then(function () { $('#pedit').close(); toast("Photo d'origine remise"); return loadPhotos(); }).catch(function (er) { peditErr(er.message); });
    }
  });
  document.addEventListener('change', function (e) {
    if (!e.target.closest('#pedit-form') || e.target.type !== 'file' || !e.target.files[0]) return;
    peditErr('');
    reduire(e.target.files[0]).then(function (b) { pblob = b; $('#pedit-img').src = URL.createObjectURL(b); }).catch(function (er) { pblob = null; peditErr(er.message); });
  });
  document.addEventListener('submit', function (e) {
    if (e.target.id !== 'pedit-form') return;
    e.preventDefault();
    var f = e.target, btn = $('button[type="submit"]', f), fd = new FormData();
    fd.append('id', pcur.id);
    if (pcur.titre !== null) { fd.append('titre', f.titre.value); fd.append('texte', f.texte.value); }
    if (pblob) fd.append('photo', pblob, 'photo.jpg');
    btn.disabled = true; btn.textContent = 'Envoi…'; peditErr('');
    api('photo_modifier', fd).then(function () { $('#pedit').close(); toast('Site mis à jour'); return loadPhotos(); })
      .catch(function (er) { peditErr(er.message); })
      .finally(function () { btn.disabled = false; btn.textContent = 'Enregistrer'; });
  });

  function go(v) {
    $$('.view').forEach(function (s) { s.hidden = s.id !== 'view-' + v; });
    $$('[data-view]').forEach(function (b) { b.classList.toggle('is-active', b.dataset.view === v); });
    if (v === 'overview') renderChart();
    if (v === 'admins') loadAdmins();
    if (v === 'google') loadGoogle();
    if (v === 'photos') loadPhotos();
  }

  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(renderChart, 120); });
  // Nouvelles demandes : rafraîchissement automatique toutes les 2 minutes
  setInterval(function () { if (!document.hidden) loadDevis(); }, 120000);

  loadStats();
  loadDevis();
})();
