<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// --- CONFIGURATION (utiliser variables d'environnement pour la sécurité) ---
$admin_email = getenv('ADMIN_EMAIL') ?: 'bradymickael400@gmail.com';
$site_name   = getenv('SITE_NAME') ?: 'Apex Website';

$smtp_host = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
$smtp_user = getenv('SMTP_USER') ?: 'bradymickael400@gmail.com';
$smtp_pass = getenv('SMTP_PASS') ?: ''; // NE PAS laisser en clair dans le dépôt
$smtp_port = getenv('SMTP_PORT') ?: 587;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = new PHPMailer(true);

    try {
        // Récupération et nettoyage des données
        $userName    = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING) ?: '');
        $userSurname = trim(filter_input(INPUT_POST, 'surname', FILTER_SANITIZE_STRING) ?: '');
        $userEmail   = trim(filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) ?: '');
        $userMessage = trim(filter_input(INPUT_POST, 'message', FILTER_UNSAFE_RAW) ?: '');

        if (!$userEmail || $userMessage === '' || $userName === '') {
            throw new Exception('Veuillez fournir un nom, un email valide et un message.');
        }

        // Assainissement pour inclusion HTML et textuel
        $safeName       = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
        $safeSurname    = htmlspecialchars($userSurname, ENT_QUOTES, 'UTF-8');
        $safeEmail      = htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8');
        $safeMessageHtml= nl2br(htmlspecialchars($userMessage, ENT_QUOTES, 'UTF-8'));
        $safeMessageTxt = strip_tags($userMessage);

        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = $smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_user;
        $mail->Password   = $smtp_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)$smtp_port;
        $mail->CharSet    = 'UTF-8';
        $mail->SMTPDebug  = 0;

        // Destinataires & headers
        $mail->setFrom($smtp_user, $site_name);
        $mail->addAddress($admin_email);
        $mail->addReplyTo($safeEmail, $safeName . ($safeSurname ? ' ' . $safeSurname : ''));

        // Contenu du mail
        $mail->isHTML(true);
        $mail->Subject = "Nouveau contact de {$safeName}";
        $mail->Body    = "<h3>Message reçu depuis {$site_name}</h3>
                          <p><strong>Nom :</strong> {$safeName} {$safeSurname}</p>
                          <p><strong>Email :</strong> {$safeEmail}</p>
                          <p><strong>Message :</strong><br>{$safeMessageHtml}</p>";
        $mail->AltBody = "Nom: {$safeName} {$safeSurname}\nEmail: {$safeEmail}\n\nMessage:\n{$safeMessageTxt}";

        $mail->send();
        send_response(true, "Message envoyé avec succès !");

    } catch (Exception $e) {
        $err = $e->getMessage();
        // Si PHPMailer renseigne ErrorInfo, on peut l'ajouter (pour debug serveur)
        $debug = property_exists($mail, 'ErrorInfo') && $mail->ErrorInfo ? " ({$mail->ErrorInfo})" : '';
        send_response(false, "Erreur lors de l'envoi : {$err}{$debug}");
    }
}

function send_response($success, $msg) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $msg]);
    exit;
}