<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/./PHPMailer/src/Exception.php";
require __DIR__ . "/./PHPMailer/src/PHPMailer.php";
require __DIR__ . "/./PHPMailer/src/SMTP.php";

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$email_contact = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$nom = trim(strip_tags((string)($_POST['nom'] ?? '')));
$telephone = trim(strip_tags((string)($_POST['telephone'] ?? '')));
$message = trim(strip_tags((string)($_POST['message'] ?? '')));

if (!$email_contact || filter_var($email_contact, FILTER_VALIDATE_EMAIL) === false) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}

if ($nom === '' || $message === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Veuillez remplir votre nom et votre message.']);
    exit;
}

$config = require __DIR__ . '/config.php';

$smtpHost = $config['smtp_host'] ?? 'smtp.titan.email';
$smtpPort = $config['smtp_port'] ?? 465;
$smtpUsername = getenv('SMTP_USER') ?: ($config['smtp_username'] ?? '');
$smtpPassword = getenv('SMTP_PASSWORD') ?: ($config['smtp_password'] ?? '');
$fromAddress = $config['from_address'] ?? 'no-reply@bikcraft.fr';
$fromName = $config['from_name'] ?? 'Bikcraft';
$toAddress = $config['to_address'] ?? 'contact@bikcraft.fr';
$toName = $config['to_name'] ?? 'Bikcraft Contact';

if ($smtpUsername === '' || $smtpPassword === '') {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Configuration SMTP manquante. Remplissez config.php ou configure SMTP_USER/SMTP_PASSWORD.']);
    exit;
}

$body = sprintf(
    '<p><strong>Nom :</strong> %s</p><p><strong>Téléphone :</strong> %s</p><p><strong>E-mail :</strong> %s</p><p><strong>Message :</strong><br>%s</p>',
    htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'),
    htmlspecialchars($telephone, ENT_QUOTES, 'UTF-8'),
    htmlspecialchars($email_contact, ENT_QUOTES, 'UTF-8'),
    nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'))
);

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = $smtpHost;
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUsername;
    $mail->Password = $smtpPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = $smtpPort;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($fromAddress, $fromName);
    $mail->addAddress($toAddress, $toName);
    $mail->addReplyTo($email_contact, $nom ?: $fromName);

    $mail->isHTML(true);
    $mail->Subject = 'Formulaire de contact - Bikcraft';
    $mail->Body = $body;

    $mail->send();

    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès.']);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Mailer error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur, le message n\'a pas pu être envoyé.']);
}
