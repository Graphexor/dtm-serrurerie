<?php
/*
 * Génère les pages statiques du site :
 *   - une page par ville  (site/serrurier-<ville>/index.html)
 *   - mentions légales et politique de confidentialité
 *   - sitemap.xml
 * Utilisation (depuis le dossier du projet) :  php -c dev/php.ini dev/build-pages.php
 * Pages statiques = chargement très rapide, idéal pour le référencement.
 */
declare(strict_types=1);

const SITE  = 'https://www.dtm-serrurerie.fr';   // à remplacer par le vrai domaine
const TEL   = '07 78 93 98 45';
const TEL_I = '+33778939845';
const MAIL  = 'depannetoutmultiservices@gmail.com';
const VER   = '8';                               // version des fichiers CSS/JS (cache)

$OUT    = __DIR__ . '/../site';
$VILLES = require __DIR__ . '/villes.php';
$TODAY  = date('Y-m-d');

$PHOTOS = [
    'remplacement-cylindre-porte-aubervilliers' => 'Cylindre de serrure sur porte d\'entrée en bois',
    'remplacement-vitrage-porte-interieure'     => 'Porte vitrée déposée pour remplacement du vitrage',
    'vitrine-cassee-commerce-ile-de-france'     => 'Vitrage feuilleté de vitrine impacté avant remplacement',
    'changement-vitrage-fenetre-bois'           => 'Remplacement de vitrage sur fenêtre en bois',
    'installation-ferme-porte-groom-neuf'       => 'Ferme-porte neuf installé sur porte de hall',
    'pose-verrou-haute-securite'                => 'Pose d\'un verrou en applique sur porte d\'entrée',
    'remplacement-vitrine-magasin-aubervilliers'=> 'Vitrine de commerce cassée, mise en sécurité',
    'installation-serrure-cylindre-laiton'      => 'Cylindre de serrure en laiton posé sur porte',
    'ancien-groom-a-remplacer'                  => 'Ancien ferme-porte usé avant remplacement',
    'porte-entree-serrure-verrou-pose'          => 'Porte d\'entrée avec verrou et poignée posés',
];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function jsonld(array $d): string {
    return '<script type="application/ld+json">' . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>';
}
function nw(string $s): string { return "<span class=\"nw\">" . h($s) . "</span>"; }
function villeNom(array $v): string { return $v['nom_long'] ?? $v['nom']; }
function prep(array $v): string {   // "à Saint-Denis", "au Bourget", "à Paris 18e"
    return str_starts_with($v['nom'], 'Le ') ? 'au ' . substr($v['nom'], 3) : 'à ' . $v['nom'];
}

const PHONE_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>';

/* ---------- Gabarit commun ---------- */
function page(array $p): string {
    $robots = $p['robots'] ?? 'index, follow, max-image-preview:large';
    $ld = implode("\n", array_map('jsonld', $p['ld'] ?? []));
    $canon = SITE . $p['path'];
    return '<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . h($p['title']) . '</title>
<meta name="description" content="' . h($p['desc']) . '">
<link rel="canonical" href="' . h($canon) . '">
<meta name="robots" content="' . $robots . '">
<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="' . h($p['title']) . '">
<meta property="og:description" content="' . h($p['desc']) . '">
<meta property="og:url" content="' . h($canon) . '">
<meta property="og:image" content="' . SITE . '/assets/img/porte-entree-serrure-verrou-pose.webp">
<meta name="theme-color" content="#0E1433">
<link rel="icon" type="image/png" href="/assets/img/logo-dtm.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=' . VER . '">
' . $ld . '
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>
<div class="topbar">
  <div class="wrap topbar__in">
    <span class="live"><i></i> Disponible maintenant · Aubervilliers &amp; Île-de-France</span>
    <span class="topbar__right">Urgence 24h/24 – 7j/7 · <a href="tel:' . TEL_I . '" data-track="tel_topbar">' . TEL . '</a></span>
  </div>
</div>
<header class="header">
  <div class="wrap header__in">
    <a href="/" class="brand" aria-label="DTM Multiservices – accueil"><img src="/assets/img/logo-dtm-blanc.png" alt="Logo DTM Multiservices, serrurier à Aubervilliers" width="150" height="71"></a>
    <nav class="nav" aria-label="Navigation principale">
      <a href="/#services">Services</a><a href="/#realisations">Réalisations</a><a href="/#zones">Zones d\'intervention</a><a href="/#faq">FAQ</a><a href="#devis">Devis</a>
    </nav>
    <a class="btn btn--call" href="tel:' . TEL_I . '" data-track="tel_header">' . PHONE_SVG . TEL . '</a>
  </div>
</header>
<main id="contenu">
' . $p['body'] . '
</main>
' . footer() . '
<a class="mobile-call" href="tel:' . TEL_I . '" data-track="tel_mobile_bar">' . PHONE_SVG . 'Appeler un serrurier · 24h/24</a>
<script src="/assets/js/main.js?v=' . VER . '"></script>
</body>
</html>
';
}

function footer(): string {
    global $VILLES;
    $links = '';
    foreach ($VILLES as $slug => $v) $links .= '<a href="/serrurier-' . $slug . '/">Serrurier ' . h($v['nom']) . '</a><br>';
    return '<footer class="footer">
  <div class="wrap footer__in">
    <div>
      <img src="/assets/img/logo-dtm-blanc.png" alt="DTM Multiservices" width="140" height="67" loading="lazy">
      <p>Serrurier, vitrier et dépannage multiservices à Aubervilliers et en Île-de-France.</p>
    </div>
    <div>
      <h4>Contact</h4>
      <p><a href="tel:' . TEL_I . '">' . TEL . '</a><br><a href="mailto:' . MAIL . '">' . MAIL . '</a><br>Aubervilliers (93300)</p>
    </div>
    <div>
      <h4>Villes</h4>
      <p><a href="/">Serrurier Aubervilliers</a><br>' . $links . '</p>
    </div>
    <div>
      <h4>Infos</h4>
      <p><a href="/mentions-legales/">Mentions légales</a><br><a href="/confidentialite/">Confidentialité</a><br><a href="#" data-cookies>Gérer les cookies</a><br><a href="/admin/" rel="nofollow">Espace artisan</a></p>
    </div>
  </div>
  <p class="footer__legal wrap">© ' . date('Y') . ' DTM Multiservices · Serrurier Aubervilliers et Île-de-France</p>
</footer>';
}

function devisForm(string $ville = ''): string {
    $opts = '';
    foreach (['Ouverture de porte', 'Changement de serrure / cylindre', 'Pose de verrou / serrure multipoints', 'Remplacement de porte',
              'Vitrerie / vitrine', 'Ferme-porte (groom)', 'Boîte aux lettres / cave', 'Autre'] as $o) $opts .= '<option>' . h($o) . '</option>';
    return '<form class="form" id="form-devis" action="/api/devis.php" method="post" novalidate>
      <input type="hidden" name="t" value="0">
      <div class="hp" aria-hidden="true"><label>Site web<input name="site_web" tabindex="-1" autocomplete="off"></label></div>
      <div class="form__row">
        <label>Nom<input name="nom" required autocomplete="name" placeholder="Votre nom"></label>
        <label>Téléphone<input name="tel" required type="tel" autocomplete="tel" placeholder="06 00 00 00 00"></label>
      </div>
      <div class="form__row">
        <label>E-mail<input name="email" type="email" autocomplete="email" placeholder="vous@exemple.fr"></label>
        <label>Ville ou code postal<input name="ville" required value="' . h($ville) . '" placeholder="Aubervilliers"></label>
      </div>
      <label>Type d\'intervention<select name="service" required><option value="">Choisir…</option>' . $opts . '</select></label>
      <fieldset class="seg">
        <legend>Délai souhaité</legend>
        <label><input type="radio" name="delai" value="Urgent" checked><span>Urgent</span></label>
        <label><input type="radio" name="delai" value="Cette semaine"><span>Cette semaine</span></label>
        <label><input type="radio" name="delai" value="Pas pressé"><span>Pas pressé</span></label>
      </fieldset>
      <label>Votre message<textarea name="message" rows="4" placeholder="Ex. : porte d\'entrée en bois, serrure 3 points qui bloque…"></textarea></label>
      <label class="check"><input type="checkbox" name="rgpd" value="1" required> J\'accepte que mes données soient utilisées uniquement pour traiter ma demande de devis (<a href="/confidentialite/">en savoir plus</a>).</label>
      <button class="btn btn--amber btn--lg btn--block" type="submit">Envoyer ma demande de devis</button>
      <p class="form__ok" role="status" hidden>Merci ! Votre demande est bien reçue. Nous vous rappelons très vite.</p>
      <p class="form__ko" role="alert" hidden></p>
    </form>';
}

/* ---------- Pages ville ---------- */
$SERVICES = [
    ['Ouverture de porte', 'Porte claquée ou fermée à clé, clés perdues ou cassées : ouverture fine sans casse dès que possible.'],
    ['Changement de serrure & cylindre', 'Après une effraction, une perte de clés ou un emménagement. Cylindres européens, modèles A2P.'],
    ['Verrou & serrure multipoints', 'Verrou en applique, serrure 3 points, cornière anti-pince pour renforcer la porte.'],
    ['Vitrerie & vitrine', 'Vitrine cassée, double vitrage, carreau de porte : mise en sécurité puis remplacement.'],
    ['Ferme-porte (groom)', 'Remplacement et réglage pour halls d\'immeuble, commerces et locaux.'],
    ['Boîte aux lettres & cave', 'Ouverture et changement de serrure de boîte aux lettres, de cave ou de box.'],
];

$sitemap = [['/', '1.0', 'weekly']];

foreach ($VILLES as $slug => $v) {
    $path = '/serrurier-' . $slug . '/';
    $nom = $v['nom']; $long = villeNom($v); $a = prep($v);

    $secteurs = implode('', array_map(fn($s) => '<li>' . h($s) . '</li>', $v['secteurs']));
    $services = implode('', array_map(fn($s) => '<article class="svc"><h3>' . h($s[0]) . '</h3><p>' . h($s[1]) . '</p></article>', $SERVICES));
    $photos = '';
    foreach ($v['photos'] as $i => $ph) {
        $photos .= '<figure class="g"><img src="/assets/img/' . $ph . '.webp" alt="' . h($PHOTOS[$ph]) . '" loading="lazy" width="750" height="1000"><figcaption>' . h($PHOTOS[$ph]) . '</figcaption></figure>';
    }
    $faq = implode('', array_map(fn($q) => '<details><summary>' . h($q[0]) . '</summary><p>' . h($q[1]) . '</p></details>', $v['faq']));
    $voisines = implode('', array_map(fn($s) => '<li><a href="/serrurier-' . $s . '/">Serrurier ' . h($VILLES[$s]['nom']) . ' <small>' . $VILLES[$s]['cp'] . '</small></a></li>', $v['voisines']));
    $texte = implode('', array_map(fn($t) => '<p>' . h($t) . '</p>', $v['texte']));

    $body = '
<nav class="crumbs wrap" aria-label="Fil d\'Ariane"><a href="/">Accueil</a> <span>›</span> <span aria-current="page">Serrurier ' . h($nom) . '</span></nav>
<section class="hero hero--city">
  <div class="wrap hero__city">
    <p class="eyebrow">Serrurier ' . h($nom) . ' · ' . $v['cp'] . '</p>
    <h1>Serrurier ' . nw($a) . ' <span>dépannage 24h/24</span></h1>
    <p class="hero__lead">' . h($v['accroche']) . ' Prix annoncé avant le déplacement, devis gratuit.</p>
    <div class="hero__ctas">
      <a class="btn btn--amber btn--lg" href="tel:' . TEL_I . '" data-track="tel_hero_' . $slug . '">' . PHONE_SVG . 'Appeler le ' . TEL . '</a>
      <a class="btn btn--ghost btn--lg" href="#devis">Demander un devis gratuit</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap city">
    <div class="city__text">
      <p class="eyebrow eyebrow--dark">Votre serrurier ' . h($a) . '</p>
      <h2>Un artisan local pour ' . nw($long) . '</h2>
      ' . $texte . '
      <p>Basés à Aubervilliers, nous nous déplaçons ' . h($a) . ' 24h/24 et 7j/7, y compris les week-ends et jours fériés. Le prix vous est annoncé au téléphone, puis confirmé par un devis écrit avant toute intervention.</p>
    </div>
    <aside class="city__card">
      <h3>Secteurs desservis ' . nw($a) . '</h3>
      <ul class="city__list">' . $secteurs . '</ul>
      <a class="btn btn--amber btn--block" href="tel:' . TEL_I . '" data-track="tel_card_' . $slug . '">' . PHONE_SVG . TEL . '</a>
    </aside>
  </div>
</section>

<section class="section section--soft">
  <div class="wrap">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Prestations</p><h2>Nos interventions ' . nw($a) . '</h2></header>
    <div class="services services--plain">' . $services . '</div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Réalisations</p><h2>Exemples de chantiers</h2><p>Photos de nos interventions réelles en Île-de-France.</p></header>
    <div class="gallery gallery--3">' . $photos . '</div>
  </div>
</section>

<section class="section section--soft" id="devis">
  <div class="wrap devis">
    <div class="devis__intro">
      <p class="eyebrow eyebrow--dark">Devis gratuit</p>
      <h2>Demande de devis ' . nw($a) . '</h2>
      <p>Pour une urgence (porte claquée, effraction), appelez directement : c\'est le plus rapide.</p>
      <a class="call-card" href="tel:' . TEL_I . '" data-track="tel_devis_' . $slug . '"><span>Urgence</span><b>' . TEL . '</b><small>24h/24 · 7j/7</small></a>
    </div>
    ' . devisForm($nom) . '
  </div>
</section>

<section class="section" id="faq">
  <div class="wrap faq">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Questions fréquentes</p><h2>Serrurier ' . nw($a) . '&nbsp;: vos questions</h2></header>
    ' . $faq . '
  </div>
</section>

<section class="section section--soft">
  <div class="wrap">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Autour de ' . h($nom) . '</p><h2>Nous intervenons aussi à</h2></header>
    <ul class="cities cities--links cities--5"><li class="is-home"><a href="/">Aubervilliers <small>93300</small></a></li>' . $voisines . '</ul>
  </div>
</section>';

    $title = 'Serrurier ' . $nom . ' (' . $v['cp'] . ') 24h/24 – Dépannage, ouverture de porte | DTM';
    $desc = 'Serrurier ' . $a . ' (' . $v['cp'] . ') disponible 24h/24 : ouverture de porte, changement de serrure et cylindre, vitrerie, ferme-porte. Prix annoncé avant de venir. ☎ ' . TEL . '.';

    $ld = [
        ['@context' => 'https://schema.org', '@type' => 'Service',
         'name' => 'Serrurier ' . $long, 'serviceType' => 'Serrurerie et dépannage',
         'provider' => ['@id' => SITE . '/#entreprise', '@type' => 'Locksmith', 'name' => 'DTM Multiservices', 'telephone' => TEL_I, 'url' => SITE . '/'],
         'areaServed' => ['@type' => str_starts_with($slug, 'paris') ? 'AdministrativeArea' : 'City', 'name' => $long, 'postalCode' => $v['cp']],
         'url' => SITE . $path],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => SITE . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Serrurier ' . $nom, 'item' => SITE . $path]]],
        ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) =>
            ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $v['faq'])],
    ];

    @mkdir($OUT . $path, 0755, true);
    file_put_contents($OUT . $path . 'index.html', page(['title' => $title, 'desc' => $desc, 'path' => $path, 'ld' => $ld, 'body' => $body]));
    $sitemap[] = [$path, '0.8', 'monthly'];
    echo "✔ $path\n";
}

/* ---------- Pages légales ---------- */
function todo(string $s): string { return '<mark class="todo">' . h($s) . '</mark>'; }

$legal = [
'/mentions-legales/' => ['Mentions légales', 'Mentions légales du site DTM Multiservices, serrurier à Aubervilliers.', '
<h2>Éditeur du site</h2>
<p><strong>DTM Multiservices</strong> (Dépanne Tout Multiservices)<br>
Forme juridique : ' . todo('à compléter (ex. entreprise individuelle, SASU…)') . '<br>
SIRET : ' . todo('à compléter') . '<br>
Adresse : ' . todo('numéro et rue à compléter') . ', 93300 Aubervilliers<br>
Téléphone : <a href="tel:' . TEL_I . '">' . TEL . '</a><br>
E-mail : <a href="mailto:' . MAIL . '">' . MAIL . '</a><br>
N° de TVA intracommunautaire : ' . todo('à compléter, ou « TVA non applicable, art. 293 B du CGI »') . '<br>
Directeur de la publication : ' . todo('nom et prénom du dirigeant') . '</p>

<h2>Hébergement</h2>
<p>' . todo('Nom de l\'hébergeur, adresse et téléphone (ex. o2switch, OVH, Hostinger…)') . '</p>

<h2>Assurance professionnelle</h2>
<p>' . todo('Nom de l\'assureur, n° de contrat et zone couverte (responsabilité civile professionnelle et, le cas échéant, garantie décennale)') . '</p>

<h2>Médiation de la consommation</h2>
<p>Conformément aux articles L.612-1 et suivants du Code de la consommation, en cas de litige non résolu avec nous, le client particulier peut recourir gratuitement au médiateur de la consommation suivant : ' . todo('nom, adresse et site du médiateur auquel l\'entreprise adhère') . '.</p>

<h2>Propriété intellectuelle</h2>
<p>Les textes, photos et le logo de ce site appartiennent à DTM Multiservices. Toute reproduction sans autorisation est interdite.</p>

<h2>Données personnelles et cookies</h2>
<p>Voir notre <a href="/confidentialite/">politique de confidentialité</a>.</p>'],

'/confidentialite/' => ['Politique de confidentialité', 'Comment DTM Multiservices utilise et protège vos données personnelles et les cookies du site.', '
<h2>Qui est responsable de vos données ?</h2>
<p>DTM Multiservices, Aubervilliers (93300) — <a href="mailto:' . MAIL . '">' . MAIL . '</a>.</p>

<h2>Quelles données et pourquoi ?</h2>
<p>Quand vous demandez un devis, nous recevons : votre nom, votre téléphone, votre e-mail (facultatif), votre ville, le type d\'intervention et votre message. Ces données servent <strong>uniquement</strong> à vous recontacter et à établir votre devis. Elles ne sont jamais vendues ni utilisées pour de la publicité.</p>
<p>Base légale : les mesures précontractuelles prises à votre demande (article 6.1.b du RGPD).</p>

<h2>Combien de temps ?</h2>
<p>Les demandes de devis sont conservées <strong>3 ans</strong> après notre dernier échange, puis supprimées. Les factures sont conservées 10 ans, comme l\'exige la loi.</p>

<h2>Qui y a accès ?</h2>
<p>Seulement DTM Multiservices et notre hébergeur, ' . todo('nom de l\'hébergeur') . ', qui stocke le site et les demandes en France ou dans l\'Union européenne.</p>

<h2>Cookies et mesure d\'audience</h2>
<p>Avec votre accord seulement, nous utilisons <strong>Google Analytics</strong> pour savoir combien de personnes visitent le site et d\'où elles viennent. Ces cookies sont conservés 13 mois au maximum. Si vous refusez, aucun cookie de mesure n\'est déposé et le site fonctionne normalement.</p>
<p>Vous pouvez changer d\'avis à tout moment : <a href="#" data-cookies>gérer mes cookies</a>.</p>
<p>L\'espace réservé à l\'artisan utilise un cookie de session strictement nécessaire à la connexion, qui n\'est pas soumis à consentement.</p>

<h2>Vos droits</h2>
<p>Vous pouvez demander l\'accès à vos données, leur correction, leur suppression, ou vous opposer à leur utilisation, en écrivant à <a href="mailto:' . MAIL . '">' . MAIL . '</a>. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la <a href="https://www.cnil.fr/fr/plaintes" rel="noopener" target="_blank">CNIL</a>.</p>'],
];

foreach ($legal as $path => [$titre, $desc, $html]) {
    $body = '
<nav class="crumbs wrap" aria-label="Fil d\'Ariane"><a href="/">Accueil</a> <span>›</span> <span aria-current="page">' . h($titre) . '</span></nav>
<section class="section legal"><div class="wrap legal__in"><h1>' . h($titre) . '</h1><p class="muted">Dernière mise à jour : ' . date('d/m/Y') . '</p>' . $html . '</div></section>';
    @mkdir($OUT . $path, 0755, true);
    file_put_contents($OUT . $path . 'index.html', page(['title' => $titre . ' | DTM Multiservices', 'desc' => $desc, 'path' => $path, 'body' => $body]));
    $sitemap[] = [$path, '0.2', 'yearly'];
    echo "✔ $path\n";
}

/* ---------- Sitemap ---------- */
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($sitemap as [$p, $prio, $freq]) {
    $xml .= "  <url>\n    <loc>" . SITE . $p . "</loc>\n    <lastmod>$TODAY</lastmod>\n    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
}
file_put_contents($OUT . '/sitemap.xml', $xml . "</urlset>\n");
echo "✔ /sitemap.xml (" . count($sitemap) . " pages)\n";
