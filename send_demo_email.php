<?php
require __DIR__ . '/vendor/autoload.php';

use Sjm\Services\EmailService;

$reset_link = "http://localhost:8080/reset-pwd?token=demo_expired_token_12345";
$email = "john@example.com";

// Load env just in case
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

echo "Sending expired reset email to Mailpit...\n";
$success = EmailService::send($email, 'Password Reset - Scott Jones Medical (EXPIRED LINK DEMO)', 'reset-password', compact('reset_link'));

if ($success) {
    echo "Email successfully injected into Mailpit!\n";
} else {
    echo "Failed to send email.\n";
}
