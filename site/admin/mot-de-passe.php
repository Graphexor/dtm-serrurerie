<?php
declare(strict_types=1);
/*
 * Création ou réinitialisation du mot de passe d'un administrateur.
 * 1) L'admin saisit son e-mail -> il reçoit un lien à usage unique (valable 1 h).
 * 2) Le lien ouvre ce même fichier avec ?token=… -> il choisit son mot de passe.
 * Seules les adresses déjà déclarées comme administrateurs reçoivent un lien.
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mailer.php';
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer'); // le jeton ne fuit pas vers d'autres sites
start_session(); // avant tout affichage, pour que le cookie de session parte

$token = $_GET['token'] ?? null;
$etape = $token !== null ? 'choisir' : 'demander';
$erreur = ''; $info = '';

if ($etape === 'demander' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!check_csrf($_POST['csrf'] ?? null)) {
        $erreur = 'Session expirée, merci de réessayer.';
    } elseif (too_many('pwreset', 5, 3600)) {
        $erreur = 'Trop de demandes. Réessayez dans une heure.';
    } else {
        record_attempt('pwreset');
        $email = norm_email($_POST['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && find_admin($email)) {
            $lien = create_password_link($email, 3600);
            send_mail($email, 'Votre mot de passe – Espace artisan DTM',
                "Bonjour,\n\nPour créer ou changer le mot de passe de votre accès à l'espace artisan DTM Multiservices, ouvrez ce lien (valable 1 heure, utilisable une seule fois) :\n\n$lien\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.\n");
        }
        // Même message dans tous les cas : on ne révèle pas qui est administrateur
        $info = "Si cette adresse est bien celle d'un administrateur, un e-mail avec un lien vient d'être envoyé. Pensez à regarder dans les spams.";
    }
}

if ($etape === 'choisir') {
    $email = check_password_token($token);
    if (!$email) {
        $erreur = 'Ce lien n\'est plus valable (déjà utilisé ou expiré). Demandez-en un nouveau ci-dessous.';
        $etape = 'demander';
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (!check_csrf($_POST['csrf'] ?? null)) $erreur = 'Session expirée, merci de réessayer.';
        elseif (strlen($p1) < 10) $erreur = 'Le mot de passe doit faire au moins 10 caractères.';
        elseif ($p1 !== $p2) $erreur = 'Les deux mots de passe ne sont pas identiques.';
        else {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE email = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $email]);
            db()->prepare('DELETE FROM jetons WHERE email = ?')->execute([$email]);
            header('Location: login.php?ok=1');
            exit;
        }
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mot de passe – Espace artisan DTM</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="../assets/img/logo-dtm.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=6">
</head>
<body>
<section class="login">
  <?php if ($etape === 'choisir'): ?>
  <form class="login__card" method="post" action="mot-de-passe.php?token=<?= h($token) ?>">
    <img src="../assets/img/logo-dtm.png" alt="DTM Multiservices" width="160" height="76">
    <h1>Choisir mon mot de passe</h1>
    <p>Compte : <b><?= h($email) ?></b></p>
    <?php if ($erreur): ?><p class="login__err" role="alert"><?= h($erreur) ?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="email" name="email" value="<?= h($email) ?>" autocomplete="username" hidden>
    <label>Nouveau mot de passe (10 caractères minimum)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label>Confirmer le mot de passe<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn btn--primary" type="submit">Enregistrer</button>
  </form>
  <?php else: ?>
  <form class="login__card" method="post" action="mot-de-passe.php">
    <img src="../assets/img/logo-dtm.png" alt="DTM Multiservices" width="160" height="76">
    <h1>Mot de passe</h1>
    <p>Saisissez votre adresse e-mail d'administrateur : vous recevrez un lien pour créer ou changer votre mot de passe.</p>
    <?php if ($erreur): ?><p class="login__err" role="alert"><?= h($erreur) ?></p><?php endif; ?>
    <?php if ($info): ?><p class="login__ok" role="status"><?= h($info) ?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>E-mail<input type="email" name="email" required autocomplete="username"></label>
    <button class="btn btn--primary" type="submit">Recevoir le lien</button>
    <a class="login__link" href="login.php">← Retour à la connexion</a>
  </form>
  <?php endif; ?>
</section>
</body>
</html>
