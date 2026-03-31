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
            $mail->SMTPAuth   = filter_var(getenv('SMTP_AUTH'), FILTER_VALIDATE_BOOLEAN);
            $mail->Username   = getenv('SMTP_USER') ?: '';
            $mail->Password   = getenv('SMTP_PASS') ?: '';
            $mail->Port       = (int)(getenv('SMTP_PORT') ?: 1025);
            $mail->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS; // Enforce STARTTLS locally and production

            // SMTP Options to bypass potential certificate issues in local development
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];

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
