<?php

use PHPMailer\PHPMailer\PHPMailer;

if (PHP_SAPI !== 'cli') {
    exit();
}

require_once __DIR__ . '/vendor/autoload.php';

// Récupération des identifiants Gmail
$configMail = require 'C:/xampp/yallaquest-mail.php';

// Configuration de PHPMailer
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $configMail['email'];
    $mail->Password = $configMail['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    // Expéditeur et destinataire
    $mail->setFrom($configMail['email'], 'YallaQuest');
    $mail->addAddress($configMail['email']);

    // Contenu du mail
    $mail->Subject = 'Test YallaQuest';
    $mail->Body = 'La configuration SMTP fonctionne correctement.';

    // Envoi du mail
    $mail->send();

    echo 'E-mail envoyé avec succès !';

} catch (Exception $e) {
    echo 'Erreur : ' . $mail->ErrorInfo;
}