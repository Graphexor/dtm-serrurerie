/* =========================================================
 * DTM Multiservices – scripts du site public
 * ========================================================= */

/* ---------- Consentement cookies (obligatoire en France pour Google Analytics) ----------
 * Google Analytics n'est chargé QU'APRÈS acceptation. Choix mémorisé 13 mois maximum. */
var CONSENT_KEY = 'dtm_consent';
var CONSENT_DAYS = 395;

function getConsent() {
  try {
    var c = JSON.parse(localStorage.getItem(CONSENT_KEY) || 'null');
    if (c && Date.now() - c.at < CONSENT_DAYS * 864e5) return c.v;
  } catch (e) {}
  return null;
}
function setConsent(v) {
  try { localStorage.setItem(CONSENT_KEY, JSON.stringify({ v: v, at: Date.now() })); } catch (e) {}
}

function loadGA() {
  if (window.__gaLoaded) return;
  window.__gaLoaded = true;
  // L'identifiant (G-…) se règle dans l'espace admin, page « Google et API »
  Promise.resolve({}).then(function (j) { if (j.id) startGA(j.id); }).catch(function () {});
}
function startGA(GA_ID) {
  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { dataLayer.push(arguments); };
  gtag('js', new Date());
  gtag('config', GA_ID);
  var s = document.createElement('script');
  s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GA_ID);
  document.head.appendChild(s);
}

function showCookieBanner() {
  if (document.getElementById('cookies')) return;
  var box = document.createElement('div');
  box.className = 'cookies';
  box.id = 'cookies';
  box.setAttribute('role', 'dialog');
  box.setAttribute('aria-label', 'Cookies');
  box.innerHTML =
    '<b>Mesure d\'audience</b>' +
    '<p>Avec votre accord, nous utilisons Google Analytics pour compter les visites et améliorer le site. Aucun cookie publicitaire. <a href="/confidentialite/">En savoir plus</a></p>' +
    '<div class="cookies__btns">' +
    '<button type="button" class="btn btn--outline" data-consent="denied">Refuser</button>' +
    '<button type="button" class="btn btn--solid" data-consent="granted">Accepter</button>' +
    '</div>';
  document.body.appendChild(box);
}

document.addEventListener('click', function (e) {
  var c = e.target.closest('[data-consent]');
  if (c) {
    setConsent(c.dataset.consent);
    document.getElementById('cookies').remove();
    if (c.dataset.consent === 'granted') loadGA();
    else if (window.__gaLoaded) location.reload(); // retrait de l'accord : on recharge sans Analytics
    return;
  }
  if (e.target.closest('[data-cookies]')) { e.preventDefault(); showCookieBanner(); }
});

var consent = getConsent();
if (consent === 'granted') loadGA();
else if (consent === null) showCookieBanner();

/* ---------- Menu mobile ---------- */
var burger = document.querySelector('.burger');
if (burger) {
  var setMenu = function (on) {
    document.body.classList.toggle('menu-open', on);
    burger.setAttribute('aria-expanded', on);
  };
  burger.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
  document.getElementById('menu').addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
}

/* ---------- Suivi des clics "Appeler" (si Analytics accepté) ---------- */
document.querySelectorAll('[data-track]').forEach(function (el) {
  el.addEventListener('click', function () {
    if (typeof window.gtag === 'function') gtag('event', el.href.indexOf('https://wa.me/') === 0 ? 'clic_whatsapp' : 'clic_telephone', { emplacement: el.dataset.track });
  });
});

/* ---------- Formulaire de devis → /api/devis.php ---------- */
var form = document.getElementById('form-devis');
if (form) {
  form.elements.t.value = Date.now();
  var ok = form.querySelector('.form__ok');
  var ko = form.querySelector('.form__ko');
  var btn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    ok.hidden = true; ko.hidden = true;
    var valid = true;
    form.querySelectorAll('[required]').forEach(function (f) {
      var bad = f.type === 'checkbox' ? !f.checked : !f.value.trim();
      f.classList.toggle('is-err', bad);
      if (bad) valid = false;
    });
    if (!valid) { ko.textContent = 'Merci de compléter les champs en rouge.'; ko.hidden = false; return; }

    btn.disabled = true;
    var label = btn.textContent;
    btn.textContent = 'Envoi en cours…';
    var data = new FormData(form);
    var ville = form.elements.ville.defaultValue;

    Promise.resolve({ json: function () { return { ok: false, erreur: 'Version de démonstration : le formulaire sera actif sur le site final.' }; } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) {
          Object.keys(j.champs || {}).forEach(function (k) { if (form.elements[k]) form.elements[k].classList.add('is-err'); });
          throw new Error(j.erreur || 'Envoi impossible');
        }
        if (typeof window.gtag === 'function') gtag('event', 'demande_devis', { service: data.get('service') });
        form.reset();
        form.elements.ville.value = ville;
        form.elements.t.value = Date.now();
        ok.hidden = false;
      })
      .catch(function (err) {
        ko.textContent = (err && err.message && err.message !== 'Failed to fetch' ? err.message : 'Envoi impossible pour le moment.') + ' Vous pouvez aussi appeler le 07 78 93 98 45.';
        ko.hidden = false;
      })
      .finally(function () { btn.disabled = false; btn.textContent = label; });
  });
}
