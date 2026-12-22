# Mise en ligne du site DTM Multiservices (hébergement PHP)

Le dossier **`site/`** contient tout le site. Les dossiers `dev/` et `.claude/` servent seulement sur ce PC (tests et génération des pages) : ne pas les envoyer chez l'hébergeur.

```
site/
├── index.html               page d'accueil (générée, voir § 8)
├── serrurier-<ville>/       15 pages ville / département (générées, voir § 8)
├── mentions-legales/        pages légales (générées, voir § 8)
├── confidentialite/
├── .htaccess                HTTPS forcé, www, sécurité, compression, cache
├── robots.txt / sitemap.xml
├── api/devis.php            reçoit les demandes de devis du site
├── admin/                   espace artisan (connexion, statistiques, devis, administrateurs)
├── app/                     PRIVÉ : code PHP, configuration, base de données
│   ├── config.example.php   modèle de configuration
│   └── data/                base SQLite, cache, (clé Google)
└── assets/                  CSS, JS, images, vidéos, logo
```

---

## 1. Ce qu'il faut chez l'hébergeur

- PHP **8.1 ou plus**, avec les extensions `pdo_sqlite` (ou `pdo_mysql`), `openssl`, `curl` et, de préférence, `gd` (allège les photos ajoutées par l'artisan). C'est le cas chez o2switch, OVH, Hostinger, IONOS…
- Serveur **Apache** (pour le `.htaccess`). Sur Nginx, il faut reproduire les règles à la main.
- Un certificat **HTTPS**, gratuit avec Let's Encrypt (activable dans le panneau de l'hébergeur).

## 2. Nom de domaine

Le site est réglé sur `www.dtmultiservices.fr`. Si le domaine change un jour :

1. Dans `dev/build-pages.php`, changez la constante `SITE`, puis régénérez les pages (§ 8). Cela met à jour l'accueil, les pages ville, les pages légales et `sitemap.xml`.
2. Remplacez aussi l'adresse dans `site/robots.txt` et `app/config.php` (`site_url`).

### Brancher le domaine (DNS chez IONOS, site chez Hostinger)

1. **Chez IONOS**, dans les DNS du domaine : enregistrement `A` de `@` et de `www` vers l'adresse IP du site (Hostinger → Tableau de bord → Accès). Supprimez d'abord l'ancien `CNAME` de `www`. Ajoutez le `TXT` de la Search Console. Ne touchez ni aux `MX`, ni au SPF, ni aux serveurs de noms : les e-mails en dépendent.
2. **Chez Hostinger**, une fois les DNS à jour : Noms de domaine → *Connecter un nom de domaine* → `dtmultiservices.fr`. L'adresse temporaire s'arrête à ce moment-là ; les fichiers, les comptes et les devis restent.
3. Vérifiez que le certificat SSL est actif, puis validez la Search Console et envoyez `sitemap.xml`.

Le site reconnaît seul le domaine définitif (liens des e-mails, redirection vers `www`, indexation Google).

## 3. Envoyer les fichiers

**Le plus rapide** : `dev/build-release.sh https://adresse-du-site` prépare dans `mise-en-ligne/` un fichier `site.zip` déjà configuré (à extraire dans `public_html/`) et `PREMIERE-CONNEXION.txt`, le lien pour créer votre mot de passe. Ce dossier est privé : ne le partagez pas. À n'utiliser que pour une première installation, car il contient une base vide. Sinon, à la main :

1. Envoyez **le contenu** du dossier `site/` dans le dossier web de l'hébergeur (`public_html/` ou `www/`), par FTP (FileZilla) ou avec le gestionnaire de fichiers.
2. **N'envoyez pas** `app/config.php` ni `app/data/` de ce PC : ce sont des fichiers de test.
3. Vérifiez que le dossier `app/data/` est **accessible en écriture** par PHP (droits 750 ou 755). Pour que l'artisan puisse changer ses photos (§ 5 bis), PHP doit aussi pouvoir écrire dans `assets/img/` et dans les fichiers `index.html` : c'est le cas par défaut sur un hébergement mutualisé.

## 4. Configuration (`app/config.php`)

1. Sur l'hébergeur, copiez `app/config.example.php` en `app/config.php`.
2. **Super-administrateur** : mettez votre adresse dans `super_admin_email`. C'est le seul compte qui peut ajouter ou retirer des administrateurs. Aucun mot de passe n'est écrit dans ce fichier.
3. **E-mails** (indispensable avant l'étape 5 : c'est par e-mail qu'arrive le lien de création du mot de passe). Laissez `mail_mode` sur `send`, puis choisissez une des deux options :
   - **Recommandé** : créez une boîte e-mail sur le domaine (ex. `contact@votre-domaine.fr`) chez l'hébergeur, puis remplissez `from_email` et `smtp_*` avec les réglages SMTP qu'il vous donne.
   - **Gmail** : `smtp_host` = `smtp.gmail.com`, `smtp_port` = `465`, `smtp_user` = l'adresse Gmail, `smtp_pass` = un **mot de passe d'application** (Compte Google → Sécurité → Validation en deux étapes → Mots de passe des applications). `from_email` doit alors être cette même adresse Gmail.
4. `notify_email` : l'adresse qui reçoit les alertes « nouvelle demande de devis » (celle de l'artisan).
5. **Créer votre mot de passe** : ouvrez `https://votre-domaine.fr/admin/`, cliquez sur **« Créer ou réinitialiser mon mot de passe »**, saisissez votre adresse de super-administrateur. Vous recevez un lien (valable 1 h, utilisable une fois) pour choisir votre mot de passe (10 caractères minimum).
6. Testez : envoyez une demande depuis le site. L'alerte doit arriver dans `notify_email`.

## 5. Administrateurs

Il y a deux types de comptes :

| | Super-administrateur | Administrateur (l'artisan) |
|---|---|---|
| Devis, photos du site, statistiques | oui | oui |
| Google Analytics, Search Console, clés d'API | oui | non |
| Ajouter ou retirer un administrateur | oui | non |

Les menus **Administrateurs** et **Google et API** n'apparaissent que pour le super-administrateur, et le serveur refuse ces actions à tout autre compte.

- **Ajouter** : saisissez l'adresse e-mail de la personne. Elle reçoit une invitation avec un lien pour créer son mot de passe (valable 72 h ; ensuite, elle peut utiliser « Créer ou réinitialiser mon mot de passe »). Le lien s'affiche aussi à l'écran : vous pouvez l'envoyer vous-même, par exemple sur WhatsApp.
- **Retirer** : l'accès est coupé immédiatement, même si la personne est connectée.
- Le super-administrateur ne peut pas être retiré. Pour le changer, modifiez `super_admin_email` dans `app/config.php`.

**Sécurité.** Les mots de passe sont stockés chiffrés. Après 5 essais ratés, les connexions sont bloquées 15 minutes. Les sessions expirent après 8 h. Les liens de mot de passe ne sont utilisables qu'une fois. La page de mot de passe ne dit jamais si une adresse est administrateur ou non. Les actions sont protégées contre les requêtes forgées (jeton CSRF).

## 5 bis. Photos du site (modifiables par l'artisan)

Dans l'espace artisan, le menu **Photos du site** montre toutes les photos, classées par rubrique. En cliquant sur une photo, on peut la remplacer, changer le titre et le texte de sa carte, ou remettre l'original. Le site est mis à jour tout de suite, y compris les pages ville qui utilisent la même photo.

- Les photos sont réduites sur le téléphone avant l'envoi. Elles sont rangées dans `assets/img/perso/`, et les changements dans `app/data/photos.json`.
- **Quand vous renvoyez le site par FTP**, ne supprimez pas ces deux éléments. Les pages renvoyées reprennent les photos d'origine : ouvrez une fois **Photos du site** pour remettre celles de l'artisan en place.

## 6. Google Analytics 4 (suivi des visites)

1. Sur [analytics.google.com](https://analytics.google.com), créez une propriété GA4 et un flux « Web ».
2. Copiez l'**ID de mesure** (`G-…`) et collez-le dans l'espace admin, page **Google et API**.
3. **Bandeau cookies** : conformément aux règles de la CNIL, Google Analytics ne se charge qu'après un clic sur « Accepter ». Le choix est gardé 13 mois. Le lien « Gérer les cookies » du pied de page permet de changer d'avis.
4. Le site envoie trois événements : `clic_telephone` (bouton Appeler), `clic_whatsapp` (bouton WhatsApp) et `demande_devis`. Dans GA4 (Administration → Événements), marquez-les comme **événements clés**.

## 7. Afficher les vraies statistiques dans l'espace artisan

Tant que cette étape n'est pas faite, le tableau de bord affiche des **données de démonstration** pour les visites, et le signale. Le nombre de devis, lui, est toujours réel.

1. Sur [console.cloud.google.com](https://console.cloud.google.com), créez un projet, puis activez **Google Analytics Data API** et **Google Search Console API**.
2. Dans *IAM → Comptes de service*, créez un compte de service, puis une **clé JSON**. Envoyez ce fichier dans l'espace admin, page **Google et API** (il est rangé dans `app/data/`, inaccessible depuis Internet, et n'est jamais réaffiché).
3. Dans **GA4** (Administration → Gestion des accès à la propriété), ajoutez l'adresse e-mail du compte de service (`…@….iam.gserviceaccount.com`) avec le rôle **Lecteur**.
4. Récupérez l'**ID de propriété** GA4 (un nombre, dans Administration → Paramètres de la propriété) et saisissez-le dans la page **Google et API**.
5. Sur [Search Console](https://search.google.com/search-console), ajoutez le site et validez-le. Dans Paramètres → Utilisateurs, ajoutez l'e-mail du compte de service. Ensuite, saisissez l'adresse de la propriété dans **Google et API** (ex. `sc-domain:dtmultiservices.fr`), puis cliquez sur **Enregistrer et tester**.
6. Dans Search Console → Sitemaps, envoyez `sitemap.xml`.

Les chiffres sont gardés en cache 1 heure. Si Google refuse l'accès, seul le super-administrateur voit le message d'erreur de Google. La page **Google et API** est réservée à ce compte.

## 8. Générateur de pages (accueil, villes, tarifs, pages légales)

**Toutes** les pages publiques sont **générées** : l'accueil, les 15 pages ville / département, la page tarifs, les 2 pages légales et `sitemap.xml`. Ne modifiez pas les fichiers `.html` à la main : ils seraient écrasés à la génération suivante.

- `dev/build-pages.php` : la mise en page commune, le contenu de l'accueil (prestations de dépannage, menuiserie et installation, réalisations, vidéos, FAQ) et le texte des pages légales.
- `dev/tarifs.php` : la grille tarifaire (un prix par ligne).
- `dev/villes.php` : le contenu de chaque ville (texte, quartiers, FAQ, photos, villes voisines). Pour **ajouter une ville**, copiez un bloc existant, changez le `slug` et **réécrivez vraiment le texte** : Google pénalise les pages copiées-collées.
- `site/app/services.php` : la liste des types d'intervention du formulaire de devis (utilisée à la fois par les pages et par le serveur).

Le générateur vérifie aussi que chaque titre fait 60 caractères au plus et chaque meta description entre 110 et 155 : il affiche un avertissement sinon.

Après une modification, régénérez :

```
php -c dev/php.ini dev/build-pages.php
```

**Mentions légales à compléter** : les passages surlignés en jaune `[À compléter]` (forme juridique, SIRET, adresse, TVA, directeur de la publication, hébergeur, assurance, médiateur de la consommation) se remplissent dans `dev/build-pages.php`, puis on régénère. Ces mentions sont obligatoires.

## 9. Référencement : ce qui compte le plus pour être en tête

1. **Fiche Google Business Profile.** C'est le plus important pour « serrurier Aubervilliers » (le bloc avec la carte). Il faut une adresse réelle, les horaires, des photos, la catégorie « Serrurier » et le lien vers le site.
2. **Avis clients Google.** Demandez un avis après chaque intervention.
3. **Pages ville** : déjà faites pour 15 villes et départements. On peut en ajouter (§ 8), toujours avec un texte différent.
4. **Nom, adresse et téléphone identiques partout** : site, fiche Google, annuaires (PagesJaunes, Hoodspot, etc.).
5. **Search Console** : envoyez le `sitemap.xml` dès la mise en ligne (§ 7).

## 10. Aperçu sur GitHub Pages

Le dépôt GitHub publie un **aperçu** du site pour le montrer au client. GitHub Pages n'exécute pas PHP : dans l'aperçu, le formulaire de devis n'envoie rien et l'espace artisan est absent. L'aperçu est marqué `noindex` pour que Google ne l'indexe pas (sinon il ferait concurrence au vrai site).

Pour le mettre à jour après une modification : `dev/build-preview.sh`, puis poussez la branche `gh-pages`.

## 11. Tester sur ce PC

```
php -c dev/php.ini -S 127.0.0.1:5174 -t site dev/router.php
```

Ouvrez ensuite http://127.0.0.1:5174, et http://127.0.0.1:5174/admin/ pour l'espace artisan. En local, les e-mails ne partent pas : ils sont écrits dans `site/app/data/mails.log` (c'est là que se trouve le lien de création du mot de passe). Le mot de passe de test local est noté en tête de `site/app/config.php`.
