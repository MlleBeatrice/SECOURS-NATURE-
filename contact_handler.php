<?php
// contact_handler.php
require_once 'config.php';
require_once 'send_email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Vérifier le token CSRF
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token de sécurité invalide']);
    exit;
}

// Récupérer et nettoyer les données
$name = htmlspecialchars(trim($_POST['name'] ?? ''));
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
$subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
$message = htmlspecialchars(trim($_POST['message'] ?? ''));

// Validation
$errors = [];

if (empty($name) || strlen($name) < 2) {
    $errors[] = 'Le nom est requis (minimum 2 caractères)';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email invalide';
}

if (empty($subject)) {
    $errors[] = 'Veuillez sélectionner un objet';
}

if (empty($message) || strlen($message) < 10) {
    $errors[] = 'Le message est requis (minimum 10 caractères)';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Préparer le corps de l'email
$emailBody = "
    <h2>Nouveau message de contact</h2>
    <p><strong>Nom :</strong> $name</p>
    <p><strong>Email :</strong> $email</p>
    <p><strong>Téléphone :</strong> " . ($phone ?: 'Non fourni') . "</p>
    <p><strong>Objet :</strong> $subject</p>
    <p><strong>Message :</strong></p>
    <p style='background: white; padding: 15px; border-radius: 5px;'>$message</p>
    <hr>
    <p><small>Message envoyé depuis le formulaire de contact du site web</small></p>
";

// Envoyer l'email
if (sendEmail(EMAIL_TO, "Contact: $subject - $name", $emailBody)) {
    // Enregistrer dans la base de données (optionnel)
    saveContactToDB($name, $email, $phone, $subject, $message);
    
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'envoi du message. Veuillez réessayer.'
    ]);
}

function saveContactToDB($name, $email, $phone, $subject, $message) {
    // Connexion à la base de données (à adapter selon ta configuration)
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=secours_nature', 'username', 'password');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
    } catch (PDOException $e) {
        error_log("Erreur DB: " . $e->getMessage());
    }
}
?>