<?php
declare(strict_types=1);
/* API du tableau de bord : réservée à l'artisan connecté. */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mailer.php';
require __DIR__ . '/../app/google.php';

if (!is_logged_in()) json_out(['ok' => false, 'erreur' => 'Non connecté'], 401);

$action = $_GET['action'] ?? '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($isPost && !check_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'erreur' => 'Jeton de sécurité invalide, rechargez la page.'], 403);

$STATUTS = ['nouveau', 'repondu', 'accepte', 'refuse'];

switch ($action) {

    case 'stats':
        json_out(['ok' => true] + dashboard_stats((int)($_GET['range'] ?? 30)));

    case 'devis':
        $rows = db()->query('SELECT * FROM devis ORDER BY created_at DESC LIMIT 500')->fetchAll();
        json_out(['ok' => true, 'devis' => $rows]);

    case 'statut':
        if (!$isPost) json_out(['ok' => false], 405);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (!in_array($in['statut'] ?? '', $STATUTS, true)) json_out(['ok' => false, 'erreur' => 'Statut inconnu'], 422);
        db()->prepare('UPDATE devis SET statut = ? WHERE id = ?')->execute([$in['statut'], (string)($in['id'] ?? '')]);
        json_out(['ok' => true]);

    case 'repondre':
        if (!$isPost) json_out(['ok' => false], 405);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $st = db()->prepare('SELECT * FROM devis WHERE id = ?');
        $st->execute([(string)($in['id'] ?? '')]);
        $d = $st->fetch();
        if (!$d) json_out(['ok' => false, 'erreur' => 'Devis introuvable'], 404);

        $to      = clean_line($in['to'] ?? '', 190);
        $montant = preg_replace('/[^0-9,.]/', '', (string)($in['montant'] ?? ''));
        $date    = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['date'] ?? '')) ? $in['date'] : '';
        $message = clean_text($in['message'] ?? '', 5000);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'erreur' => "Adresse e-mail du client invalide. Sans e-mail, appelez le client."], 422);
        if ($message === '') json_out(['ok' => false, 'erreur' => 'Le message est vide.'], 422);

        $body = $message . "\n\n";
        if ($montant !== '' || $date !== '') {
            $body .= "----------------------------------------\nDEVIS {$d['id']}\nIntervention : {$d['service']} – {$d['ville']}\n";
            if ($montant !== '') $body .= "Montant : $montant € TTC\n";
            if ($date !== '') $body .= 'Date proposée : ' . date('d/m/Y', strtotime($date)) . "\n";
            $body .= "----------------------------------------\n\n";
        }
        $body .= "DTM Multiservices – Serrurier à Aubervilliers\n07 78 93 98 45 – " . cfg('notify_email') . "\n";

        $sent = send_mail($to, "Votre devis DTM Multiservices – {$d['service']}", $body, (string)cfg('notify_email'));
        if (!$sent) json_out(['ok' => false, 'erreur' => "L'e-mail n'a pas pu partir. Vérifiez la configuration SMTP (app/config.php)."], 502);

        db()->prepare('UPDATE devis SET statut = ?, reponse_montant = ?, reponse_date = ?, reponse_message = ?, reponse_at = ?, email = ? WHERE id = ?')
            ->execute(['repondu', $montant, $date, $message, now_iso(), $to, $d['id']]);
        json_out(['ok' => true]);

    case 'supprimer':
        if (!$isPost) json_out(['ok' => false], 405);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        db()->prepare('DELETE FROM devis WHERE id = ?')->execute([(string)($in['id'] ?? '')]);
        json_out(['ok' => true]);

    /* ----- Administrateurs (réservé au super-administrateur) ----- */
    case 'moi':
        json_out(['ok' => true, 'email' => current_admin(), 'super' => is_super_admin()]);

    case 'admins':
        if (!is_super_admin()) json_out(['ok' => false, 'erreur' => 'Réservé au super-administrateur'], 403);
        $rows = db()->query('SELECT email, created_at, added_by, CASE WHEN password_hash IS NULL THEN 0 ELSE 1 END AS actif FROM admins ORDER BY created_at')->fetchAll();
        foreach ($rows as &$r) { $r['super'] = $r['email'] === super_admin_email(); $r['actif'] = (bool)$r['actif']; }
        json_out(['ok' => true, 'admins' => $rows]);

    case 'admin_ajouter':
        if (!$isPost) json_out(['ok' => false], 405);
        if (!is_super_admin()) json_out(['ok' => false, 'erreur' => 'Réservé au super-administrateur'], 403);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $email = norm_email(clean_line($in['email'] ?? '', 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'erreur' => 'Adresse e-mail invalide'], 422);
        if (find_admin($email)) json_out(['ok' => false, 'erreur' => 'Cette adresse est déjà administrateur'], 409);
        db()->prepare('INSERT INTO admins (email, password_hash, created_at, added_by) VALUES (?, NULL, ?, ?)')
            ->execute([$email, now_iso(), current_admin()]);
        // Invitation : lien pour créer son mot de passe (valable 72 h)
        $lien = create_password_link($email, 72 * 3600);
        $sent = send_mail($email, 'Invitation – Espace artisan DTM Multiservices',
            "Bonjour,\n\n" . current_admin() . " vous a donné accès à l'espace artisan du site DTM Multiservices (demandes de devis et statistiques).\n\n"
            . "Pour créer votre mot de passe, ouvrez ce lien (valable 72 heures, utilisable une seule fois) :\n\n$lien\n\n"
            . "Si le lien a expiré, utilisez « Créer ou réinitialiser mon mot de passe » sur la page de connexion :\n"
            . rtrim((string)cfg('site_url'), '/') . "/admin/login.php\n");
        json_out(['ok' => true, 'invitation' => $sent]);

    case 'admin_retirer':
        if (!$isPost) json_out(['ok' => false], 405);
        if (!is_super_admin()) json_out(['ok' => false, 'erreur' => 'Réservé au super-administrateur'], 403);
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $email = norm_email($in['email'] ?? '');
        if ($email === super_admin_email()) json_out(['ok' => false, 'erreur' => 'Le super-administrateur ne peut pas être retiré'], 422);
        db()->prepare('DELETE FROM admins WHERE email = ?')->execute([$email]);
        db()->prepare('DELETE FROM jetons WHERE email = ?')->execute([$email]);
        json_out(['ok' => true]);

    default:
        json_out(['ok' => false, 'erreur' => 'Action inconnue'], 404);
}
