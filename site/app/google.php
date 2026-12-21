<?php
declare(strict_types=1);

/* =========================================================
 * Statistiques Google : GA4 (API Analytics Data) + Search Console.
 * Authentification par compte de service (JWT signé RS256), côté serveur.
 * Résultats mis en cache 1 h pour rester rapide et sous les quotas.
 * Sans configuration Google : données de démonstration, signalées comme telles.
 * ========================================================= */

const GA_CHANNELS_FR = [
    'Organic Search' => 'Recherche Google', 'Organic Maps' => 'Google Maps (fiche)',
    'Direct' => 'Accès direct', 'Organic Social' => 'Réseaux sociaux', 'Paid Social' => 'Réseaux sociaux',
    'Referral' => 'Autres sites', 'Paid Search' => 'Annonces Google', 'Email' => 'E-mail',
    'Unassigned' => 'Non attribué',
];

function google_configured(): bool {
    $f = (string)cfg('google_service_account');
    return $f !== '' && is_file($f) && (cfg('ga4_property_id') || cfg('gsc_site_url'));
}

function http_json(string $method, string $url, ?array $body, array $headers = [], ?string $rawBody = null): array {
    $payload = $rawBody ?? ($body !== null ? json_encode($body) : null);
    if ($body !== null) $headers[] = 'Content-Type: application/json';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $payload,
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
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

    $sa = json_decode((string)file_get_contents((string)cfg('google_service_account')), true);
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

/** Statistiques du tableau de bord pour les N derniers jours. */
function dashboard_stats(int $days): array {
    $days = in_array($days, [7, 30, 90], true) ? $days : 30;
    $devis = devis_counts($days);

    if (!google_configured()) return demo_stats($days, $devis);

    $cacheFile = DATA_DIR . "/cache-stats-$days.json";
    if (is_file($cacheFile) && filemtime($cacheFile) > time() - 3600) {
        $s = json_decode((string)file_get_contents($cacheFile), true);
    } else {
        try {
            $s = live_stats($days);
            file_put_contents($cacheFile, json_encode($s), LOCK_EX);
        } catch (Throwable $e) {
            error_log('[DTM] Google : ' . $e->getMessage());
            $s = demo_stats($days, $devis);
            $s['erreur'] = 'Connexion à Google impossible : ' . $e->getMessage() . ' — données de démonstration affichées.';
            return $s;
        }
    }
    $s['kpis']['devis'] = $devis;
    $s['demo'] = false;
    return $s;
}

function live_stats(int $days): array {
    $cur  = ['startDate' => $days . 'daysAgo', 'endDate' => 'today'];
    $prev = ['startDate' => (2 * $days) . 'daysAgo', 'endDate' => ($days + 1) . 'daysAgo'];
    $out = ['kpis' => [], 'daily' => [], 'sources' => [], 'queries' => [], 'queries_source' => null];

    if (cfg('ga4_property_id')) {
        // Visiteurs par jour
        $r = ga_report(['dateRanges' => [$cur], 'dimensions' => [['name' => 'date']], 'metrics' => [['name' => 'activeUsers']],
                        'orderBys' => [['dimension' => ['dimensionName' => 'date']]], 'keepEmptyRows' => true]);
        foreach ($r['rows'] ?? [] as $row) {
            $d = $row['dimensionValues'][0]['value'];
            $out['daily'][] = ['date' => substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2), 'v' => (int)$row['metricValues'][0]['value']];
        }
        // Total visiteurs période / période précédente
        $r = ga_report(['dateRanges' => [$cur, $prev], 'metrics' => [['name' => 'activeUsers']]]);
        $tot = ['date_range_0' => 0, 'date_range_1' => 0];
        foreach ($r['rows'] ?? [] as $row) $tot[$row['dimensionValues'][0]['value'] ?? 'date_range_0'] = (int)$row['metricValues'][0]['value'];
        $out['kpis']['visiteurs'] = ['cur' => $tot['date_range_0'], 'prev' => $tot['date_range_1']];
        // Clics sur "Appeler" (événement envoyé par le site)
        $r = ga_report(['dateRanges' => [$cur, $prev], 'dimensions' => [['name' => 'eventName']], 'metrics' => [['name' => 'eventCount']],
                        'dimensionFilter' => ['filter' => ['fieldName' => 'eventName', 'stringFilter' => ['value' => 'clic_telephone']]]]);
        $calls = ['date_range_0' => 0, 'date_range_1' => 0];
        foreach ($r['rows'] ?? [] as $row) $calls[$row['dimensionValues'][1]['value'] ?? 'date_range_0'] = (int)$row['metricValues'][0]['value'];
        $out['kpis']['appels'] = ['cur' => $calls['date_range_0'], 'prev' => $calls['date_range_1']];
        // Provenance
        $r = ga_report(['dateRanges' => [$cur], 'dimensions' => [['name' => 'sessionDefaultChannelGroup']], 'metrics' => [['name' => 'activeUsers']],
                        'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]], 'limit' => 6]);
        $sources = [];
        foreach ($r['rows'] ?? [] as $row) {
            $label = GA_CHANNELS_FR[$row['dimensionValues'][0]['value']] ?? $row['dimensionValues'][0]['value'];
            $sources[$label] = ($sources[$label] ?? 0) + (int)$row['metricValues'][0]['value'];
        }
        foreach ($sources as $k => $v) $out['sources'][] = ['label' => $k, 'v' => $v];
    }

    if (cfg('gsc_site_url')) {
        $url = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode((string)cfg('gsc_site_url')) . '/searchAnalytics/query';
        $r = http_json('POST', $url, [
            'startDate' => date('Y-m-d', strtotime("-$days days")), 'endDate' => date('Y-m-d'),
            'dimensions' => ['query'], 'rowLimit' => 8,
        ], ['Authorization: Bearer ' . google_token()]);
        foreach ($r['rows'] ?? [] as $row) {
            $out['queries'][] = ['q' => $row['keys'][0], 'clics' => (int)$row['clicks'], 'position' => round((float)$row['position'], 1)];
        }
        $out['queries_source'] = 'Search Console';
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

/** Données fictives tant que Google n'est pas branché (signalées "demo"). */
function demo_stats(int $days, array $devis): array {
    mt_srand(42);
    $all = [];
    for ($i = 179; $i >= 0; $i--) {
        $t = strtotime("-$i days");
        $wk = in_array((int)date('w', $t), [0, 6], true) ? 1.18 : 1;
        $all[] = ['date' => date('Y-m-d', $t), 'v' => (int)round((38 + (180 - $i) * 0.32) * $wk * (0.78 + mt_rand() / mt_getrandmax() * 0.44))];
    }
    $cur = array_slice($all, -$days);
    $prev = array_slice($all, -2 * $days, $days);
    $v = array_sum(array_column($cur, 'v'));
    $pv = array_sum(array_column($prev, 'v'));
    $k = $days / 30;
    return [
        'demo' => true,
        'kpis' => [
            'visiteurs' => ['cur' => $v, 'prev' => $pv],
            'appels' => ['cur' => (int)round($v * 0.071), 'prev' => (int)round($pv * 0.064)],
            'devis' => $devis,
        ],
        'daily' => $cur,
        'sources' => array_map(fn($s) => ['label' => $s[0], 'v' => (int)round($v * $s[1])],
            [['Recherche Google', .52], ['Google Maps (fiche)', .24], ['Accès direct', .14], ['Réseaux sociaux', .06], ['Autres sites', .04]]),
        'queries' => array_map(fn($q) => ['q' => $q[0], 'clics' => max(1, (int)round($q[1] * $k)), 'position' => $q[2]],
            [['serrurier aubervilliers', 64, 2.1], ['serrurier 93', 31, 4.8], ['ouverture porte aubervilliers', 22, 1.6],
             ['serrurier saint denis', 18, 6.3], ['changement serrure aubervilliers', 12, 2.9], ['vitrier aubervilliers', 9, 3.4]]),
        'queries_source' => 'Search Console',
    ];
}
