#!/usr/bin/env bash
# Prépare une première mise en ligne : mise-en-ligne/site.zip + PREMIERE-CONNEXION.txt
# Usage : dev/build-release.sh https://adresse-du-site
# Le super-administrateur est celui de site/app/config.php (fichier local, jamais publié).
set -euo pipefail
URL="${1:?adresse du site, ex. https://www.dtmultiservices.fr}"; URL="${URL%/}"
[[ "$URL" =~ ^https://[a-z0-9.-]+$ ]] || { echo "Adresse invalide : $URL" >&2; exit 1; }
cd "$(dirname "$0")/.."
OUT="mise-en-ligne/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$OUT/site"
tar -C site --exclude=./app/config.php --exclude=./app/data --exclude=./assets/img/perso -cf - . | tar -C "$OUT/site" -xf -
mkdir -p "$OUT/site/app/data"
MAIL="$(grep -o "'super_admin_email' => '[^']*" site/app/config.php | sed "s/.*=> '//")"
[ -n "$MAIL" ] || { echo "super_admin_email vide dans site/app/config.php" >&2; exit 1; }
sed -e "s#'site_url' => '[^']*'#'site_url' => '$URL'#" -e "s#'super_admin_email' => ''#'super_admin_email' => '$MAIL'#" "$OUT/site/app/config.example.php" > "$OUT/site/app/config.php"
php -c dev/php.ini -r 'require $argv[1] . "/app/bootstrap.php"; echo create_password_link(super_admin_email(), 7 * 86400), "\n";' "$OUT/site" > "$OUT/lien.tmp"
grep -q "^$URL/admin/mot-de-passe.php?token=[a-f0-9]\{64\}$" "$OUT/lien.tmp" || { echo "Échec : lien de connexion non créé" >&2; exit 1; }
{ echo "Lien personnel pour créer votre mot de passe (valable 7 jours, une seule fois). Ne le partagez pas :"; echo; cat "$OUT/lien.tmp"; echo; echo "Ensuite, connexion sur : $URL/admin/"; } > "$OUT/PREMIERE-CONNEXION.txt"
rm "$OUT/lien.tmp"
py - "$OUT" <<'PY'
import os, sys, zipfile
out = sys.argv[1]; root = os.path.join(out, 'site'); n = 0
with zipfile.ZipFile(os.path.join(out, 'site.zip'), 'w', zipfile.ZIP_DEFLATED) as z:
    for d, _, fs in os.walk(root):
        for f in fs:
            p = os.path.join(d, f); z.write(p, os.path.relpath(p, root).replace(os.sep, '/')); n += 1
print(n, 'fichiers,', os.path.getsize(os.path.join(out, 'site.zip')) // 1024, 'Ko')
PY
echo "Prêt : $OUT"
