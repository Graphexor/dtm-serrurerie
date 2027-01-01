<?php
declare(strict_types=1);

/* =========================================================
 * Statistiques Google : GA4 (API Analytics Data) + Search Console.
 * Authentification par compte de service (JWT signé RS256), côté serveur.
 * Résultats mis en cache 15 min pour rester rapide et sous les quotas.
 * Uniquement des chiffres réels : ce qui n'est pas relié ou en panne reste vide, jamais inventé.
 * ========================================================= */

const GA_CHANNELS_FR = [
    'Organic Search' => 'Recherche Google', 'Organic Maps' => 'Google Maps (fiche)',
    'Direct' => 'Accès direct', 'Organic Social' => 'Réseaux sociaux', 'Paid Social' => 'Réseaux sociaux',
    'Referral' => 'Autres sites', 'Paid Search' => 'Annonces Google', 'Email' => 'E-mail',
    'Unassigned' => 'Non attribué',
];

/** Services utilisables : un réglage et la clé du compte de service. */
function google_relie(): array {
    $cle = is_file(google_key_file());
    return ['ga' => $cle && (bool)cfg('ga4_property_id'), 'gsc' => $cle && (bool)cfg('gsc_site_url')];
}

function http_json(string $method, string $url, ?array $body, array $headers = [], ?string $rawBody = null): array {
    $payload = $rawBody ?? ($body !== null ? json_encode($body) : null);
    if ($body !== null) $headers[] = 'Content-Type: application/json';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($res === false) throw new RuntimeException('Google injoignable : ' . curl_error($ch));
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $payload,
            'timeout' => 20, 'ignore_errors' => true,
        ]]);
        $res = file_get_contents($url, false, $ctx);
        $code = (int)preg_replace('/^\S+ (\d+).*/', '$1', $http_response_header[0] ?? 'HTTP 0');
    }
    $data = json_decode((string)$res, true);
    if ($code < 200 || $code >= 300) {
        throw new RuntimeException("Google API $code : " . ($data['error']['message'] ?? $data['error_description'] ?? substr((string)$res, 0, 200)));
    }
    return is_array($data) ? $data : [];
}

function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

function google_token(): string {
    $cacheFile = DATA_DIR . '/google-token.json';
    $c = is_file($cacheFile) ? json_decode((string)file_get_contents($cacheFile), true) : null;
    if ($c && ($c['exp'] ?? 0) > time() + 60) return $c['token'];

    $sa = json_decode((string)file_get_contents(google_key_file()), true);
    if (empty($sa['client_email']) || empty($sa['private_key'])) throw new RuntimeException('Fichier de compte de service invalide');
    $now = time();
    $jwt = b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . b64url(json_encode([
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/webmasters.readonly',
        'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
    ]));
    if (!openssl_sign($jwt, $sig, $sa['private_key'], OPENSSL_ALGO_SHA256)) throw new RuntimeException('Signature JWT impossible');
    $res = http_json('POST', 'https://oauth2.googleapis.com/token', null,
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt . '.' . b64url($sig)]));
    file_put_contents($cacheFile, json_encode(['token' => $res['access_token'], 'exp' => $now + (int)($res['expires_in'] ?? 3600)]), LOCK_EX);
    return $res['access_token'];
}

function ga_report(array $body): array {
    $url = 'https://analyticsdata.googleapis.com/v1beta/properties/' . rawurlencode((string)cfg('ga4_property_id')) . ':runReport';
    return http_json('POST', $url, $body, ['Authorization: Bearer ' . google_token()]);
}

/** Statistiques du tableau de bord pour les N derniers jours. Un chiffre inconnu vaut null, jamais une estimation. */
function dashboard_stats(int $days): array {
    $days = in_array($days, [7, 30, 90], true) ? $days : 30;
    $relie = google_relie();
    $s = ['ga' => null, 'gsc' => null];
    $erreurs = [];
    foreach (['ga' => 'ga_stats', 'gsc' => 'gsc_stats'] as $k => $f) {
        if (!$relie[$k]) continue;
        $cacheFile = DATA_DIR . "/cache-$k-$days.json";
        $cache = is_file($cacheFile) ? json_decode((string)file_get_contents($cacheFile), true) : null;
        if (is_array($cache) && filemtime($cacheFile) > time() - 900) { $s[$k] = $cache; continue; }
        try {
            $s[$k] = $f($days);
            file_put_contents($cacheFile, json_encode($s[$k]), LOCK_EX);
        } catch (Throwable $e) {
            error_log('[DTM] Google : ' . $e->getMessage());
            $erreurs[] = ($k === 'ga' ? 'Google Analytics' : 'Search Console') . ' : ' . $e->getMessage();
        }
    }
    $out = [
        'relie'   => $relie,
        'kpis'    => ['visiteurs' => $s['ga']['visiteurs'] ?? null, 'appels' => $s['ga']['appels'] ?? null, 'devis' => devis_counts($days)],
        'daily'   => $s['ga']['daily'] ?? [],
        'sources' => $s['ga']['sources'] ?? [],
        'queries' => $s['gsc'],
    ];
    if ($erreurs) {
        // Analytics répond : seules les recherches Google manquent, les visites affichées sont bonnes
        $out['erreur'] = ($s['ga'] !== null ? 'Google Analytics est relié. Les recherches Google ne sont pas encore accessibles. ' : 'Connexion à Google impossible. ')
            . implode(' — ', $erreurs);
    }
    return $out;
}

/** Visiteurs, clics sur « Appeler » et provenance (Google Analytics 4). */
function ga_stats(int $days): array {
    // Deux périodes de même durée, aujourd'hui compris
    $cur  = ['startDate' => ($days - 1) . 'daysAgo', 'endDate' => 'today'];
    $prev = ['startDate' => (2 * $days - 1) . 'daysAgo', 'endDate' => $days . 'daysAgo'];
    $out = [];

    // Visiteurs par jour : Google ne renvoie pas les jours sans visite, on les remet à zéro
    $jours = [];
    for ($i = $days - 1; $i >= 0; $i--) $jours[date('Ymd', strtotime("-$i days"))] = 0;
    $r = ga_report(['dateRanges' => [$cur], 'dimensions' => [['name' => 'date']], 'metrics' => [['name' => 'activeUsers']]]);
    foreach ($r['rows'] ?? [] as $row) {
        $d = $row['dimensionValues'][0]['value'];
        if (isset($jours[$d])) $jours[$d] = (int)$row['metricValues'][0]['value'];
    }
    foreach ($jours as $d => $v) { $d = (string)$d; $out['daily'][] = ['date' => substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2), 'v' => $v]; }

    // Total visiteurs période / période précédente
    $r = ga_report(['dateRanges' => [$cur, $prev], 'metrics' => [['name' => 'activeUsers']]]);
    $tot = ['date_range_0' => 0, 'date_range_1' => 0];
    foreach ($r['rows'] ?? [] as $row) $tot[$row['dimensionValues'][0]['value'] ?? 'date_range_0'] = (int)$row['metricValues'][0]['value'];
    $out['visiteurs'] = ['cur' => $tot['date_range_0'], 'prev' => $tot['date_range_1']];

    // Clics sur "Appeler" (événement envoyé par le site)
    $r = ga_report(['dateRanges' => [$cur, $prev], 'dimensions' => [['name' => 'eventName']], 'metrics' => [['name' => 'eventCount']],
                    'dimensionFilter' => ['filter' => ['fieldName' => 'eventName', 'stringFilter' => ['value' => 'clic_telephone']]]]);
    $calls = ['date_range_0' => 0, 'date_range_1' => 0];
    foreach ($r['rows'] ?? [] as $row) $calls[$row['dimensionValues'][1]['value'] ?? 'date_range_0'] = (int)$row['metricValues'][0]['value'];
    $out['appels'] = ['cur' => $calls['date_range_0'], 'prev' => $calls['date_range_1']];

    // Provenance
    $r = ga_report(['dateRanges' => [$cur], 'dimensions' => [['name' => 'sessionDefaultChannelGroup']], 'metrics' => [['name' => 'activeUsers']],
                    'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]], 'limit' => 6]);
    $sources = [];
    foreach ($r['rows'] ?? [] as $row) {
        $label = GA_CHANNELS_FR[$row['dimensionValues'][0]['value']] ?? $row['dimensionValues'][0]['value'];
        $sources[$label] = ($sources[$label] ?? 0) + (int)$row['metricValues'][0]['value'];
    }
    $out['sources'] = [];
    foreach ($sources as $k => $v) $out['sources'][] = ['label' => $k, 'v' => $v];
    return $out;
}

/** Recherches Google qui amènent des visiteurs (Search Console). */
function gsc_stats(int $days): array {
    $url = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode((string)cfg('gsc_site_url')) . '/searchAnalytics/query';
    $r = http_json('POST', $url, [
        'startDate' => date('Y-m-d', strtotime('-' . ($days - 1) . ' days')), 'endDate' => date('Y-m-d'),
        'dimensions' => ['query'], 'rowLimit' => 8,
    ], ['Authorization: Bearer ' . google_token()]);
    $out = [];
    foreach ($r['rows'] ?? [] as $row) {
        $out[] = ['q' => $row['keys'][0], 'clics' => (int)$row['clicks'], 'position' => round((float)$row['position'], 1)];
    }
    return $out;
}

/** Nombre de demandes de devis reçues (base du site : chiffre exact). */
function devis_counts(int $days): array {
    $st = db()->prepare('SELECT
        SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS cur,
        SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS prev
        FROM devis');
    $a = date('c', strtotime("-$days days"));
    $b = date('c', strtotime('-' . (2 * $days) . ' days'));
    $st->execute([$a, $b, $a]);
    $r = $st->fetch() ?: [];
    return ['cur' => (int)($r['cur'] ?? 0), 'prev' => (int)($r['prev'] ?? 0)];
}

/* ---------- Réglages (super-administrateur uniquement) ---------- */
function google_key_file(): string { return (string)cfg('google_service_account') ?: DATA_DIR . '/google-service-account.json'; }

/** Réglages affichés dans l'espace admin. La clé privée n'est jamais renvoyée. */
function google_settings(): array {
    $f = google_key_file();
    $sa = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return [
        'ga_measurement_id' => (string)cfg('ga_measurement_id', ''),
        'ga4_property_id'   => (string)cfg('ga4_property_id', ''),
        'gsc_site_url'      => (string)cfg('gsc_site_url', ''),
        'compte'            => is_array($sa) ? ($sa['client_email'] ?? null) : null,
    ];
}

/** Vérifie puis enregistre. Renvoie un message d'erreur ou null. */
function google_save(array $in, ?array $up): ?string {
    $v = [];
    foreach (['ga_measurement_id', 'ga4_property_id', 'gsc_site_url'] as $k) $v[$k] = clean_line($in[$k] ?? '', 200);
    $v['ga_measurement_id'] = strtoupper($v['ga_measurement_id']);
    if ($v['ga_measurement_id'] !== '' && !preg_match('/^G-[A-Z0-9]{6,14}$/', $v['ga_measurement_id'])) return "L'identifiant de mesure doit ressembler à G-ABC123DEF4.";
    if ($v['ga4_property_id'] !== '' && !preg_match('/^\d{6,14}$/', $v['ga4_property_id'])) return "Le numéro de propriété ne contient que des chiffres (ex. 412345678), ce n'est pas le G-…";
    if ($v['gsc_site_url'] !== '' && !preg_match('~^(sc-domain:[a-z0-9.-]+\.[a-z]{2,}|https?://[a-z0-9.-]+\.[a-z]{2,}/)$~i', $v['gsc_site_url'])) return 'Adresse Search Console attendue : sc-domain:dtmultiservices.fr ou https://www.dtmultiservices.fr/';

    if ($up && ($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name']) || $up['size'] > 20000) return "Le fichier de clé n'est pas valide.";
        $sa = json_decode((string)file_get_contents($up['tmp_name']), true);
        if (!is_array($sa) || ($sa['type'] ?? '') !== 'service_account' || !is_string($sa['client_email'] ?? null)
            || !str_ends_with($sa['client_email'], '.gserviceaccount.com') || !is_string($sa['private_key'] ?? null)
            || !openssl_pkey_get_private($sa['private_key'])) return "Ce fichier n'est pas une clé de compte de service Google (fichier .json).";
        if (!photos_write(google_key_file(), (string)json_encode($sa, JSON_UNESCAPED_SLASHES))) return "Enregistrement de la clé impossible (droits d'écriture du dossier app/data).";
        @chmod(google_key_file(), 0600);
    }
    if (!photos_write(REGLAGES_JSON, (string)json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))) return "Enregistrement impossible (droits d'écriture du dossier app/data).";
    $GLOBALS['CFG'] = $v + $GLOBALS['CFG'];
    @unlink(DATA_DIR . '/google-token.json');
    foreach (glob(DATA_DIR . '/cache-*.json') ?: [] as $f) @unlink($f);
    return null;
}

/** Essaie réellement chaque service. */
function google_test(): array {
    $cle = is_file(google_key_file());
    $essai = function (string $nom, bool $regle, callable $f) use ($cle): array {
        if (!$regle) return ['nom' => $nom, 'ok' => false, 'detail' => 'Pas encore réglé'];
        if (!$cle) return ['nom' => $nom, 'ok' => false, 'detail' => 'Il manque la clé du compte de service'];
        try { $f(); return ['nom' => $nom, 'ok' => true, 'detail' => 'Connecté']; }
        catch (Throwable $e) { return ['nom' => $nom, 'ok' => false, 'detail' => $e->getMessage()]; }
    };
    return [
        ['nom' => 'Suivi des visites sur le site', 'ok' => cfg('ga_measurement_id', '') !== '', 'detail' => cfg('ga_measurement_id', '') !== '' ? 'Actif (après accord du visiteur)' : 'Pas encore réglé'],
        $essai('Google Analytics', (bool)cfg('ga4_property_id'), fn() => ga_report(['dateRanges' => [['startDate' => '1daysAgo', 'endDate' => 'today']], 'metrics' => [['name' => 'activeUsers']]])),
        $essai('Search Console', (bool)cfg('gsc_site_url'), fn() => http_json('GET', 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode((string)cfg('gsc_site_url')), null, ['Authorization: Bearer ' . google_token()])),
    ];
}
