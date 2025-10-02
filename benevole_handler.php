<?php
// benevole_handler.php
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

// Récupérer les données
$name = htmlspecialchars(trim($_POST['name'] ?? ''));
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
$expertise = htmlspecialchars(trim($_POST['expertise'] ?? ''));
$availability = htmlspecialchars(trim($_POST['availability'] ?? ''));
$motivation = htmlspecialchars(trim($_POST['motivation'] ?? ''));

// Validation
$errors = [];

if (empty($name)) $errors[] = 'Le nom est requis';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide';
if (empty($phone)) $errors[] = 'Le téléphone est requis';
if (empty($expertise)) $errors[] = 'Le domaine d\'expertise est requis';
if (empty($availability)) $errors[] = 'La disponibilité est requise';
if (empty($motivation) || strlen($motivation) < 50) $errors[] = 'La motivation est requise (minimum 50 caractères)';

// Traitement du CV (fichier uploadé)
$cvPath = '';
if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
    $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $fileType = $_FILES['cv']['type'];
    $fileSize = $_FILES['cv']['size'];
    
    if (!in_array($fileType, $allowedTypes)) {
        $errors[] = 'Format de CV non accepté (PDF ou Word uniquement)';
    } elseif ($fileSize > 5000000) { // 5MB max
        $errors[] = 'Le CV ne doit pas dépasser 5MB';
    } else {
        $fileName = uniqid() . '_' . basename($_FILES['cv']['name']);
        $cvPath = UPLOAD_DIR . $fileName;
        
        if (!move_uploaded_file($_FILES['cv']['tmp_name'], $cvPath)) {
            $errors[] = 'Erreur lors du téléchargement du CV';
        }
    }
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Préparer l'email
$emailBody = "
    <h2>Nouvelle candidature bénévole</h2>
    <p><strong>Nom complet :</strong> $name</p>
    <p><strong>Email :</strong> $email</p>
    <p><strong>Téléphone :</strong> $phone</p>
    <p><strong>Domaine d'expertise :</strong> $expertise</p>
    <p><strong>Disponibilité :</strong> $availability</p>
    <p><strong>Motivation :</strong></p>
    <p style='background: white; padding: 15px; border-radius: 5px;'>$motivation</p>
    " . ($cvPath ? "<p><strong>CV joint :</strong> $fileName</p>" : "") . "
    <hr>
    <p><a href='" . SITE_URL . "/admin/candidatures.php' class='button'>Voir toutes les candidatures</a></p>
";

// Envoyer l'email
if (sendEmail(EMAIL_TO, "Candidature bénévole - $name", $emailBody)) {
    // Enregistrer dans la base de données
    saveCandidatureToDB($name, $email, $phone, $expertise, $availability, $motivation, $cvPath);
    
    // Email de confirmation au candidat
    $confirmBody = "
        <h2>Merci pour votre candidature !</h2>
        <p>Bonjour <strong>$name</strong>,</p>
        <p>Nous avons bien reçu votre candidature pour devenir bénévole au sein de SECOURS NATURE ONG.</p>
        <p>Notre équipe examinera votre dossier et vous contactera dans les <strong>7 jours ouvrables</strong>.</p>
        <p><strong>Rappel de vos informations :</strong></p>
        <ul>
            <li>Domaine : $expertise</li>
            <li>Disponibilité : $availability</li>
        </ul>
        <p>En attendant, n'hésitez pas à nous suivre sur nos réseaux sociaux !</p>
        <p>Cordialement,<br>L'équipe SECOURS NATURE ONG</p>
    ";
    
    sendEmail($email, "Confirmation de candidature - SECOURS NATURE ONG", $confirmBody);
    
    echo json_encode([
        'success' => true,
        'message' => 'Votre candidature a été envoyée avec succès ! Nous vous contacterons bientôt.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'envoi. Veuillez réessayer.'
    ]);
}

function saveCandidatureToDB($name, $email, $phone, $expertise, $availability, $motivation, $cvPath) {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=secours_nature', 'username', 'password');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("INSERT INTO candidatures (name, email, phone, expertise, availability, motivation, cv_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->execute([$name, $email, $phone, $expertise, $availability, $motivation, $cvPath]);
    } catch (PDOException $e) {
        error_log("Erreur DB: " . $e->getMessage());
    }
}
?>