<?php
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

// Envoi réel par Gmail ; sans réglages, l'e-mail est simulé dans stockage/emails.log
function envoyerEmail(string $destinataire, string $sujet, string $message): void {
    $fichier = __DIR__ . '/../config/mail.php';
    $reglages = is_file($fichier) ? require $fichier : [];

    if (empty($reglages['utilisateur']) || empty($reglages['mot_de_passe'])) {
        $texte = "---- " . date('d/m/Y H:i') . " ----\nÀ : $destinataire\nSujet : $sujet\n$message\n\n";
        file_put_contents(__DIR__ . '/../stockage/emails.log', $texte, FILE_APPEND | LOCK_EX);
        return;
    }

    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $reglages['utilisateur'];
        $mail->Password = $reglages['mot_de_passe'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($reglages['utilisateur'], 'WorkSpace+');
        $mail->addAddress($destinataire);
        $mail->Subject = $sujet;
        $mail->Body = $message;
        $mail->send();
    } catch (Exception $e) {
        // L'utilisateur ne voit rien ; l'erreur est notée pour le développeur
        file_put_contents(__DIR__ . '/../stockage/erreurs.log',
            date('d/m/Y H:i') . " : " . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
    }
}