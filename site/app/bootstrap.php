<?php
declare(strict_types=1);

/* =========================================================
 * Socle commun : configuration, base de données, session,
 * protection CSRF, limitation des tentatives, réponses JSON.
 * ========================================================= */

const APP_DIR  = __DIR__;
const DATA_DIR = __DIR__ . '/data';

if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(500);
    exit('Configuration manquante : copier app/config.example.php en app/config.php.');
}
$GLOBALS['CFG'] = require APP_DIR . '/config.php';

// Réglages Google saisis par le super-administrateur dans l'espace admin (prioritaires sur config.php)
const REGLAGES_JSON = DATA_DIR . '/reglages.json';
if (is_file(REGLAGES_JSON)) {
    $r = json_decode((string)file_get_contents(REGLAGES_JSON), true);
    if (is_array($r)) $GLOBALS['CFG'] = array_intersect_key($r, array_flip(['ga_measurement_id', 'ga4_property_id', 'gsc_site_url'])) + $GLOBALS['CFG'];
}

// Domaine définitif : dès qu'il est branché, les liens envoyés par e-mail l'utilisent (sinon site_url de config.php)
const DOMAINE = 'dtmultiservices.fr';
if (in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), [DOMAINE, 'www.' . DOMAINE], true)) {
    $GLOBALS['CFG']['site_url'] = 'https://www.' . DOMAINE;
}

function cfg(string $key, $default = null) { return $GLOBALS['CFG'][$key] ?? $default; }

if (!is_dir(DATA_DIR)) { mkdir(DATA_DIR, 0750, true); }

date_default_timezone_set('Europe/Paris');
ini_set('display_errors', '0');
error_reporting(E_ALL);

/* ---------- Base de données ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = cfg('db_dsn') ?: 'sqlite:' . DATA_DIR . '/dtm.sqlite';
    $pdo = new PDO($dsn, cfg('db_user') ?: null, cfg('db_pass') ?: null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $isSqlite = str_starts_with($dsn, 'sqlite:');
    if ($isSqlite) { $pdo->exec('PRAGMA journal_mode = WAL'); }
    // Schéma volontairement simple : compatible SQLite et MySQL.
    $pdo->exec('CREATE TABLE IF NOT EXISTS devis (
        id VARCHAR(32) PRIMARY KEY,
        created_at VARCHAR(25) NOT NULL,
        nom VARCHAR(120) NOT NULL,
        tel VARCHAR(40) NOT NULL,
        email VARCHAR(190),
        ville VARCHAR(120) NOT NULL,
        service VARCHAR(120) NOT NULL,
        delai VARCHAR(40),
        message TEXT,
        statut VARCHAR(20) NOT NULL,
        reponse_montant VARCHAR(20),
        reponse_date VARCHAR(20),
        reponse_message TEXT,
        reponse_at VARCHAR(25)
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS tentatives (
        cle VARCHAR(80) NOT NULL,
        at INTEGER NOT NULL
    )');
    // Administrateurs : le super-administrateur (config) + ceux qu'il ajoute
    $pdo->exec('CREATE TABLE IF NOT EXISTS admins (
        email VARCHAR(190) PRIMARY KEY,
        password_hash VARCHAR(255),
        created_at VARCHAR(25) NOT NULL,
        added_by VARCHAR(190)
    )');
    // Liens à usage unique pour créer / réinitialiser un mot de passe (seule l'empreinte est stockée)
    $pdo->exec('CREATE TABLE IF NOT EXISTS jetons (
        token_hash VARCHAR(64) PRIMARY KEY,
        email VARCHAR(190) NOT NULL,
        expires_at INTEGER NOT NULL
    )');
    $sup = super_admin_email();
    if ($sup !== '') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = ?');
        $st->execute([$sup]);
        if (!(int)$st->fetchColumn()) {
            $pdo->prepare('INSERT INTO admins (email, password_hash, created_at, added_by) VALUES (?, NULL, ?, NULL)')
                ->execute([$sup, date('c')]);
        }
    }
    return $pdo;
}

/* ---------- Administrateurs ---------- */
function norm_email(?string $e): string { return strtolower(trim((string)$e)); }
function super_admin_email(): string { return norm_email(cfg('super_admin_email', '')); }
function find_admin(string $email): ?array {
    $st = db()->prepare('SELECT * FROM admins WHERE email = ?');
    $st->execute([norm_email($email)]);
    return $st->fetch() ?: null;
}
/** Crée un lien à usage unique (création ou réinitialisation du mot de passe). */
function create_password_link(string $email, int $validSec): string {
    $token = bin2hex(random_bytes(32));
    $pdo = db();
    $pdo->prepare('DELETE FROM jetons WHERE email = ? OR expires_at < ?')->execute([norm_email($email), time()]);
    $pdo->prepare('INSERT INTO jetons (token_hash, email, expires_at) VALUES (?, ?, ?)')
        ->execute([hash('sha256', $token), norm_email($email), time() + $validSec]);
    return rtrim((string)cfg('site_url'), '/') . '/admin/mot-de-passe.php?token=' . $token;
}
/** Retourne l'e-mail associé à un lien valide, sinon null. */
function check_password_token(?string $token): ?string {
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $st = db()->prepare('SELECT email FROM jetons WHERE token_hash = ? AND expires_at > ?');
    $st->execute([hash('sha256', $token), time()]);
    $email = $st->fetchColumn();
    return ($email && find_admin($email)) ? $email : null;
}

/* ---------- Limitation des tentatives (anti-spam, anti-force brute) ---------- */
function client_key(string $kind): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    return $kind . ':' . substr(hash('sha256', $ip . '|' . APP_DIR), 0, 32); // IP jamais stockée en clair
}
function too_many(string $kind, int $max, int $windowSec): bool {
    $pdo = db();
    $pdo->prepare('DELETE FROM tentatives WHERE at < ?')->execute([time() - 86400]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM tentatives WHERE cle = ? AND at > ?');
    $st->execute([client_key($kind), time() - $windowSec]);
    return (int)$st->fetchColumn() >= $max;
}
function record_attempt(string $kind): void {
    db()->prepare('INSERT INTO tentatives (cle, at) VALUES (?, ?)')->execute([client_key($kind), time()]);
}
function clear_attempts(string $kind): void {
    db()->prepare('DELETE FROM tentatives WHERE cle = ?')->execute([client_key($kind)]);
}

/* ---------- Session et authentification ---------- */
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('dtm_admin');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => is_https(),
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    // Déconnexion automatique après 8 h d'inactivité
    if (!empty($_SESSION['last']) && time() - $_SESSION['last'] > 8 * 3600) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last'] = time();
}
/** Connecté ET toujours administrateur (un admin retiré perd l'accès immédiatement). */
function is_logged_in(): bool {
    start_session();
    if (empty($_SESSION['admin'])) return false;
    if (!find_admin((string)$_SESSION['admin'])) { $_SESSION = []; return false; }
    return true;
}
function current_admin(): string { return (string)($_SESSION['admin'] ?? ''); }
function is_super_admin(): bool { return current_admin() !== '' && current_admin() === super_admin_email(); }
function login_as(string $email): void {
    start_session();
    session_regenerate_id(true);
    $_SESSION['admin'] = norm_email($email);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['last'] = time();
}
function require_login_page(): void {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}
function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(?string $token): bool {
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/* ---------- Utilitaires ---------- */
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/** Garantit une chaîne UTF-8 valide (octets invalides retirés). */
function utf8($v): string {
    $v = (string)$v;
    if (preg_match('//u', $v)) return $v;
    if (function_exists('mb_scrub')) return mb_scrub($v, 'UTF-8');
    return (string)@iconv('UTF-8', 'UTF-8//IGNORE', $v);
}
/** Texte sur une ligne, sans caractères de contrôle, longueur limitée. */
function clean_line($v, int $max): string {
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', utf8($v)) ?? '';
    $v = trim($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}
/** Texte multiligne (garde les retours à la ligne). */
function clean_text($v, int $max): string {
    $v = str_replace("\r\n", "\n", utf8($v));
    $v = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $v) ?? '';
    $v = trim($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}
function now_iso(): string { return date('c'); }
