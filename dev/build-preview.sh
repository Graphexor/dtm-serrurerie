#!/usr/bin/env bash
# Construit l'aperçu statique pour GitHub Pages dans .preview/ (branche gh-pages).
# Usage : dev/build-preview.sh <nom-du-depot>
# - chemins absolus préfixés par /<nom-du-depot>/ ;
# - noindex partout + robots.txt « Disallow: / » (l'aperçu ne doit pas concurrencer le vrai site) ;
# - formulaire de devis désactivé (pas de PHP sur GitHub Pages) ;
# - sans espace artisan (il a besoin de PHP : il est sur l'hébergement réel).
set -euo pipefail
REPO="${1:?nom du dépôt GitHub}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/.preview"

find "$OUT" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} + 2>/dev/null || mkdir -p "$OUT"
mkdir -p "$OUT"
cp -r "$ROOT/site/." "$OUT/"
rm -rf "$OUT/app" "$OUT/api" "$OUT/.htaccess" "$OUT/sitemap.xml" "$OUT/admin" "$OUT"/google*.html "$OUT/assets/js/admin.js" "$OUT/assets/css/admin.css"

# --- Chemins, noindex, formulaire ---
find "$OUT" -name '*.html' -print0 | while IFS= read -r -d '' f; do
  sed -i -E "s#(href|src|action|poster)=\"/([^/\"])#\1=\"/$REPO/\2#g; s#(href|src|action|poster)=\"/\"#\1=\"/$REPO/\"#g" "$f"
  sed -i 's#<br><a href="[^"]*/admin/" rel="nofollow">Espace artisan</a>##' "$f"
  sed -i 's#<head>#<head>\n<meta name="robots" content="noindex, nofollow">#' "$f"
done
sed -i "s#fetch('/api/devis.php', { method: 'POST', body: data })#Promise.resolve({ json: function () { return { ok: false, erreur: 'Version de démonstration : le formulaire sera actif sur le site final.' }; } })#" "$OUT/assets/js/main.js"
sed -i "s#fetch('/api/mesure.php').then(function (r) { return r.json(); })#Promise.resolve({})#" "$OUT/assets/js/main.js"
grep -q 'Version de démonstration' "$OUT/assets/js/main.js" || { echo "Échec : formulaire non désactivé" >&2; exit 1; }
printf 'User-agent: *\nDisallow: /\n' > "$OUT/robots.txt"
touch "$OUT/.nojekyll"
echo "Aperçu prêt dans $OUT"
