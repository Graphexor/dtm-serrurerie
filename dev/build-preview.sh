#!/usr/bin/env bash
# Construit l'aperçu statique pour GitHub Pages dans .preview/ (branche gh-pages).
# Usage : dev/build-preview.sh <nom-du-depot>     (le serveur local doit tourner sur le port 5174)
# - chemins absolus préfixés par /<nom-du-depot>/ ;
# - noindex partout + robots.txt « Disallow: / » (l'aperçu ne doit pas concurrencer le vrai site) ;
# - formulaire de devis désactivé (pas de PHP sur GitHub Pages) ;
# - espace artisan en démonstration, avec des données fictives.
set -euo pipefail
REPO="${1:?nom du dépôt GitHub}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/.preview"
B="http://127.0.0.1:5174"

find "$OUT" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} + 2>/dev/null || mkdir -p "$OUT"
mkdir -p "$OUT"
cp -r "$ROOT/site/." "$OUT/"
rm -rf "$OUT/app" "$OUT/api" "$OUT/.htaccess" "$OUT/sitemap.xml" "$OUT"/admin/*.php

# --- Espace artisan de démonstration ---
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
PW="$(grep -o 'super-admin : [^ ]*' "$ROOT/site/app/config.php" | head -1 | sed 's/.*: //')"
MAIL="$(grep -o "'super_admin_email' => '[^']*" "$ROOT/site/app/config.php" | sed "s/.*=> '//")"
T="$(curl -s -c "$JAR" -b "$JAR" "$B/admin/login.php" | grep -o 'name="csrf" value="[a-f0-9]*' | sed 's/.*value="//')"
curl -s -c "$JAR" -b "$JAR" -o /dev/null -X POST "$B/admin/login.php" --data-urlencode "csrf=$T" --data-urlencode "email=$MAIL" --data-urlencode "password=$PW"
STATS="{"
for r in 7 30 90; do STATS="$STATS\"$r\":$(curl -s -b "$JAR" "$B/admin/api.php?action=stats&range=$r"),"; done
STATS="${STATS%,}}"
PHOTOS="$(mktemp)"; trap 'rm -f "$JAR" "$PHOTOS"' EXIT
{ printf 'window.DTM_DEMO_PHOTOS='; curl -s -b "$JAR" "$B/admin/api.php?action=photos"; printf ';\n'; } > "$PHOTOS"
grep -q '"photos":\[{' "$PHOTOS" || { echo "Échec : liste des photos vide" >&2; exit 1; }
curl -s -b "$JAR" "$B/admin/" \
  | sed "s#$MAIL#vous@exemple.fr#g; s#>DJ<#>VO<#" \
  | sed 's#<form method="post" action="logout.php">.*</form>#<a class="side__logout" href="../">Quitter la démo</a>#' \
  | sed "s#<script src=\"../assets/js/admin.js#<script>window.DTM_DEMO_STATS=$STATS;</script><script src=\"demo-api.js\"></script><script src=\"../assets/js/admin.js#" \
  | sed 's#Google Analytics n.est pas encore relié. Le nombre de devis, lui, est réel.#une fois le site en ligne, ces chiffres viendront de votre Google Analytics.#' \
  | sed 's#<body>#<body><div style="position:fixed;top:0;left:50%;transform:translateX(-50%);z-index:99;background:\#FFB547;color:\#070A1C;font:700 13px Manrope,sans-serif;padding:6px 14px;border-radius:0 0 10px 10px">Démonstration : données fictives. Sur le site en ligne, l\x27accès est protégé par mot de passe.</div>#' \
  > "$OUT/admin/index.html"
# /admin-super/ = vue du super-administrateur ; /admin/ = vue d'un administrateur normal (l'artisan)
mkdir -p "$OUT/admin-super" && cp "$OUT/admin/index.html" "$OUT/admin-super/index.html"
sed -i -e '/<!--super-->/,/<!--\/super-->/d' -e 's#vous@exemple.fr#artisan@exemple.fr#g; s#>VO<#>AR<#; s#Super-administrateur#Administrateur#g' "$OUT/admin/index.html"
! grep -q 'view-google\|view-admins\|analytics.google.com' "$OUT/admin/index.html" || { echo "Échec : la vue normale montre des réglages réservés" >&2; exit 1; }
grep -q 'DTM_DEMO_STATS' "$OUT/admin/index.html" || { echo "Échec : connexion locale à l'espace artisan impossible" >&2; exit 1; }
cat "$PHOTOS" "$ROOT/dev/preview/demo-api.js" > "$OUT/admin/demo-api.js"
cp "$OUT/admin/demo-api.js" "$OUT/admin-super/demo-api.js"

# --- Chemins, noindex, formulaire ---
find "$OUT" -name '*.html' -print0 | while IFS= read -r -d '' f; do
  sed -i -E "s#(href|src|action|poster)=\"/([^/\"])#\1=\"/$REPO/\2#g; s#(href|src|action|poster)=\"/\"#\1=\"/$REPO/\"#g" "$f"
  sed -i 's#<head>#<head>\n<meta name="robots" content="noindex, nofollow">#' "$f"
done
sed -i "s#fetch('/api/devis.php', { method: 'POST', body: data })#Promise.resolve({ json: function () { return { ok: false, erreur: 'Version de démonstration : le formulaire sera actif sur le site final.' }; } })#" "$OUT/assets/js/main.js"
sed -i "s#fetch('/api/mesure.php').then(function (r) { return r.json(); })#Promise.resolve({})#" "$OUT/assets/js/main.js"
grep -q 'Version de démonstration' "$OUT/assets/js/main.js" || { echo "Échec : formulaire non désactivé" >&2; exit 1; }
printf 'User-agent: *\nDisallow: /\n' > "$OUT/robots.txt"
touch "$OUT/.nojekyll"
echo "Aperçu prêt dans $OUT"
