<?php
declare(strict_types=1);

namespace Sjm\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    public static function send(string $to, string $subject, string $template, array $data = []): bool {
        $mail = new PHPMailer(true);

        try {
            // SMTP settings from environment
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST') ?: 'mailpit';
            $mail->SMTPAuth   = (bool)(getenv('SMTP_AUTH') ?: false);
            $mail->Username   = getenv('SMTP_USER') ?: '';
            $mail->Password   = getenv('SMTP_PASS') ?: '';
            $mail->Port       = (int)(getenv('SMTP_PORT') ?: 1025);
            $mail->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS;

            // Recipients
            $mail->setFrom(getenv('SMTP_FROM_EMAIL') ?: 'no-reply@scottjonesmedical.com', getenv('SMTP_FROM_NAME') ?: 'Scott Jones Medical');
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;

            // Load template
            extract($data);
            ob_start();
            require __DIR__ . "/../../views/emails/{$template}.php";
            $mail->Body = ob_get_clean();

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Email sending failed: {$mail->ErrorInfo}");
            return false;
        }
    }
}
