<?php
/**
 * Configuration du site DTM.
 * Copier ce fichier en "config.php" (même dossier) puis remplir les valeurs.
 * config.php ne doit jamais être partagé : il contient les mots de passe.
 */
return [
    // Adresse publique du site, sans "/" final
    'site_url' => 'https://www.dtmultiservices.fr',

    // --- Accès à l'espace artisan ---
    // Super-administrateur : le SEUL qui peut ajouter ou retirer des administrateurs,
    // et le SEUL qui voit et règle Google Analytics, Search Console et les clés d'API.
    // Il crée son mot de passe lui-même via « Créer ou réinitialiser mon mot de passe » (lien reçu par e-mail).
    'super_admin_email' => '',

    // --- Base de données ---
    // Par défaut : SQLite (un simple fichier, rien à installer).
    // Pour MySQL : 'mysql:host=localhost;dbname=NOM_BASE;charset=utf8mb4'
    'db_dsn'  => '',            // vide = SQLite dans app/data/dtm.sqlite
    'db_user' => '',
    'db_pass' => '',

    // --- E-mails ---
    // 'send' = envoi réel ; 'log' = test, les e-mails sont écrits dans app/data/mails.log
    'mail_mode' => 'send',
    // Destinataire des nouvelles demandes de devis
    'notify_email' => 'depannetoutmultiservices@gmail.com',
    'from_email'   => 'contact@dtmultiservices.fr',   // adresse d'envoi (idéalement sur le domaine du site)
    'from_name'    => 'DTM Multiservices',
    // SMTP : laisser 'smtp_host' vide pour utiliser la fonction mail() de l'hébergeur.
    // Gmail : smtp.gmail.com, port 465, utilisateur = adresse Gmail, mot de passe = "mot de passe d'application".
    'smtp_host'   => '',
    'smtp_port'   => 465,          // 465 = SSL, 587 = STARTTLS
    'smtp_user'   => '',
    'smtp_pass'   => '',

    // --- Google Analytics 4 et Search Console ---
    // Le plus simple : laisser vide ici et tout régler dans l'espace admin, page « Google et API ».
    // Identifiant de mesure du site (G-XXXXXXXXXX)
    'ga_measurement_id' => '',
    // Identifiant de la propriété GA4 (nombre, ex. 412345678) — PAS le "G-XXXX"
    'ga4_property_id' => '',
    // URL de la propriété Search Console, ex. 'https://www.dtmultiservices.fr/' ou 'sc-domain:dtmultiservices.fr'
    'gsc_site_url' => '',
    // Chemin du fichier JSON du compte de service Google (à placer dans app/data/)
    'google_service_account' => __DIR__ . '/data/google-service-account.json',
];
