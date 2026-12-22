<?php
declare(strict_types=1);
/* =========================================================
 * Photos modifiables depuis l'espace artisan.
 * - app/photos.php          : photos d'origine (généré par dev/build-pages.php)
 * - app/data/photos.json    : ce que l'artisan a changé
 * - assets/img/perso/       : ses photos
 * Les pages sont statiques : photos_apply() met à jour les fichiers HTML
 * grâce aux repères data-ph (photo), data-t (titre), data-x (texte), data-c (légende).
 * ========================================================= */

const SITE_DIR      = __DIR__ . '/..';
const PHOTOS_JSON   = DATA_DIR . '/photos.json';
const PHOTOS_PERSO  = SITE_DIR . '/assets/img/perso';
const PHOTO_MAX     = 8 * 1024 * 1024;

function photos_slots(): array { return is_file(APP_DIR . '/photos.php') ? require APP_DIR . '/photos.php' : []; }
function photos_changes(): array {
    $j = is_file(PHOTOS_JSON) ? json_decode((string)file_get_contents(PHOTOS_JSON), true) : [];
    return is_array($j) ? array_intersect_key($j, photos_slots()) : [];
}
function photos_write(string $file, string $content): bool {
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $content) === false) return false;
    if (@rename($tmp, $file)) return true;
    @unlink($tmp);
    return @file_put_contents($file, $content, LOCK_EX) === strlen($content);   // secours : dossier protégé ou fichier ouvert (Windows)
}

/** État actuel d'une photo : valeurs d'origine + changements de l'artisan. */
function photo_state(string $id, array $slot, array $chg): array {
    $src = 'assets/img/' . $id . '.webp';
    $perso = !empty($chg['file']) && is_file(PHOTOS_PERSO . '/' . $chg['file']);
    if ($perso) $src = 'assets/img/perso/' . $chg['file'];
    $size = @getimagesize(SITE_DIR . '/' . $src) ?: [800, 600];
    $titre = $slot['titre'] === null ? null : ($chg['titre'] ?? $slot['titre']);
    return [
        'id' => $id, 'rubrique' => $slot['rubrique'], 'nom' => $slot['titre'] === null ? $slot['nom'] : ($chg['titre'] ?? $slot['nom']),
        'src' => $src, 'w' => $size[0], 'h' => $size[1], 'titre' => $titre,
        'texte' => $slot['titre'] === null ? null : ($chg['texte'] ?? $slot['texte']),
        // La description d'origine ne correspond plus à une nouvelle photo : on prend le titre de la carte
        'alt' => $perso ? ($titre ?? 'Intervention DTM Multiservices') : $slot['alt'],
        'modifiee' => (bool)$chg,
    ];
}
function photos_list(): array {
    $chg = photos_changes(); $out = [];
    foreach (photos_slots() as $id => $slot) $out[$id] = photo_state($id, $slot, $chg[$id] ?? []);
    return $out;
}

/** Met à jour toutes les pages publiques. Renvoie le nombre de pages modifiées, ou null si l'écriture est impossible. */
function photos_apply(): ?int {
    $st = photos_list(); $n = 0;
    $pages = array_filter(array_merge([SITE_DIR . '/index.html'], glob(SITE_DIR . '/*/index.html') ?: []), 'is_file');
    foreach ($pages as $page) {
        $html = (string)file_get_contents($page);
        $new = preg_replace_callback('~<img src="[^"]*" alt="([^"]*)" width="\d+" height="\d+" data-ph="([a-z0-9-]+)"~', function ($m) use ($st) {
            if (!isset($st[$m[2]])) return $m[0];
            $p = $st[$m[2]];
            $alt = $m[1] === '' ? '' : h($p['alt']);           // image décorative : la description reste vide
            return '<img src="/' . $p['src'] . '" alt="' . $alt . '" width="' . $p['w'] . '" height="' . $p['h'] . '" data-ph="' . $m[2] . '"';
        }, $html);
        $new = preg_replace_callback('~(<(h3|b|p|span|figcaption) data-(t|x|c)="([a-z0-9-]+)">)[^<]*(</\2>)~', function ($m) use ($st) {
            $p = $st[$m[4]] ?? null;
            $v = $p ? ['t' => $p['titre'], 'x' => $p['texte'], 'c' => $p['alt']][$m[3]] : null;
            return $v === null ? $m[0] : $m[1] . h($v) . $m[5];
        }, (string)$new);
        if (!$new || $new === $html) continue;                  // préserve la page en cas d'échec
        if (!photos_write($page, $new)) return null;
        $n++;
    }
    return $n;
}

/** Vérifie et enregistre l'image envoyée. Renvoie [nom du fichier, erreur]. */
function photo_store(string $id, array $up): array {
    if (($up['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) return [null, "La photo n'est pas arrivée (trop lourde ?). Réessayez."];
    if ($up['size'] > PHOTO_MAX) return [null, 'Photo trop lourde (8 Mo maximum).'];
    $info = @getimagesize($up['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp', IMAGETYPE_PNG => 'png'][$info[2] ?? 0] ?? null;
    if (!$ext) return [null, 'Format non reconnu : envoyez une photo JPG, PNG ou WebP.'];
    if ($info[0] < 300 || $info[1] < 300) return [null, 'Photo trop petite (300 pixels minimum) : elle serait floue.'];
    if ($info[0] * $info[1] > 40e6) return [null, 'Photo trop grande (40 millions de pixels maximum).'];
    if (!is_dir(PHOTOS_PERSO) && !@mkdir(PHOTOS_PERSO, 0755, true)) return [null, "Le serveur ne peut pas créer le dossier des photos (droits d'écriture)."];

    $base = $id . '-' . bin2hex(random_bytes(4));
    if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        // Réencodage : retire les données cachées de la photo (position GPS…) et allège le fichier
        $im = @imagecreatefromstring((string)file_get_contents($up['tmp_name']));
        if (!$im) return [null, 'Photo illisible.'];
        if (max($info[0], $info[1]) > 1600) {
            $r = 1600 / max($info[0], $info[1]);
            $im = imagescale($im, (int)round($info[0] * $r), (int)round($info[1] * $r));
        }
        imagepalettetotruecolor($im);
        $file = $base . '.webp';
        if (!@imagewebp($im, PHOTOS_PERSO . '/' . $file, 80)) return [null, "La photo n'a pas pu être enregistrée (droits d'écriture)."];
    } else {
        $file = $base . '.' . $ext;
        if (!@move_uploaded_file($up['tmp_name'], PHOTOS_PERSO . '/' . $file)) return [null, "La photo n'a pas pu être enregistrée (droits d'écriture)."];
        @chmod(PHOTOS_PERSO . '/' . $file, 0644);
    }
    return [$file, null];
}
function photo_delete_file(?string $file): void {
    if ($file && preg_match('/^[a-z0-9-]+\.(webp|jpg|png)$/', $file)) @unlink(PHOTOS_PERSO . '/' . $file);
}

/** Enregistre un changement (ou l'annule si $new est null) puis met les pages à jour. Renvoie un message d'erreur ou null. */
function photo_save(string $id, ?array $new): ?string {
    $lock = fopen(DATA_DIR . '/photos.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    $all = photos_changes(); $old = $all[$id] ?? [];
    if ($new) $all[$id] = $new; else unset($all[$id]);
    if (!photos_write(PHOTOS_JSON, (string)json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))) return "Enregistrement impossible (droits d'écriture du dossier app/data).";
    if (photos_apply() === null) return "Le site n'a pas pu être mis à jour : PHP doit pouvoir écrire dans les fichiers .html.";
    if (($old['file'] ?? null) !== ($new['file'] ?? null)) photo_delete_file($old['file'] ?? null);
    return null;
}
