<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');

if (is_logged_in()) { header('Location: ./'); exit; }

$erreur = '';
$info = isset($_GET['ok']) ? 'Mot de passe enregistré. Vous pouvez vous connecter.' : '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $erreur = 'Session expirée, merci de réessayer.';
    } elseif (too_many('login', 5, 900)) {
        $erreur = 'Trop de tentatives. Réessayez dans 15 minutes.';
    } else {
        $email = norm_email($_POST['email'] ?? '');
        $admin = find_admin($email);
        // Hash factice si le compte n'existe pas : même temps de réponse, aucune info divulguée
        $hash = $admin['password_hash'] ?? '$2y$10$KluT2KmF8j0bX4HuO6rlSusqe88cxseToONir9gmtRNTYEV9O62.y';
        $ok = password_verify((string)($_POST['password'] ?? ''), $hash);
        if ($ok && $admin && $admin['password_hash']) {
            clear_attempts('login');
            login_as($email);
            header('Location: ./');
            exit;
        }
        record_attempt('login');
        usleep(400000);
        $erreur = "E-mail ou mot de passe incorrect. Premier accès ? Créez votre mot de passe avec le lien ci-dessous.";
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion – Espace artisan DTM</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="../assets/img/logo-dtm.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=8">
</head>
<body>
<section class="login">
  <form class="login__card" method="post" action="login.php">
    <img src="../assets/img/logo-dtm.png" alt="DTM Multiservices" width="160" height="76">
    <h1>Espace artisan</h1>
    <p>Suivez vos visites, vos appels et répondez à vos demandes de devis.</p>
    <?php if ($erreur): ?><p class="login__err" role="alert"><?= h($erreur) ?></p><?php endif; ?>
    <?php if ($info): ?><p class="login__ok" role="status"><?= h($info) ?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>E-mail<input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn--primary" type="submit">Se connecter</button>
    <a class="login__link" href="mot-de-passe.php">Créer ou réinitialiser mon mot de passe</a>
  </form>
</section>
</body>
</html>
