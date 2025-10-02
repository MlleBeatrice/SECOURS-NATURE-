<?php
// newsletter_handler.php
require_once 'config.php';
require_once 'send_email.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email invalide']);
    exit;
}

// Vérifier si l'email existe déjà
try {
    $pdo = new PDO('mysql:host=localhost;dbname=secours_nature', 'username', 'password');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("SELECT id FROM newsletter WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cet email est déjà inscrit à notre newsletter.'
        ]);
        exit;
    }
    
    // Générer un token de confirmation
    $token = bin2hex(random_bytes(32));
    
    // Insérer dans la base de données
    $stmt = $pdo->prepare("INSERT INTO newsletter (email, token, status, created_at) VALUES (?, ?, 'pending', NOW())");
    $stmt->execute([$email, $token]);
    
    // Envoyer l'email de confirmation
    $confirmLink = SITE_URL . "/confirm_newsletter.php?token=$token";
    $emailBody = "
        <h2>Confirmez votre inscription</h2>
        <p>Merci de votre intérêt pour SECOURS NATURE ONG !</p>
        <p>Pour finaliser votre inscription à notre newsletter, veuillez cliquer sur le bouton ci-dessous :</p>
        <p style='text-align: center;'>
            <a href='$confirmLink' class='button'>Confirmer mon inscription</a>
        </p>
        <p><small>Si vous n'avez pas demandé cette inscription, ignorez ce message.</small></p>
    ";
    
    if (sendEmail($email, "Confirmation d'inscription - Newsletter SECOURS NATURE", $emailBody)) {
        echo json_encode([
            'success' => true,
            'message' => 'Un email de confirmation vous a été envoyé. Veuillez vérifier votre boîte de réception.'
        ]);
    } else {
        throw new Exception("Erreur d'envoi d'email");
    }
    
} catch (Exception $e) {
    error_log("Erreur newsletter: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
    ]);
}
?>