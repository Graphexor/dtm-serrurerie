<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_login_page();
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
$csrf = csrf_token();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Espace artisan – DTM Multiservices</title>
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= h($csrf) ?>">
<link rel="icon" type="image/png" href="../assets/img/logo-dtm.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=8">
</head>
<body>

<div class="app" id="app">
  <aside class="side">
    <img class="side__logo" src="../assets/img/logo-dtm-blanc.png" alt="DTM" width="120" height="57">
    <nav>
      <button class="side__link is-active" data-view="overview">
        <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 3v6h8V3z"/></svg>Vue d'ensemble
      </button>
      <button class="side__link" data-view="devis">
        <svg viewBox="0 0 24 24"><path d="M4 4h16v16H4zM4 9h16M9 13h6M9 16h4"/></svg>Devis <span class="pill" id="badge-new" data-n="0"></span>
      </button>
      <button class="side__link" data-view="photos">
        <svg viewBox="0 0 24 24"><path d="M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 5"/><circle cx="16" cy="9" r="1.5"/></svg>Photos du site
      </button>
      <?php if (is_super_admin()): ?>
      <!--super-->
      <button class="side__link" data-view="admins">
        <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6"/></svg>Administrateurs
      </button>
      <button class="side__link" data-view="google">
        <svg viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>Google et API
      </button>
      <a class="side__link" href="https://analytics.google.com/" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>Google Analytics ↗
      </a>
      <a class="side__link" href="https://search.google.com/search-console" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Search Console ↗
      </a>
      <!--/super-->
      <?php endif; ?>
      <a class="side__link" href="../" target="_blank">
        <svg viewBox="0 0 24 24"><path d="M3 12 12 3l9 9M5 10v10h14V10"/></svg>Voir le site ↗
      </a>
    </nav>
    <div class="side__foot">
      <span class="avatar"><?= h(strtoupper(substr(current_admin(), 0, 2))) ?></span>
      <div><b title="<?= h(current_admin()) ?>"><?= h(current_admin()) ?></b><small><?= is_super_admin() ? 'Super-administrateur' : 'Administrateur' ?></small>
        <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="side__logout" type="submit">Se déconnecter</button></form>
      </div>
    </div>
  </aside>

  <main class="main">
    <!-- VUE D'ENSEMBLE -->
    <section class="view" id="view-overview">
      <header class="top">
        <div>
          <h1>Bonjour 👋</h1>
          <p class="muted">Voici l'activité de votre site sur les <b id="range-label">30 derniers jours</b>.</p>
        </div>
        <div class="range" role="group" aria-label="Période">
          <button data-range="7">7 j</button>
          <button data-range="30" class="is-on">30 j</button>
          <button data-range="90">90 j</button>
        </div>
      </header>

      <div class="demo-note" id="demo-note" hidden>
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
        <span id="demo-text"><b>Données de démonstration</b> pour les visites et les appels : Google Analytics n'est pas encore relié. Le nombre de devis, lui, est réel.</span>
      </div>

      <div class="kpis" id="kpis"></div>

      <div class="grid2">
        <article class="card card--chart">
          <header class="card__head"><h2>Visiteurs par jour</h2><span class="muted small">Source : Google Analytics 4</span></header>
          <div class="chart" id="chart"></div>
        </article>
        <article class="card">
          <header class="card__head"><h2>D'où viennent vos visiteurs</h2></header>
          <div class="bars" id="sources"></div>
        </article>
      </div>

      <div class="grid2 grid2--b">
        <article class="card">
          <header class="card__head"><h2>Recherches Google qui vous amènent</h2><span class="muted small">Search Console</span></header>
          <table class="tbl" id="queries"><thead><tr><th>Recherche</th><th class="num">Clics</th><th class="num">Position</th></tr></thead><tbody></tbody></table>
        </article>
        <article class="card">
          <header class="card__head"><h2>Derniers devis</h2><button class="link" data-goto="devis">Tout voir →</button></header>
          <ul class="mini-devis" id="mini-devis"></ul>
        </article>
      </div>
    </section>

    <!-- DEVIS -->
    <section class="view" id="view-devis" hidden>
      <header class="top">
        <div><h1>Demandes de devis</h1><p class="muted">Répondez directement depuis cet écran : le client reçoit votre devis par e-mail.</p></div>
        <div class="range" role="group" aria-label="Filtrer">
          <button data-filter="tous" class="is-on">Tous</button>
          <button data-filter="nouveau">Nouveaux</button>
          <button data-filter="repondu">Répondus</button>
          <button data-filter="accepte">Acceptés</button>
        </div>
      </header>
      <div class="inbox">
        <ul class="inbox__list" id="inbox-list"></ul>
        <div class="inbox__detail" id="inbox-detail"></div>
      </div>
    </section>
    <!-- PHOTOS DU SITE -->
    <section class="view" id="view-photos" hidden>
      <header class="top">
        <div><h1>Photos du site</h1><p class="muted">Changez une photo, son titre ou son texte : le site est mis à jour tout de suite.</p></div>
      </header>
      <div id="photos-list"></div>
      <dialog class="pedit" id="pedit">
        <form id="pedit-form">
          <h2 id="pedit-nom"></h2>
          <div class="pedit__img"><img id="pedit-img" alt=""></div>
          <label class="btn btn--line pedit__file">Choisir une nouvelle photo<input type="file" name="photo" accept="image/*"></label>
          <p class="muted small">Prenez une photo nette et bien éclairée. Évitez les visages, les noms et les plaques.</p>
          <div id="pedit-txt">
            <label>Titre<input name="titre" maxlength="90"></label>
            <label>Texte<textarea name="texte" rows="3" maxlength="260"></textarea></label>
          </div>
          <p class="reply__err" id="pedit-err" hidden></p>
          <div class="d__actions">
            <button class="btn btn--primary" type="submit">Enregistrer</button>
            <button class="btn btn--line" type="button" data-pedit-close>Annuler</button>
            <button class="btn btn--line btn--danger" type="button" id="pedit-reset">Remettre l'original</button>
          </div>
        </form>
      </dialog>
    </section>
    <?php if (is_super_admin()): ?>
    <!--super-->
    <!-- ADMINISTRATEURS (super-administrateur uniquement) -->
    <section class="view" id="view-admins" hidden>
      <header class="top">
        <div><h1>Administrateurs</h1><p class="muted">Les personnes ajoutées reçoivent un e-mail pour créer leur mot de passe. Elles gèrent les devis et les photos du site et voient les statistiques. Google, les API et les administrateurs restent réservés à votre compte.</p></div>
      </header>
      <div class="grid2 grid2--b">
        <article class="card">
          <header class="card__head"><h2>Ajouter un administrateur</h2></header>
          <form class="admin-add" id="admin-add">
            <input type="email" name="email" required placeholder="adresse@exemple.fr" autocomplete="off">
            <button class="btn btn--primary" type="submit">Ajouter et inviter</button>
          </form>
          <p class="reply__err" id="admin-err" hidden></p>
          <div class="lien" id="admin-lien" hidden><p class="small">Vous pouvez aussi envoyer ce lien vous-même à cette personne, par exemple sur WhatsApp. Il lui permet de créer son mot de passe (valable 72 h, une seule fois) :</p><input readonly id="admin-lien-url"><button class="btn btn--line" type="button" id="admin-lien-copier">Copier le lien</button></div>
        </article>
        <article class="card">
          <header class="card__head"><h2>Accès actuels</h2></header>
          <ul class="admins" id="admins-list"></ul>
        </article>
      </div>
    </section>

    <!-- GOOGLE ET API (super-administrateur uniquement) -->
    <section class="view" id="view-google" hidden>
      <header class="top">
        <div><h1>Google et API</h1><p class="muted">Vous seul voyez cette page. Les autres administrateurs voient les statistiques, sans pouvoir toucher aux réglages.</p></div>
      </header>
      <div class="grid2 grid2--b">
        <article class="card">
          <header class="card__head"><h2>Réglages</h2></header>
          <form class="reply reply--flat" id="google-form">
            <label>Identifiant de mesure Google Analytics<input name="ga_measurement_id" placeholder="G-XXXXXXXXXX" autocomplete="off"><small>Compte les visites sur le site.</small></label>
            <label>Numéro de propriété Google Analytics<input name="ga4_property_id" inputmode="numeric" placeholder="412345678" autocomplete="off"><small>Affiche les statistiques dans la vue d'ensemble.</small></label>
            <label>Propriété Search Console<input name="gsc_site_url" placeholder="sc-domain:dtmultiservices.fr" autocomplete="off"><small>Affiche les recherches Google qui amènent des visiteurs.</small></label>
            <label>Clé du compte de service Google (fichier .json)<input name="cle" type="file" accept=".json,application/json"><small id="google-compte"></small></label>
            <p class="reply__err" id="google-err" hidden></p>
            <div class="d__actions"><button class="btn btn--primary" type="submit">Enregistrer et tester</button></div>
          </form>
        </article>
        <article class="card">
          <header class="card__head"><h2>État des connexions</h2><button class="link" type="button" id="google-tester">Tester</button></header>
          <ul class="admins" id="google-etat"></ul>
        </article>
      </div>
    </section>
    <!--/super-->
    <?php endif; ?>
  </main>
</div>

<div class="toast" id="toast" role="status" hidden></div>
<script src="../assets/js/admin.js?v=9"></script>
</body>
</html>
