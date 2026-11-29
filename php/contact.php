
<?php

header('Content-Type: application/json; charset=utf-8');

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}

// Charger PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

// Charger les identifiants Gmail
$configFile = dirname(__DIR__, 3) . '/private/gmail-config.php';

if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Configuration Gmail introuvable.'
    ]);
    exit;
}

$config = require $configFile;

// Récupérer les informations du formulaire
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

// Vérifier les informations
if (strlen($name) < 2 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($message) < 10) {

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Veuillez vérifier les informations saisies.'
    ]);
    exit;
}

// Préparer l'envoi
$mail = new PHPMailer(true);

try {
    // Configuration SMTP Gmail
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Informations du message
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($config['username'], 'Portfolio');
    $mail->addAddress($config['username']);
    $mail->addReplyTo($email, $name);

    $mail->Subject = 'Nouveau message depuis le portfolio';

    $mail->Body =
        "Nom : $name\n" .
        "Email : $email\n\n" .
        "Message :\n$message";

    $mail->send();

    echo json_encode([
        'success' => true,
        'message' => 'Message envoyé avec succès. Merci !'
    ]);

} catch (\Throwable $e) {

    error_log('Erreur PHPMailer : ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => "Impossible d'envoyer le message. Réessayez plus tard."
    ]);
}
