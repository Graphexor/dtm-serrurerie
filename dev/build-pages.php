<?php
/*
 * Génère TOUTES les pages publiques du site :
 *   - la page d'accueil               (site/index.html)
 *   - une page par ville / département (site/serrurier-<ville>/index.html)
 *   - la grille tarifaire             (site/tarifs/index.html, tarifs dans dev/tarifs.php)
 *   - mentions légales et confidentialité
 *   - sitemap.xml
 * Utilisation (depuis le dossier du projet) :  php -c dev/php.ini dev/build-pages.php
 * Pages statiques = chargement très rapide, idéal pour le référencement.
 * Le script vérifie aussi la longueur des titres (≤ 60) et des meta descriptions (≤ 155).
 */
declare(strict_types=1);

const SITE  = 'https://www.dtmultiservices.fr';
const TEL   = '07 78 93 98 45';
const TEL_I = '+33778939845';
const MAIL  = 'depannetoutmultiservices@gmail.com';
const VER   = '13';                              // version des fichiers CSS/JS (cache)

$OUT      = __DIR__ . '/../site';
$VILLES   = require __DIR__ . '/villes.php';
$SERV_OPT = require __DIR__ . '/../site/app/services.php';
$TARIFS   = require __DIR__ . '/tarifs.php';
$TODAY    = date('Y-m-d');
$WARN     = [];

/* Légende de chaque photo (le nom du fichier décrit déjà l'image, pour Google Images) */
$PHOTOS = [
    'ouverture-porte-fermee-cle-avant'  => 'Porte fermée à clé avant l\'ouverture',
    'ouverture-porte-fermee-cle-apres'  => 'La même porte ouverte par le serrurier',
    'porte-appartement-neuve-posee'     => 'Porte d\'appartement neuve posée dans son cadre',
    'serrurier-ouvre-porte-claquee'    => 'Serrurier en train d\'ouvrir une porte claquée',
    'cle-coincee-dans-serrure'         => 'Clé coincée dans la serrure d\'une porte',
    'changement-cylindre-en-main' => 'Cylindre de serrure tenu en main lors d\'un remplacement',
    'porte-serrure-poignee'            => 'Porte avec serrure et poignée sur plaque',
    'cylindre-a2p-vachette-radial'     => 'Cylindre A2P Vachette Radial',
    'serrure-3-points-en-applique'     => 'Serrure 3 points en applique posée sur une porte d\'entrée',
    'cylindre-neuf-cles-porte-bois'          => 'Cylindre neuf avec ses clés sur une porte en bois',
    'ouverture-porte-claquee-serrurier' => 'Serrurier en train d\'ouvrir une porte d\'appartement',
    'serrure-cassee-porte' => 'Serrure cassée, cylindre arraché, sur une porte rouge',
    'mise-en-securite-vitrines-panneaux-bois'=> 'Vitrines protégées par des panneaux de bois avant une manifestation',
    'changement-cylindre-cles-neuves' => 'Essai des clés neuves après changement du cylindre',
    'baie-vitree-fissuree'                   => 'Baie vitrée fissurée avant remplacement',
    'baie-vitree-vitrage-neuf'               => 'Baie vitrée après remplacement du vitrage',
    'serrure-porte-usee' => 'Serrure usée sur une porte d\'entrée ancienne',
    'rideau-metallique-commerce-debloque'    => 'Commerce rouvert après déblocage du rideau métallique',
    'ouverture-boite-aux-lettres-serrurier' => 'Changement de serrure d\'une boîte aux lettres',
    'porte-cave-bois-verrous'                => 'Porte de cave en bois équipée de deux verrous',
    'changement-vitrage-fenetre-bois'        => 'Remplacement de vitrage sur fenêtre en bois',
    'porte-vitree-vitrage-neuf'              => 'Porte intérieure vitrée avec son vitrage neuf',
    'cloison-vitree-verriere-bureau'         => 'Cloison vitrée type verrière dans un bureau',
    'pose-verrou-haute-securite'             => 'Pose d\'un verrou en applique sur porte d\'entrée',
    'cylindre-europeen-neuf-porte'           => 'Cylindre européen neuf posé sur une porte',
    'installation-ferme-porte-groom-neuf'    => 'Ferme-porte neuf installé sur porte de hall',
    'ecran-visualisation-entree'             => 'Judas numérique posé à l\'entrée d\'un logement',
    'vitrine-cassee-commerce-ile-de-france'  => 'Vitrage de vitrine impacté avant remplacement',
    'vitrine-commerce-avant'                 => 'Vitrine de librairie brisée avant intervention',
    'vitrine-commerce-apres'                 => 'Vitrine de librairie fermée par des panneaux',
    'porte-cave-avant'                       => 'Ancienne porte de cave cassée',
    'porte-cave-apres'                       => 'Porte de cave neuve en bois, fabriquée sur mesure',
    'verrou-porte-avant'                     => 'Porte sans serrure avant la pose du verrou',
    'verrou-porte-apres'                     => 'Verrou à cylindre neuf posé sur la porte',
    'antivol-moto-avant'                     => 'Antivol de moto bloqué sur la roue',
    'antivol-moto-apres'                     => 'Antivol de moto coupé et retiré',
];

/* Marques posées et dépannées (liste fournie par l'artisan) */
$MARQUES = ['Fichet' => 'fichet-logo.webp', 'Picard' => 'picard.svg', 'Héraclès' => 'heracles.webp', 'Mottura' => 'mottura.svg', 'JPM' => 'jpm.webp', 'Bricard' => 'bricard.webp',
            'Dierre' => 'dierre.webp', 'Vachette' => 'vachette.webp', 'Keso' => 'keso.webp', 'Kaba' => 'kaba.svg', 'Muel' => 'muel.webp', 'VAK' => 'vak.webp'];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function jsonld(array $d): string {
    return '<script type="application/ld+json">' . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>';
}
function nw(string $s): string { return "<span class=\"nw\">" . h($s) . "</span>"; }
function villeNom(array $v): string { return $v['nom_long'] ?? $v['nom']; }
function prep(array $v): string {   // "à Saint-Denis", "au Bourget", "dans les Hauts-de-Seine"
    if (isset($v['prep'])) return $v['prep'];
    return str_starts_with($v['nom'], 'Le ') ? 'au ' . substr($v['nom'], 3) : 'à ' . $v['nom'];
}
/** "de Saint-Denis", "du Bourget", "des Hauts-de-Seine", "du Val-d'Oise" */
function autour(array $v): string {
    $a = prep($v);
    foreach (['dans les ' => 'des ', 'dans le ' => 'du ', 'au ' => 'du ', 'à ' => 'de '] as $from => $to)
        if (str_starts_with($a, $from)) return $to . substr($a, strlen($from));
    return 'de ' . $v['nom'];
}
/** <img> avec largeur/hauteur réelles (évite les sauts de mise en page). */
function img(string $name, string $alt, string $attrs = 'loading="lazy"'): string {
    global $OUT;
    $f = $OUT . '/assets/img/' . $name . '.webp';
    if (!is_file($f)) throw new RuntimeException("Photo introuvable : $name");
    [$w, $hgt] = getimagesize($f);
    return '<img src="/assets/img/' . $name . '.webp" alt="' . h($alt) . '" width="' . $w . '" height="' . $hgt . '" data-ph="' . $name . '" ' . $attrs . '>';
}
/** Vérifie les longueurs recommandées pour Google. */
function checkSeo(string $path, string $title, string $desc): void {
    global $WARN;
    $t = mb_strlen($title); $d = mb_strlen($desc);
    if ($t > 60) $WARN[] = "$path : titre de $t caractères (max 60)";
    if ($d > 155 || $d < 110) $WARN[] = "$path : description de $d caractères (idéal 110 à 155)";
}

const PHONE_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>';

/* ---------- Gabarit commun ---------- */
function page(array $p): string {
    checkSeo($p['path'], $p['title'], $p['desc']);
    $robots = $p['robots'] ?? 'index, follow, max-image-preview:large';
    $ld = implode("\n", array_map('jsonld', $p['ld'] ?? []));
    $canon = SITE . $p['path'];
    $home = $p['path'] === '/';
    $pre = $home ? '' : '/';                            // ancres de l'accueil depuis les autres pages
    $devis = !empty($p['form']) ? '#devis' : '/#devis';
    $nav = '';
    foreach (['Accueil' => $home ? '#top' : '/', 'Dépannage' => $pre . '#depannage', 'Vitrerie' => $pre . '#vitrerie', 'Menuiserie' => $pre . '#menuiserie', 'Installation' => $pre . '#installation',
              'Réalisations' => $pre . '#realisations', 'Tarifs' => '/tarifs/', 'Zones' => $pre . '#zones', 'FAQ' => $pre . '#faq', 'Devis' => $devis] as $l => $u)
        $nav .= '<a href="' . $u . '"' . ($u === $p['path'] || $u === '#top' ? ' aria-current="page"' : '') . '>' . $l . '</a>';
    $ogImg = $p['og'] ?? 'cylindre-neuf-cles-porte-bois';
    return '<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . h($p['title']) . '</title>
<meta name="description" content="' . h($p['desc']) . '">
<link rel="canonical" href="' . h($canon) . '">
<meta name="robots" content="' . $robots . '">
' . ($p['head'] ?? '') . '<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="DTMultiservices">
<meta property="og:title" content="' . h($p['title']) . '">
<meta property="og:description" content="' . h($p['desc']) . '">
<meta property="og:url" content="' . h($canon) . '">
<meta property="og:image" content="' . SITE . '/assets/img/' . $ogImg . '.webp">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#101640">
<link rel="icon" type="image/png" href="/assets/img/logo-dtm.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=' . VER . '">
<!-- Google Analytics : chargé seulement après accord du visiteur (voir assets/js/main.js) -->
' . $ld . '
</head>
<body id="top">
<a class="skip" href="#contenu">Aller au contenu</a>
<div class="topbar">
  <div class="wrap topbar__in">
    <span class="live"><i></i> Disponible maintenant · Aubervilliers &amp; Île-de-France</span>
    <span class="topbar__right">Urgence 24h/24 – 7j/7 · <a href="tel:' . TEL_I . '" data-track="tel_topbar">' . TEL . '</a></span>
  </div>
</div>
<header class="header">
  <div class="wrap header__in">
    <a href="/" class="brand" aria-label="DTMultiservices – accueil"><img src="/assets/img/logo-dtm-blanc.png" alt="Logo DTMultiservices, serrurier à Aubervilliers" width="150" height="71"></a>
    <nav class="nav" id="menu" aria-label="Navigation principale">
      ' . $nav . '
    </nav>
    <a class="btn btn--call" href="tel:' . TEL_I . '" data-track="tel_header">' . PHONE_SVG . TEL . '</a>
    <button class="burger" type="button" aria-expanded="false" aria-controls="menu"><i></i><span>Menu</span></button>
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
    foreach ($VILLES as $slug => $v) $links .= '<a href="/serrurier-' . $slug . '/">Serrurier ' . h($v['nom']) . '</a>';
    return '<footer class="footer">
  <div class="wrap footer__in">
    <div>
      <img src="/assets/img/logo-dtm-blanc.png" alt="DTMultiservices" width="140" height="67" loading="lazy">
      <p>Serrurier, vitrier et menuisier à Aubervilliers et en Île-de-France. Dépannage 24h/24, installation sur rendez-vous.</p>
      <p class="footer__contact"><a href="tel:' . TEL_I . '">' . TEL . '</a><br><a href="mailto:' . MAIL . '">' . MAIL . '</a><br>Aubervilliers (93300)</p>
    </div>
    <div class="footer__villes">
      <h4>Zones d\'intervention</h4>
      <p><a href="/">Serrurier Aubervilliers</a>' . $links . '</p>
    </div>
    <div>
      <h4>Infos</h4>
      <p><a href="/">Accueil</a><br><a href="/#vitrerie">Vitrerie</a><br><a href="/#menuiserie">Menuiserie</a><br><a href="/tarifs/">Tarifs</a><br><a href="/mentions-legales/">Mentions légales</a><br><a href="/confidentialite/">Confidentialité</a><br><a href="#" data-cookies>Gérer les cookies</a><br><a href="/admin/" rel="nofollow">Espace artisan</a></p>
    </div>
  </div>
  <p class="footer__legal wrap">© ' . date('Y') . ' DTMultiservices — Tous droits réservés.</p>
</footer>';
}

function devisForm(string $ville = ''): string {
    global $SERV_OPT;
    $opts = '';
    foreach ($SERV_OPT as $o) $opts .= '<option>' . h($o) . '</option>';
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
      <label class="check"><input type="checkbox" name="rgpd" value="1" required><span>J\'accepte que mes données soient utilisées uniquement pour traiter ma demande de devis (<a href="/confidentialite/">en savoir plus</a>).</span></label>
      <button class="btn btn--primary btn--lg btn--block" type="submit">Je souhaite un devis</button>
      <p class="form__ok" role="status" hidden>Merci ! Votre demande est bien reçue. Nous vous rappelons très vite.</p>
      <p class="form__ko" role="alert" hidden></p>
    </form>';
}

function devisSection(string $titre, string $ville = '', string $track = ''): string {
    $wa = 'https://wa.me/' . ltrim(TEL_I, '+') . '?text=' . rawurlencode('Bonjour, je souhaite un devis' . ($ville !== '' ? " à $ville" : '') . '. Voici mes photos ou vidéos :');
    return '<section class="section" id="devis">
  <div class="wrap devis">
    <div class="devis__intro">
      <p class="eyebrow eyebrow--dark">Devis</p>
      <h2>' . $titre . '</h2>
      <p>Décrivez votre besoin : nous vous rappelons avec un prix clair, sans engagement. Pour une urgence (porte claquée, effraction), appelez directement, c\'est le plus rapide.</p>
      <a class="call-card" href="tel:' . TEL_I . '" data-track="tel_devis' . $track . '"><span>Urgence</span><b>' . TEL . '</b><small>24h/24 · 7j/7</small></a>
      <a class="wa-card" href="' . h($wa) . '" target="_blank" rel="noopener" data-track="whatsapp_devis' . $track . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3z"/><path d="M8.8 8.2c.3-.4.9-.4 1.1 0l.7 1.5c.1.3 0 .6-.2.8l-.5.6c.6 1.300 1.600 2.200 2.900 2.800l.6-.6c.2-.2.5-.3.8-.2l1.500.7c.4.2.5.7.2 1.100-.5.8-1.400 1.200-2.300 1-2.900-.7-5-2.800-5.700-5.600-.2-.8.2-1.600.9-2.100z"/></svg><span><b>Envoyer photos ou vidéos</b><small>Sur WhatsApp : montrez-nous la serrure, la porte ou la vitre</small></span></a>
      <p class="devis__mail">Ou par e-mail : <a href="mailto:' . MAIL . '">' . MAIL . '</a></p>
    </div>
    ' . devisForm($ville) . '
  </div>
</section>';
}

function faqHtml(array $faq, string $titre, string $class = ''): string {
    $items = '';
    foreach ($faq as $i => $q) $items .= '<details' . ($i === 0 ? ' open' : '') . '><summary>' . h($q[0]) . '</summary><p>' . h($q[1]) . '</p></details>';
    return '<section class="section section--soft" id="faq">
  <div class="wrap faq ' . $class . '">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Questions fréquentes</p><h2>' . $titre . '</h2></header>
    <div class="faq__list">' . $items . '</div>
  </div>
</section>';
}
function faqLd(array $faq): array {
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) =>
        ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $faq)];
}

/** Déclare une photo modifiable depuis l'espace artisan (rubrique, titre, texte ; titre null = photo seule). */
function slot(string $photo, string $rubrique, ?string $titre = null, ?string $texte = null, string $nom = ''): void {
    global $SLOTS, $PHOTOS;
    $SLOTS[$photo] = ['rubrique' => $rubrique, 'nom' => $nom ?: ($titre ?? $PHOTOS[$photo]), 'alt' => $PHOTOS[$photo], 'titre' => $titre, 'texte' => $texte];
}
$SLOTS = [];

/** Carte prestation avec photo. $p = [photo, titre, texte, tag?] ; photo null = carte texte. */
function pcard(array $p): string {
    global $PHOTOS;
    [$photo, $titre, $texte] = $p;
    $tag = isset($p[3]) ? '<span class="tag">' . h($p[3]) . '</span>' : '';
    if ($photo === null) {
        return '<article class="pcard pcard--text"><div class="pcard__b">' . $tag . '<h3>' . h($titre) . '</h3><p>' . h($texte) . '</p>'
             . '<a class="pcard__link" href="#devis">Demander un devis →</a></div></article>';
    }
    return '<article class="pcard"><div class="pcard__img">' . img($photo, $PHOTOS[$photo]) . $tag . '</div>'
         . '<div class="pcard__b"><h3 data-t="' . $photo . '">' . h($titre) . '</h3><p data-x="' . $photo . '">' . h($texte) . '</p></div></article>';
}

$sitemap = [];

/* =====================================================================
   PAGE D'ACCUEIL
   ===================================================================== */
// RÈGLE : une photo n'apparaît qu'UNE fois sur l'accueil (le script s'arrête en cas de doublon).
$DEPANNAGE = [
    ['serrurier-ouvre-porte-claquee', 'Ouverture de porte claquée ou fermée', 'Clés oubliées à l\'intérieur, perdues ou volées : ouverture fine sans casse dans la grande majorité des cas, de jour comme de nuit.', 'Urgence 24h/24'],
    ['cle-coincee-dans-serrure', 'Clé cassée, serrure bloquée', 'Extraction du morceau de clé, déblocage de la serrure, remplacement du cylindre sur place s\'il est abîmé.'],
    ['changement-cylindre-en-main', 'Changement de cylindre', 'Après une perte de clés, un vol ou un emménagement : cylindre européen standard, haute sécurité ou certifié A2P.'],
    ['mise-en-securite-vitrines-panneaux-bois', 'Protection de vitrine avant une manifestation', 'Commerces, agences, banques : pose de panneaux de bois sur mesure devant vos vitrines, pour éviter la casse.', 'Manifestation'],
    ['porte-serrure-poignee', 'Serrure usée ou qui force', 'Clé qui tourne mal, gâche décalée, serrure en fin de vie : réglage ou remplacement pour refermer sans forcer.'],
    ['rideau-metallique-commerce-debloque', 'Rideau métallique ou volet bloqué', 'Commerce qui ne peut plus ouvrir, volet roulant coincé : déblocage, réparation et motorisation.'],
    ['ouverture-boite-aux-lettres-serrurier', 'Boîte aux lettres, cave et box', 'Ouverture et changement de serrure de boîte aux lettres, ouverture de cave, de box ou de local technique.'],
    [null, 'Mise en sécurité après effraction', 'Porte forcée ou vitrine brisée : nous fermons tout de suite avec des panneaux solides, puis nous réparons. Facture détaillée pour votre assurance.', 'Cambriolage'],
];
$VITRERIE = [
    ['vitrine-cassee-commerce-ile-de-france', 'Vitrines de commerce', 'Vitrine cassée ou étoilée : mise en sécurité immédiate, prise de mesures puis pose d\'un vitrage feuilleté.', 'Urgence 24h/24'],
    ['baie-vitree-fissuree', 'Vitre cassée ou fissurée', 'Fenêtre, porte-fenêtre ou carreau de porte : dépose du verre abîmé et pose d\'un vitrage neuf aux bonnes dimensions.'],
    ['baie-vitree-vitrage-neuf', 'Baies vitrées et double vitrage', 'Remplacement du vitrage seul quand le cadre est bon : simple, double ou feuilleté, pour retrouver confort et isolation.'],
    ['porte-vitree-vitrage-neuf', 'Portes vitrées', 'Changement du vitrage d\'une porte intérieure ou d\'une porte d\'immeuble, verre clair, dépoli ou feuilleté.'],
    ['cloison-vitree-verriere-bureau', 'Cloisons vitrées et verrières', 'Séparer un bureau ou une pièce sans perdre la lumière : montage de la structure et pose des vitrages.'],
    [null, 'Miroirs, verre sur mesure et films', 'Vitres et miroirs coupés à vos dimensions, films posés sur vos vitrages existants. Envoyez-nous les mesures ou une photo, nous vous répondons avec un prix.', 'Sur mesure'],
];
$MENUISERIE = [
    ['porte-appartement-neuve-posee', 'Portes d\'entrée et portes intérieures', 'Porte abîmée, trop faible ou forcée : dépose, pose de la nouvelle porte ou du bloc-porte complet, ajustement et serrure.'],
    ['porte-cave-bois-verrous', 'Portes de cave et de service', 'Porte en bois pleine, renforcée et ajustée aux vieux murs, avec verrous et poignée de tirage.'],
    ['changement-vitrage-fenetre-bois', 'Fenêtres', 'Pose de fenêtres bois, PVC ou alu, réparation et réglage des fenêtres qui ferment mal.'],
    [null, 'Réparation, réglage et rabotage', 'Chambranle arraché après effraction, gâche fendue, porte qui frotte ou force sur la serrure : nous remettons la porte et son cadre en état.', 'Réparation'],
];
$INSTALL = [
    ['serrure-3-points-en-applique', 'Serrure 3 points haute sécurité', 'Nous installons des serrures 3 points haute sécurité, à encastrer ou en applique. La porte se verrouille en haut, au milieu et en bas : elle résiste bien mieux à une effraction.'],
    ['pose-verrou-haute-securite', 'Verrou haute sécurité', 'Verrou en applique ou à cylindre, cornière anti-pince : une protection supplémentaire, sans changer la porte.'],
    ['cylindre-a2p-vachette-radial', 'Cylindre haute sécurité et A2P', 'Cylindres anti-crochetage et anti-casse, clés protégées par carte de propriété, plusieurs serrures sur la même clé.'],
    ['installation-ferme-porte-groom-neuf', 'Ferme-porte (groom)', 'Pour les halls d\'immeuble, commerces et bureaux : pose, remplacement et réglage pour une fermeture douce.'],
    ['ecran-visualisation-entree', 'Caméra, alarme, digicode', 'Voir qui est à la porte, filtrer les accès, être alerté : installation, réglage et programmation de vos appareils.'],
    [null, 'Syndics, bailleurs et commerces', 'Parties communes et locaux pro : serrures de hall, de local vélos ou poubelles, boîtes aux lettres, ferme-portes. Devis et facture au nom de la copropriété ou de la société.', 'Professionnels'],
];
// Avant / après : [photo avant, photo après, titre, texte]
$GALERIE = [
    ['vitrine-commerce-avant', 'vitrine-commerce-apres', 'Vitrine de librairie brisée', 'Mise en sécurité avec des panneaux sur mesure'],
    ['porte-cave-avant', 'porte-cave-apres', 'Porte de cave cassée', 'Porte neuve en bois fabriquée sur place, aux dimensions de la voûte'],
    ['verrou-porte-avant', 'verrou-porte-apres', 'Porte sans serrure', 'Pose d\'un verrou'],
    ['antivol-moto-avant', 'antivol-moto-apres', 'Antivol de moto bloqué', 'Découpe de l\'antivol et moto libérée'],
];
$VIDEOS = [
    ['ouverture-porte-claquee', 'Ouverture de porte claquée', 'Porte claquée, puis la même porte ouverte.'],
    ['remplacement-serrure-porte', 'Remplacement de serrure', 'Remplacement complet d\'une serrure de porte d\'appartement.'],
    ['protection-vitrine-panneaux', 'Protection de vitrines', 'Pose de panneaux de bois pour protéger les vitrines d\'un commerce.'],
    ['pose-ecran-visualisation', 'Judas numérique', 'Pose et essai d\'un judas numérique à l\'entrée d\'un logement.'],
    ['cle-coincee-serrure', 'Clé coincée dans la serrure', 'Clé coincée dans la serrure d\'une porte : déblocage sur place.'],
    ['remplacement-vitrage-baie-vitree', 'Remplacement de vitrage', 'Remplacement du vitrage fissuré d\'une baie vitrée.'],
    ['ouverture-boite-aux-lettres', 'Boîte aux lettres', 'Ouverture d\'une boîte aux lettres et changement de sa serrure.'],
    ['ouverture-cave-cylindre', 'Ouverture de cave', 'Ouverture d\'une porte de cave et extraction du cylindre bloqué.'],
];
$FAQ_HOME = [
    ["Combien de temps pour qu'un serrurier arrive à Montreuil ?", "Depuis Aubervilliers, comptez en général 30 à 45 minutes pour Montreuil, selon l'heure et la circulation. Le délai exact vous est donné au téléphone avant le départ. À Aubervilliers, où nous sommes basés, nous sommes souvent sur place en 5 à 10 minutes."],
    ["Vous venez seulement pour me faire un devis, dois-je payer ?", "Non, rassurez-vous : le déplacement, le diagnostic et l'établissement du devis vous sont offerts."],
    ["Combien coûte une ouverture de porte ?", "Cela dépend de la porte (claquée ou fermée à clé, blindée ou non) et de l'heure. À partir de 69 € pour une porte claquée et 99 € pour une serrure standard. Des frais de déplacement peuvent vous être facturés. Le prix vous est annoncé au téléphone avant que nous partions. Tous nos prix sont sur la page Tarifs."],
    ["Pouvez-vous ouvrir une porte claquée sans l'abîmer ?", "Oui, dans la grande majorité des cas. Une porte simplement claquée, non fermée à clé, s'ouvre sans casse avec des outils d'ouverture fine."],
    ["Ma clé est cassée dans la serrure, que faire ?", "Ne forcez pas avec une autre clé. Nous extrayons le morceau de clé ; si le cylindre est abîmé, nous le remplaçons sur place."],
    ["Que faire après un cambriolage ou une tentative d'effraction ?", "Portez plainte, puis appelez-nous : nous mettons votre porte ou votre vitrine en sécurité tout de suite, puis nous remplaçons la serrure, le cylindre ou le vitrage. Vous recevez une facture détaillée pour votre assurance."],
    ["Faut-il changer toute la serrure ou seulement le cylindre ?", "Après une perte de clés ou un emménagement, changer le cylindre suffit le plus souvent. Si la serrure est forcée, usée ou très ancienne, mieux vaut la remplacer entièrement."],
    ["Qu'est-ce qu'un cylindre ou une serrure A2P ?", "A2P est une certification qui garantit la résistance à l'effraction, avec une, deux ou trois étoiles selon le niveau. Certaines assurances l'exigent : nous vous conseillons le niveau adapté à votre porte."],
    ["Intervenez-vous la nuit, le week-end et les jours fériés ?", "Oui, 24h/24 et 7j/7. Le tarif de nuit ou de jour férié vous est annoncé avant le déplacement."],
    ["Faites-vous aussi de la menuiserie ?", "Oui : remplacement de portes d'entrée et intérieures, bloc-portes, réparation de chambranle après effraction, fenêtres en bois et vitrages, réglage des portes qui frottent."],
    ["Peut-on vous appeler sans urgence, pour une installation ?", "Bien sûr. Serrure 3 points, verrou, cylindre haute sécurité, ferme-porte ou porte : nous venons à la date qui vous convient, après un devis offert."],
    ["Remplacez-vous les vitrines de commerce ?", "Oui. Nous sécurisons d'abord la vitrine cassée pour que vous puissiez fermer le soir, puis nous posons un vitrage feuilleté aux bonnes dimensions."],
    ["Travaillez-vous pour les syndics, bailleurs et entreprises ?", "Oui : portes de hall, ferme-portes, boîtes aux lettres, caves et locaux techniques, avec devis et facture au nom de la copropriété ou de la société."],
    ["Quelles marques de serrures utilisez-vous ?", "Nous posons et dépannons Fichet, Picard, Héraclès, Mottura, JPM, Bricard, Dierre, Vachette, Keso, Kaba, Muel et VAK. Nous vous conseillons le modèle adapté à votre porte et à votre budget."],
    ["Quels moyens de paiement acceptez-vous ?", "Carte bancaire, espèces et virement. Une facture détaillée vous est remise après chaque intervention."],
];

slot('ouverture-porte-fermee-cle-apres', 'Haut de page', null, null, 'Grande photo d\'accueil : APRÈS');
slot('ouverture-porte-fermee-cle-avant', 'Haut de page', null, null, 'Petite photo d\'accueil : AVANT');
foreach (['Dépannage' => $DEPANNAGE, 'Vitrerie' => $VITRERIE, 'Menuiserie' => $MENUISERIE, 'Installation' => $INSTALL] as $rub => $cartes)
    foreach ($cartes as $c) if ($c[0] !== null) slot($c[0], $rub, $c[1], $c[2]);

$zones = '<li class="is-home"><a href="/">Aubervilliers <small>93300 · notre base</small></a></li>';
foreach ($VILLES as $slug => $v) $zones .= '<li><a href="/serrurier-' . $slug . '/">' . h($v['nom']) . ' <small>' . h($v['cp']) . '</small></a></li>';

$galerie = '';
foreach ($GALERIE as [$av, $ap, $titre, $texte]) {
    $galerie .= '<figure class="ba"><div class="ba__in"><div>' . img($av, $PHOTOS[$av]) . '<span class="ba__t">Avant</span></div><div>' . img($ap, $PHOTOS[$ap]) . '<span class="ba__t ba__t--on">Après</span></div></div>'
        . '<figcaption><b data-t="' . $ap . '">' . h($titre) . '</b><span data-x="' . $ap . '">' . h($texte) . '</span></figcaption></figure>';
    slot($av, 'Réalisations (avant / après)', null, null, $titre . ' : AVANT');
    slot($ap, 'Réalisations (avant / après)', $titre, $texte, $titre . ' : APRÈS');
}
$marques = implode('', array_map(function ($m, $f) use ($OUT) {
    if (!is_file("$OUT/assets/img/marques/$f")) throw new RuntimeException("Logo introuvable : $f");
    return '<li><img src="/assets/img/marques/' . $f . '" alt="' . h($m) . '" width="150" height="50" loading="lazy"></li>';
}, array_keys($MARQUES), $MARQUES));
$videos = '';
foreach ($VIDEOS as [$v, $titre, $desc]) {
    $videos .= '<figure class="vid"><video controls muted playsinline preload="none" poster="/assets/video/' . $v . '.webp" width="540" height="960" aria-label="' . h($desc) . '"><source src="/assets/video/' . $v . '.mp4" type="video/mp4"></video><figcaption>' . h($titre) . '</figcaption></figure>';
}

$homeBody = '
<section class="hero">
  <div class="hero__grid wrap">
    <div class="hero__text">
      <p class="eyebrow">Serrurier · Vitrier · Menuisier</p>
      <h1>Serrurier à <span>Aubervilliers</span> et en <em class="nw">Île-de-France</em>, 24h/24</h1>
      <p class="hero__lead">Porte claquée, serrure bloquée, vitrine cassée&nbsp;? Basés à Aubervilliers, nous sommes chez vous en quelques minutes, et rapidement partout en Île-de-France. Le prix vous est annoncé avant le déplacement.</p>
      <div class="hero__ctas">
        <a class="btn btn--primary btn--lg" href="tel:' . TEL_I . '" data-track="tel_hero">' . PHONE_SVG . 'Appeler maintenant</a>
        <a class="btn btn--ghost btn--lg" href="#devis">Demander mon devis</a>
      </div>
      <ul class="hero__proof">
        <li><b>5 min</b><span>à Aubervilliers, notre base</span></li>
        <li><b>24h/24</b><span>nuits, week-ends, fériés</span></li>
        <li><b>Devis</b><span>prix annoncé avant, déplacement offert pour diagnostic</span></li>
      </ul>
    </div>
    <div class="hero__visual" aria-hidden="true">
      <figure class="ph ph--a">' . img('ouverture-porte-fermee-cle-apres', '', 'fetchpriority="high"') . '<span class="ba__t ba__t--on">Après</span></figure>
      <figure class="ph ph--b">' . img('ouverture-porte-fermee-cle-avant', '') . '<span class="ba__t">Avant</span></figure>
      <div class="badge-float">
        <span class="badge-float__k">Intervention</span>
        <span class="badge-float__v">Ouverture de porte</span>
        <span class="badge-float__s">Fermée à clé</span>
      </div>
    </div>
  </div>
</section>

<section class="strip" aria-label="Nos engagements">
  <div class="wrap strip__in">
    <div><svg viewBox="0 0 24 24"><path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3z"/></svg>Artisan local, assuré</div>
    <div><svg viewBox="0 0 24 24"><path d="M12 1a11 11 0 1 0 0 22 11 11 0 0 0 0-22zm1 11.4 3.5 2.1-.8 1.3L11 13V6h2v6.4z"/></svg>Prix annoncé avant de venir</div>
    <div><svg viewBox="0 0 24 24"><path d="M3 5h18v14H3zM3 9h18"/></svg>CB, espèces, virement</div>
    <div><svg viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>Facture détaillée</div>
  </div>
</section>

<section class="section" id="depannage">
  <div class="wrap">
    <header class="section__head section__head--split">
      <div><p class="eyebrow eyebrow--dark">Dépannage 24h/24</p><h2>Dépannage serrurerie à Aubervilliers, jour et nuit</h2></div>
      <p>Une urgence&nbsp;? Nous intervenons jour et nuit pour les particuliers, les commerces, les syndics et les bailleurs, à Aubervilliers et dans toute l\'Île-de-France.</p>
    </header>
    <div class="pcards">' . implode('', array_map('pcard', $DEPANNAGE)) . '</div>
    <div class="urgence">
      <div><b>Porte claquée, clé perdue, effraction&nbsp;?</b><span>Ne forcez pas la serrure : appelez, on vous dit tout de suite quand on arrive et combien ça coûte.</span></div>
      <a class="btn btn--primary btn--lg" href="tel:' . TEL_I . '" data-track="tel_urgence">' . PHONE_SVG . TEL . '</a>
    </div>
  </div>
</section>

<section class="section section--dark" id="methode">
  <div class="wrap">
    <header class="section__head section__head--light">
      <p class="eyebrow">Comment ça se passe</p>
      <h2>Un dépannage clair, sans mauvaise surprise</h2>
    </header>
    <ol class="steps">
      <li><span>01</span><h3>Vous appelez</h3><p>On vous pose quelques questions et on vous annonce un prix avant de partir.</p></li>
      <li><span>02</span><h3>On arrive vite</h3><p>Quelques minutes à Aubervilliers, et le délai annoncé au téléphone pour le reste de l\'Île-de-France.</p></li>
      <li><span>03</span><h3>Devis validé</h3><p>Le devis écrit est validé avec vous sur place, avant tout travail.</p></li>
      <li><span>04</span><h3>Travail garanti</h3><p>Intervention propre, facture détaillée et pièces garanties.</p></li>
    </ol>
    <a class="btn btn--ghost steps__cta" href="/tarifs/">Voir la grille tarifaire</a>
  </div>
</section>

<section class="section section--soft" id="vitrerie">
  <div class="wrap">
    <header class="section__head section__head--split">
      <div><p class="eyebrow eyebrow--dark">Vitrerie</p><h2>Vitrier à Aubervilliers&nbsp;: vitres, vitrines et baies vitrées</h2></div>
      <p>Vitre cassée chez vous ou vitrine brisée dans votre commerce&nbsp;? Nous mettons en sécurité tout de suite, puis nous remplaçons le vitrage sur mesure.</p>
    </header>
    <div class="pcards pcards--3">' . implode('', array_map('pcard', $VITRERIE)) . '</div>
  </div>
</section>

<section class="section" id="menuiserie">
  <div class="wrap">
    <header class="section__head section__head--split">
      <div><p class="eyebrow eyebrow--dark">Menuiserie</p><h2>Menuisier à Aubervilliers&nbsp;: portes et fenêtres</h2></div>
      <p>Une serrure ne protège que si la porte tient. Nous remplaçons et réparons portes, cadres et fenêtres, pour un travail complet, de la menuiserie à la serrure.</p>
    </header>
    <div class="pcards">' . implode('', array_map('pcard', $MENUISERIE)) . '</div>
  </div>
</section>

<section class="section section--soft" id="installation">
  <div class="wrap">
    <header class="section__head section__head--split">
      <div><p class="eyebrow eyebrow--dark">Installation sur rendez-vous</p><h2>Installation et sécurisation, sans urgence</h2></div>
      <p>Vous voulez mieux protéger votre logement, votre commerce ou votre immeuble&nbsp;? Nous venons à la date qui vous arrange, après un devis offert.</p>
    </header>
    <div class="pcards pcards--3">' . implode('', array_map('pcard', $INSTALL)) . '</div>
    <div class="marques" id="marques">
      <div><h3>Les marques que nous utilisons</h3><p>Serrures, cylindres et verrous de grandes marques, posés ou dépannés.</p><img class="a2p" src="/assets/img/marques/a2p.webp" alt="Logo A2P : j\'installe des produits certifiés" width="497" height="313" loading="lazy"></div>
      <ul>' . $marques . '</ul>
    </div>
  </div>
</section>

<section class="section section--dark" id="realisations">
  <div class="wrap">
    <header class="section__head section__head--light">
      <p class="eyebrow">Réalisations</p>
      <h2>Nos derniers chantiers en Île-de-France</h2>
      <p>Photos et vidéos prises sur nos interventions réelles.</p>
    </header>
    <div class="bas">' . $galerie . '</div>
    <h3 class="videos__title">En vidéo</h3>
    <div class="videos" style="grid-template-columns:repeat(auto-fill,minmax(max(130px,22%),1fr))">' . $videos . '</div>
  </div>
</section>

<section class="section section--soft" id="zones">
  <div class="wrap zones">
    <div>
      <p class="eyebrow eyebrow--dark">Zones d\'intervention</p>
      <h2>Serrurier dans le 93, à Paris et dans toute l\'Île-de-France</h2>
      <p>Basés à <strong>Aubervilliers (93300)</strong>, nous intervenons très rapidement dans les villes voisines de Seine-Saint-Denis et dans le nord de Paris, et nous nous déplaçons dans toute l\'Île-de-France. Choisissez votre ville&nbsp;:</p>
      <a class="btn btn--navy" href="tel:' . TEL_I . '" data-track="tel_zones">Votre ville n\'est pas listée&nbsp;? Appelez</a>
    </div>
    <ul class="cities cities--links">' . $zones . '</ul>
  </div>
</section>

' . devisSection('Décrivez votre besoin, on vous rappelle vite') . '

' . faqHtml($FAQ_HOME, 'Vos questions sur le dépannage, la serrurerie et la menuiserie', 'faq--cols');

$areas = [['@type' => 'City', 'name' => 'Aubervilliers']];
foreach ($VILLES as $v) $areas[] = ['@type' => ($v['type'] ?? (str_starts_with($v['nom'], 'Paris') ? 'AdministrativeArea' : 'City')), 'name' => villeNom($v)];
$areas[] = ['@type' => 'AdministrativeArea', 'name' => 'Île-de-France'];
$offers = [];
foreach (array_merge($DEPANNAGE, $VITRERIE, $MENUISERIE, $INSTALL) as $s) $offers[] = ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $s[1]]];

// Garde-fou : aucune photo en double sur l'accueil
preg_match_all('~<img src="/assets/img/([^"]+)\.webp"~', $homeBody, $m);
$dbl = array_keys(array_filter(array_count_values($m[1]), fn($n) => $n > 1));
if ($dbl) throw new RuntimeException('Photo en double sur l\'accueil : ' . implode(', ', $dbl));

$homeLd = [
    ['@context' => 'https://schema.org', '@type' => 'Locksmith', '@id' => SITE . '/#entreprise',
     'name' => 'DTMultiservices', 'alternateName' => ['DTM', 'Dépanne Tout Multiservices'], 'slogan' => 'Vos experts multiservices',
     'description' => 'Serrurier, vitrier et menuisier à Aubervilliers : dépannage 24h/24 et installation en Île-de-France.',
     'url' => SITE . '/', 'logo' => SITE . '/assets/img/logo-dtm.png', 'image' => SITE . '/assets/img/cylindre-neuf-cles-porte-bois.webp',
     'telephone' => TEL_I, 'email' => MAIL, 'priceRange' => '€€',
     'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Aubervilliers', 'postalCode' => '93300', 'addressRegion' => 'Île-de-France', 'addressCountry' => 'FR'],
     'geo' => ['@type' => 'GeoCoordinates', 'latitude' => 48.9146, 'longitude' => 2.3821],
     'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'], 'opens' => '00:00', 'closes' => '23:59']],
     'areaServed' => $areas,
     'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => 'Serrurerie, vitrerie et menuiserie', 'itemListElement' => $offers]],
    faqLd($FAQ_HOME),
];
foreach ($VIDEOS as [$v, $titre, $desc]) {
    $homeLd[] = ['@context' => 'https://schema.org', '@type' => 'VideoObject', 'name' => $titre . ' – DTMultiservices', 'description' => $desc,
        'thumbnailUrl' => SITE . '/assets/video/' . $v . '.webp', 'contentUrl' => SITE . '/assets/video/' . $v . '.mp4', 'uploadDate' => $TODAY];
}

file_put_contents($OUT . '/index.html', page([
    'title' => 'Serrurier Aubervilliers 24h/24 – Vitrier, Menuisier | DTM',
    'desc'  => 'Serrurier, vitrier et menuisier à Aubervilliers (93300), 24h/24 : ouverture de porte, serrure, vitrine, pose de portes. Devis offert, prix annoncé avant.',
    'path'  => '/', 'form' => true, 'ld' => $homeLd, 'body' => $homeBody,
    'head'  => '<meta name="geo.region" content="FR-93">
<meta name="geo.placename" content="Aubervilliers">
<meta name="geo.position" content="48.9146;2.3821">
<meta name="ICBM" content="48.9146, 2.3821">
',
]));
$sitemap[] = ['/', '1.0', 'weekly'];
echo "✔ /\n";

/* =====================================================================
   PAGES VILLE / DÉPARTEMENT
   ===================================================================== */
$SERVICES = [
    ['Ouverture de porte', 'Porte claquée ou fermée à clé, clés perdues ou cassées : ouverture fine sans casse dès que possible.'],
    ['Clé cassée, serrure bloquée', 'Extraction de la clé, déblocage et remplacement du cylindre sur place si besoin.'],
    ['Mise en sécurité après effraction', 'Porte forcée ou vitrine brisée : on sécurise tout de suite, puis on répare. Facture pour l\'assurance.'],
    ['Changement de serrure & cylindre', 'Après une effraction, une perte de clés ou un emménagement. Cylindres européens, modèles A2P.'],
    ['Vitrerie & vitrine', 'Vitrine cassée, double vitrage, carreau de porte : mise en sécurité puis remplacement.'],
    ['Menuiserie : portes & fenêtres', 'Remplacement de porte d\'entrée ou intérieure, réparation de chambranle, fenêtres en bois.'],
    ['Installation sur rendez-vous', 'Serrure 3 points, verrou haute sécurité, cylindre A2P, posés à la date qui vous convient.'],
    ['Ferme-porte (groom)', 'Remplacement et réglage pour halls d\'immeuble, commerces et locaux.'],
    ['Boîte aux lettres & cave', 'Ouverture et changement de serrure de boîte aux lettres, de cave ou de box.'],
];

foreach ($VILLES as $slug => $v) {
    $path = '/serrurier-' . $slug . '/';
    $nom = $v['nom']; $long = villeNom($v); $a = prep($v);
    $cp = $v['cp'];

    $secteurs = implode('', array_map(fn($s) => '<li>' . h($s) . '</li>', $v['secteurs']));
    $services = implode('', array_map(fn($s) => '<article class="svc"><h3>' . h($s[0]) . '</h3><p>' . h($s[1]) . '</p></article>', $SERVICES));
    $photos = '';
    foreach ($v['photos'] as $ph) $photos .= '<figure class="g">' . img($ph, $PHOTOS[$ph]) . '<figcaption data-c="' . $ph . '">' . h($PHOTOS[$ph]) . '</figcaption></figure>';
    $voisines = implode('', array_map(fn($s) => '<li><a href="/serrurier-' . $s . '/">Serrurier ' . h($VILLES[$s]['nom']) . ' <small>' . $VILLES[$s]['cp'] . '</small></a></li>', $v['voisines']));
    $texte = implode('', array_map(fn($t) => '<p>' . h($t) . '</p>', $v['texte']));
    $estDep = ($v['type'] ?? '') === 'AdministrativeArea';
    $base = 'nous nous déplaçons ' . h($a);

    $body = '
<nav class="crumbs wrap" aria-label="Fil d\'Ariane"><a href="/">Accueil</a> <span>›</span> <span aria-current="page">Serrurier ' . h($nom) . '</span></nav>
<section class="hero hero--city">
  <div class="wrap hero__city">
    <p class="eyebrow">Serrurier ' . h($nom) . ' · ' . h($cp) . '</p>
    <h1>Serrurier ' . nw($a) . ' <span>dépannage 24h/24</span></h1>
    <p class="hero__lead">' . h($v['accroche']) . ' Prix annoncé avant le déplacement, devis offert.</p>
    <div class="hero__ctas">
      <a class="btn btn--primary btn--lg" href="tel:' . TEL_I . '" data-track="tel_hero_' . $slug . '">' . PHONE_SVG . 'Appeler le ' . TEL . '</a>
      <a class="btn btn--ghost btn--lg" href="#devis">Demander mon devis</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap city">
    <div class="city__text">
      <p class="eyebrow eyebrow--dark">Votre serrurier ' . h($a) . '</p>
      <h2>Un artisan local pour ' . nw($estDep ? $a : $long) . '</h2>
      ' . $texte . '
      <p>Basés à Aubervilliers, ' . $base . ' 24h/24 et 7j/7, y compris les week-ends et jours fériés. Le prix vous est annoncé au téléphone, puis confirmé par un devis écrit avant toute intervention.</p>
    </div>
    <aside class="city__card">
      <h3>' . ($estDep ? 'Villes desservies' : 'Secteurs desservis') . ' ' . nw($a) . '</h3>
      <ul class="city__list">' . $secteurs . '</ul>
      <a class="btn btn--primary btn--block" href="tel:' . TEL_I . '" data-track="tel_card_' . $slug . '">' . PHONE_SVG . TEL . '</a>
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

' . devisSection('Demande de devis ' . nw($a), $estDep ? '' : $nom, '_' . $slug) . '

' . faqHtml($v['faq'], 'Serrurier ' . nw($a) . '&nbsp;: vos questions') . '

<section class="section">
  <div class="wrap">
    <header class="section__head"><p class="eyebrow eyebrow--dark">Autour ' . h(autour($v)) . '</p><h2>Nous intervenons aussi à</h2></header>
    <ul class="cities cities--links cities--5"><li class="is-home"><a href="/">Aubervilliers <small>93300</small></a></li>' . $voisines . '</ul>
  </div>
</section>';

    // Titre ≤ 60 caractères et description ≤ 155, avec repli automatique si le nom est long
    $title = 'Serrurier ' . $nom . ' (' . $cp . ') – Dépannage 24h/24 | DTM';
    if (mb_strlen($title) > 60) $title = 'Serrurier ' . $nom . ' (' . $cp . ') – Dépannage 24h/24';
    if (mb_strlen($title) > 60) $title = 'Serrurier ' . $nom . ' (' . $cp . ') 24h/24';
    $desc = 'Serrurier ' . $a . ' 24h/24 : ouverture de porte, serrure, cylindre, vitrerie et menuiserie. Devis offert, prix annoncé avant de venir.';
    if (mb_strlen($desc) > 155) $desc = 'Serrurier ' . $a . ' 24h/24 : ouverture de porte, serrure, vitrerie, menuiserie. Devis offert, prix annoncé avant.';

    $ld = [
        ['@context' => 'https://schema.org', '@type' => 'Service',
         'name' => 'Serrurier ' . $long, 'serviceType' => 'Serrurerie, vitrerie et menuiserie',
         'provider' => ['@id' => SITE . '/#entreprise', '@type' => 'Locksmith', 'name' => 'DTMultiservices', 'telephone' => TEL_I, 'url' => SITE . '/'],
         'areaServed' => ['@type' => $v['type'] ?? (str_starts_with($slug, 'paris') ? 'AdministrativeArea' : 'City'), 'name' => $long] + ($estDep ? [] : ['postalCode' => $v['cp']]),
         'url' => SITE . $path],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => SITE . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Serrurier ' . $nom, 'item' => SITE . $path]]],
        faqLd($v['faq']),
    ];

    @mkdir($OUT . $path, 0755, true);
    file_put_contents($OUT . $path . 'index.html', page(['title' => $title, 'desc' => $desc, 'path' => $path, 'form' => true, 'ld' => $ld, 'body' => $body, 'og' => $v['photos'][0]]));
    $sitemap[] = [$path, '0.8', 'monthly'];
    echo "✔ $path\n";
}

/* =====================================================================
   TARIFS (contenu : dev/tarifs.php)
   ===================================================================== */
$grille = '';
foreach ($TARIFS['groupes'] as $g) {
    $cols = '';
    foreach ($g['rubriques'] as $nom => $lignes) {
        $rows = '';
        foreach ($lignes as $l => $prix) $rows .= '<tr><th scope="row">' . h($l) . '</th><td>' . number_format($prix, 0, ',', ' ') . '&nbsp;€</td></tr>';
        $cols .= '<table class="tarif"><caption>' . h($nom) . '</caption><tbody>' . $rows . '</tbody></table>';
    }
    $grille .= '<div class="tarifs__g"><h2>' . h($g['titre']) . '</h2><p>' . h($g['note']) . '</p><div class="tarifs__cols">' . $cols . '</div></div>';
}
$path = '/tarifs/';
$body = '
<nav class="crumbs wrap" aria-label="Fil d\'Ariane"><a href="/">Accueil</a> <span>›</span> <span aria-current="page">Tarifs</span></nav>
<section class="hero hero--city">
  <div class="wrap hero__city">
    <p class="eyebrow">Grille tarifaire</p>
    <h1>Nos tarifs <span>serrurerie, vitrerie, menuiserie</span></h1>
    <p class="hero__lead">Tous les tarifs sont «&nbsp;à partir de&nbsp;» et à confirmer sur devis. Le devis est offert.</p>
    <ul class="hero__proof"><li><b>' . $TARIFS['deplacement'] . '&nbsp;€</b><span>frais de déplacement</span></li><li><b>' . $TARIFS['horaire'] . '&nbsp;€</b><span>main d\'œuvre, tarif horaire</span></li><li><b>Offert</b><span>le devis</span></li></ul>
  </div>
</section>
<section class="section"><div class="wrap">' . $grille . '</div></section>
' . devisSection('Un prix précis pour votre porte', '', '_tarifs');
@mkdir($OUT . $path, 0755, true);
file_put_contents($OUT . $path . 'index.html', page([
    'title' => 'Tarifs serrurier Aubervilliers et Île-de-France | DTM',
    'desc'  => 'Tarifs de serrurerie, vitrerie et menuiserie : porte claquée dès 69 €, clé cassée dès 49 €, cylindre dès 50 €. Prix à confirmer par un devis offert.',
    'path'  => $path, 'form' => true, 'body' => $body,
    'ld'    => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => SITE . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tarifs', 'item' => SITE . $path]]]],
]));
$sitemap[] = [$path, '0.7', 'monthly'];
echo "✔ $path\n";

/* =====================================================================
   PAGES LÉGALES
   ===================================================================== */
// Médiateur : ajouter le CM2C (49 rue de Ponthieu, 75008 Paris, www.cm2c.net) dès que le client confirme son adhésion.

$legal = [
'/mentions-legales/' => ['Mentions légales', 'Mentions légales du site DTMultiservices, serrurier, vitrier et menuisier à Aubervilliers (93300) : éditeur, hébergeur, assurance.', '
<h2>Éditeur du site</h2>
<p>Dénomination sociale : <strong>DTMultiservices</strong><br>
Enseigne : DTM<br>
Forme juridique : société par actions simplifiée unipersonnelle (SASU)<br>
Capital social : 1 000 €<br>
SIRET : 107 672 198 00010<br>
Immatriculation : 107 672 198 RCS Bobigny<br>
Siège social : 13 allée Marcel Nouvian, 93300 Aubervilliers<br>
Téléphone : <a href="tel:' . TEL_I . '">' . TEL . '</a><br>
E-mail : <a href="mailto:' . MAIL . '">' . MAIL . '</a><br>
Directeur de la publication : le président de DTMultiservices</p>

<h2>Hébergement</h2>
<p>Hébergeur : Hostinger International Limited<br>
Adresse : 61 Lordou Vironos Street, 6023 Larnaca, Chypre<br>
Téléphone : <a href="tel:+37064503378">+370 645 03378</a><br>
Site : <a href="https://www.hostinger.com/fr" rel="noopener nofollow" target="_blank">www.hostinger.com</a></p>

<h2>Assurance professionnelle</h2>
<p>Assureur : ERGO France – ERGO Versicherung AG, succursale France<br>
Adresse : 12 bis rue de la Victoire, 75009 Paris<br>
Numéro de contrat : SV75018041T44212<br>
Garanties : responsabilité civile générale et responsabilité civile décennale<br>
Activité déclarée au contrat : serrurerie-métallerie</p>

<h2>Médiation de la consommation</h2>
<p>Pour toute réclamation, le client peut écrire à DTMultiservices par e-mail à <a href="mailto:' . MAIL . '">' . MAIL . '</a> ou par courrier au 13 allée Marcel Nouvian, 93300 Aubervilliers.</p>
<p>Si le litige persiste après cette réclamation écrite, le consommateur a le droit de recourir gratuitement à un médiateur de la consommation (articles L.612-1 et suivants du Code de la consommation).</p>

<h2>Propriété intellectuelle</h2>
<p>Les textes, photographies, vidéos et logos publiés sur ce site sont la propriété de DTMultiservices ou de leurs titulaires respectifs. Sous réserve des exceptions prévues par la loi, leur reproduction nécessite l\'autorisation du titulaire des droits.</p>

<h2>Données personnelles et cookies</h2>
<p>Voir notre <a href="/confidentialite/">politique de confidentialité</a>. Vous pouvez changer vos préférences à tout moment : <a href="#" data-cookies>gérer les cookies</a>.</p>'],

'/confidentialite/' => ['Politique de confidentialité', 'Comment DTMultiservices utilise et protège vos données personnelles (demandes de devis) et les cookies de mesure d\'audience du site.', '
<h2>Qui est responsable de vos données ?</h2>
<p>DTMultiservices, 13 allée Marcel Nouvian, 93300 Aubervilliers — <a href="mailto:' . MAIL . '">' . MAIL . '</a>.</p>

<h2>Quelles données et pourquoi ?</h2>
<p>Quand vous demandez un devis, nous recevons : votre nom, votre téléphone, votre e-mail (facultatif), votre ville, le type d\'intervention et votre message. Ces données servent <strong>uniquement</strong> à vous recontacter et à établir votre devis. Elles ne sont jamais vendues ni utilisées pour de la publicité.</p>
<p>Si vous préférez nous écrire sur WhatsApp, vos messages, photos et vidéos passent par ce service, selon ses propres règles de confidentialité.</p>
<p>Base légale : les mesures précontractuelles prises à votre demande (article 6.1.b du RGPD).</p>

<h2>Combien de temps ?</h2>
<p>Les demandes de devis sont conservées <strong>3 ans</strong> après notre dernier échange, puis supprimées. Les factures sont conservées 10 ans, comme l\'exige la loi.</p>

<h2>Qui y a accès ?</h2>
<p>Seulement DTMultiservices et notre hébergeur, Hostinger, qui stocke le site et les demandes en France ou dans l\'Union européenne.</p>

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
    file_put_contents($OUT . $path . 'index.html', page(['title' => $titre . ' | DTMultiservices', 'desc' => $desc, 'path' => $path, 'body' => $body]));
    $sitemap[] = [$path, '0.2', 'yearly'];
    echo "✔ $path\n";
}

/* ---------- Photos modifiables depuis l'espace artisan (site/app/photos.php) ---------- */
foreach ($PHOTOS as $n => $c) if (!isset($SLOTS[$n]) && is_file("$OUT/assets/img/$n.webp")) slot($n, 'Pages ville');
file_put_contents($OUT . '/app/photos.php', "<?php\n// Généré par dev/build-pages.php : photos que l'artisan peut remplacer. Ne pas modifier à la main.\nreturn " . var_export($SLOTS, true) . ";\n");
echo '✔ app/photos.php (' . count($SLOTS) . " photos modifiables)\n";

/* ---------- Sitemap ---------- */
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($sitemap as [$p, $prio, $freq]) {
    $xml .= "  <url>\n    <loc>" . SITE . $p . "</loc>\n    <lastmod>$TODAY</lastmod>\n    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
}
file_put_contents($OUT . '/sitemap.xml', $xml . "</urlset>\n");
echo "✔ /sitemap.xml (" . count($sitemap) . " pages)\n";

if ($WARN) { echo "\n⚠ Référencement :\n  - " . implode("\n  - ", $WARN) . "\n"; }
else echo "✔ Titres ≤ 60 caractères et descriptions entre 110 et 155 sur toutes les pages\n";
