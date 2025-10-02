<?php
// config.php
// Configuration email
define('SMTP_HOST', 'smtp.gmail.com'); // Si tu utilises Gmail
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'secoursnatureong@gmail.com');
define('SMTP_PASSWORD', 'ton_mot_de_passe_application'); // Utilise un mot de passe d'application
define('EMAIL_FROM', 'secoursnatureong@gmail.com');
define('EMAIL_FROM_NAME', 'SECOURS NATURE ONG');
define('EMAIL_TO', 'secoursnatureong@gmail.com');

// Configuration WhatsApp
define('WHATSAPP_NUMBER', '229675357190'); // Format international sans + ni espaces

// Configuration site
define('SITE_URL', 'https://tonsite.com');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Création du dossier uploads s'il n'existe pas
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Sécurité
session_start();

// Protection CSRF
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>