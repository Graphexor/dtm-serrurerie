/* Aperçu GitHub Pages : remplace l'API PHP de l'espace artisan par des données FICTIVES.
   Chargé avant admin.js uniquement dans l'aperçu (dev/build-preview.sh). */
(function () {
  var STATS = window.DTM_DEMO_STATS || {};
  function ago(h) { var d = new Date(Date.now() - h * 3600e3); return d.toISOString().slice(0, 19) + '+01:00'; }
  var devis = [
    { id: 'D-DEMO-0001', created_at: ago(1.2), nom: 'Exemple – Client A', tel: '06 00 00 00 01', email: 'client.a@exemple.fr', ville: 'Aubervilliers', service: 'Ouverture de porte', delai: 'Urgent', message: 'Porte claquée, clés à l\'intérieur. 3e étage. (demande fictive de démonstration)', statut: 'nouveau' },
    { id: 'D-DEMO-0002', created_at: ago(5), nom: 'Exemple – Client B', tel: '06 00 00 00 02', email: 'client.b@exemple.fr', ville: 'Saint-Denis', service: 'Changement de serrure / cylindre', delai: 'Cette semaine', message: 'Changer le cylindre après un déménagement. (demande fictive de démonstration)', statut: 'nouveau' },
    { id: 'D-DEMO-0003', created_at: ago(26), nom: 'Exemple – Commerce C', tel: '06 00 00 00 03', email: 'commerce.c@exemple.fr', ville: 'Pantin', service: 'Vitrerie / vitrine', delai: 'Urgent', message: 'Vitrine fêlée, mise en sécurité puis remplacement. (demande fictive de démonstration)', statut: 'repondu', reponse_montant: '480', reponse_date: '', reponse_message: 'Bonjour, voici notre devis pour le remplacement de la vitrine.', reponse_at: ago(24) },
    { id: 'D-DEMO-0004', created_at: ago(70), nom: 'Exemple – Client D', tel: '06 00 00 00 04', email: 'client.d@exemple.fr', ville: 'La Courneuve', service: 'Pose de verrou / serrure multipoints', delai: 'Ce mois-ci', message: 'Ajout d\'un verrou haute sécurité. (demande fictive de démonstration)', statut: 'accepte', reponse_montant: '210', reponse_date: '', reponse_message: 'Bonjour, voici notre proposition.', reponse_at: ago(66) }
  ];
  var admins = [
    { email: 'vous@exemple.fr', created_at: ago(400), added_by: null, actif: true, super: true },
    { email: 'artisan@exemple.fr', created_at: ago(100), added_by: 'vous@exemple.fr', actif: true, super: false }
  ];
  var google = { ga_measurement_id: '', ga4_property_id: '', gsc_site_url: 'sc-domain:dtmultiservices.fr', compte: null };
  var photos = (window.DTM_DEMO_PHOTOS || {}).photos || [], origine = JSON.parse(JSON.stringify(photos));
  function photo(id) { return photos.filter(function (p) { return p.id === id; })[0]; }
  function find(id) { return devis.filter(function (d) { return d.id === id; })[0]; }
  function reply(obj) {
    return Promise.resolve(new Response(JSON.stringify(obj), { status: 200, headers: { 'Content-Type': 'application/json' } }));
  }
  var realFetch = window.fetch.bind(window);
  window.fetch = function (url, opt) {
    if (typeof url !== 'string' || url.indexOf('api.php?action=') !== 0) return realFetch(url, opt);
    var m = url.match(/action=([a-z_]+)(?:&range=(\d+))?/), action = m[1];
    var body = opt && opt.body && !(opt.body instanceof FormData) ? JSON.parse(opt.body) : {};
    switch (action) {
      case 'stats':
        var s = JSON.parse(JSON.stringify(STATS[m[2] || '30'] || STATS['30']));
        s.ok = true;
        return reply(s);
      case 'devis': return reply({ ok: true, devis: devis });
      case 'statut': find(body.id).statut = body.statut; return reply({ ok: true });
      case 'repondre':
        var d = find(body.id);
        d.statut = 'repondu'; d.reponse_montant = body.montant; d.reponse_date = body.date; d.reponse_message = body.message; d.reponse_at = ago(0);
        return reply({ ok: true });
      case 'supprimer': devis = devis.filter(function (d) { return d.id !== body.id; }); return reply({ ok: true });
      case 'photos': return reply({ ok: true, photos: photos });
      case 'photo_modifier':
        var p = photo(opt.body.get('id'));
        if (opt.body.get('titre')) { p.titre = p.nom = opt.body.get('titre'); p.texte = opt.body.get('texte'); }
        if (opt.body.get('photo')) p.apercu = URL.createObjectURL(opt.body.get('photo'));
        p.modifiee = true;
        return reply({ ok: true });
      case 'photo_origine':
        photos = photos.map(function (x) { return x.id === body.id ? JSON.parse(JSON.stringify(origine.filter(function (o) { return o.id === x.id; })[0])) : x; });
        return reply({ ok: true });
      case 'google': return reply({ ok: true, reglages: google });
      case 'google_enregistrer':
        ['ga_measurement_id', 'ga4_property_id', 'gsc_site_url'].forEach(function (k) { google[k] = opt.body.get(k); });
        if (opt.body.get('cle')) google.compte = 'exemple@demo.iam.gserviceaccount.com';
        return reply({ ok: true, reglages: google });
      case 'google_tester':
        return reply({ ok: true, tests: [['Suivi des visites sur le site', google.ga_measurement_id], ['Google Analytics', google.ga4_property_id && google.compte], ['Search Console', google.gsc_site_url && google.compte]].map(function (t) {
          return { nom: t[0], ok: !!t[1], detail: t[1] ? 'Connecté (démonstration)' : 'Pas encore réglé' };
        }) });
      case 'admins': return reply({ ok: true, admins: admins });
      case 'admin_ajouter':
        admins.push({ email: body.email, created_at: ago(0), added_by: 'vous@exemple.fr', actif: false, super: false });
        return reply({ ok: true, invitation: true });
      case 'admin_retirer': admins = admins.filter(function (a) { return a.email !== body.email; }); return reply({ ok: true });
      default: return reply({ ok: false, erreur: 'Action inconnue' });
    }
  };
})();
