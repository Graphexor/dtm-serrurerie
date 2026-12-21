<?php
declare(strict_types=1);
/* Réception d'une demande de devis envoyée depuis le formulaire du site. */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/mailer.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['ok' => false, 'erreur' => 'Méthode non autorisée'], 405);

$in = $_POST;

// Anti-robots : champ piège invisible + délai minimal de remplissage
if (!empty($in['site_web'])) json_out(['ok' => true]); // on fait semblant d'accepter
$t = (int)($in['t'] ?? 0);
if ($t <= 0 || (int)(microtime(true) * 1000) - $t < 3000) json_out(['ok' => false, 'erreur' => 'Merci de réessayer dans quelques secondes.'], 429);

// Anti-spam : 5 demandes par heure et par visiteur
if (too_many('devis', 5, 3600)) json_out(['ok' => false, 'erreur' => 'Trop de demandes envoyées. Appelez-nous directement au 07 78 93 98 45.'], 429);

$SERVICES = ['Ouverture de porte', 'Changement de serrure / cylindre', 'Pose de verrou / serrure multipoints',
    'Remplacement de porte', 'Vitrerie / vitrine', 'Ferme-porte (groom)', 'Boîte aux lettres / cave', 'Autre'];
$DELAIS = ['Urgent', 'Cette semaine', 'Pas pressé'];

$d = [
    'nom'     => clean_line($in['nom'] ?? '', 120),
    'tel'     => clean_line($in['tel'] ?? '', 40),
    'email'   => clean_line($in['email'] ?? '', 190),
    'ville'   => clean_line($in['ville'] ?? '', 120),
    'service' => clean_line($in['service'] ?? '', 120),
    'delai'   => clean_line($in['delai'] ?? '', 40),
    'message' => clean_text($in['message'] ?? '', 3000),
];

$err = [];
if ($d['nom'] === '') $err['nom'] = 'Indiquez votre nom';
if (!preg_match('/^[0-9 +().-]{10,20}$/', $d['tel'])) $err['tel'] = 'Numéro de téléphone invalide';
if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Adresse e-mail invalide';
if ($d['ville'] === '') $err['ville'] = 'Indiquez votre ville';
if (!in_array($d['service'], $SERVICES, true)) $err['service'] = "Choisissez un type d'intervention";
if (!in_array($d['delai'], $DELAIS, true)) $d['delai'] = 'Urgent';
if (empty($in['rgpd'])) $err['rgpd'] = 'Merci d\'accepter le traitement de vos données';
if ($err) json_out(['ok' => false, 'erreur' => 'Certains champs sont à corriger.', 'champs' => $err], 422);

record_attempt('devis');
$id = 'D-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
db()->prepare('INSERT INTO devis (id, created_at, nom, tel, email, ville, service, delai, message, statut)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$id, now_iso(), $d['nom'], $d['tel'], $d['email'], $d['ville'], $d['service'], $d['delai'], $d['message'], 'nouveau']);

// Alerte immédiate à l'artisan
$body = "Nouvelle demande de devis sur le site\n\n"
      . "Nom : {$d['nom']}\nTéléphone : {$d['tel']}\nE-mail : " . ($d['email'] ?: '—') . "\n"
      . "Ville : {$d['ville']}\nIntervention : {$d['service']}\nDélai : {$d['delai']}\n\n"
      . "Message :\n" . ($d['message'] ?: '—') . "\n\n"
      . "Répondre depuis l'espace artisan : " . rtrim((string)cfg('site_url'), '/') . "/admin/\n";
send_mail((string)cfg('notify_email'), ($d['delai'] === 'Urgent' ? '[URGENT] ' : '') . "Devis : {$d['service']} – {$d['ville']}", $body, $d['email'] ?: null);

json_out(['ok' => true, 'id' => $id]);
