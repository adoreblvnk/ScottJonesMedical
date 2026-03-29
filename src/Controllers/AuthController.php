<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class AuthController {
    public function __construct(private readonly PDO $db) {}

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'] ?? '';

            if ($email && $password) {
                $stmt = $this->db->prepare("SELECT id, role, password_hash, full_name FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    // Start session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];

                    // Redirect based on role
                    if ($user['role'] === 'patient') {
                        header('Location: /patient/dashboard');
                    } elseif ($user['role'] === 'doctor') {
                        header('Location: /doctor/dashboard');
                    }
                    exit;
                } else {
                    $error = "Email not found or password doesn't match."; // Generic error mandated by PRD
                }
            } else {
                $error = "Please fill in all fields.";
            }
        }
        
        require __DIR__ . '/../../views/login.php';
    }

    public function register(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $full_name = htmlspecialchars($_POST['full_name'] ?? '');
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'] ?? '';

            if ($full_name && $email && $password) {
                // Password complexity check
                $uppercase = preg_match('@[A-Z]@', $password);
                $lowercase = preg_match('@[a-z]@', $password);
                $number    = preg_match('@[0-9]@', $password);
                $specialChars = preg_match('@[^\w]@', $password);

                if(!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
                    $error = "Password must be at least 8 characters long and include at least one uppercase letter, one number, and one special character.";
                } else {
                    // Check if email already exists
                    $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = "An account with this email already exists.";
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $this->db->prepare("INSERT INTO users (role, full_name, email, password_hash) VALUES ('patient', ?, ?, ?)");
                        
                        if ($stmt->execute([$full_name, $email, $hash])) {
                            // Redirect to login on success
                            header('Location: /login?registered=1');
                            exit;
                        } else {
                            $error = "Registration failed. Please try again.";
                        }
                    }
                }
            } else {
                $error = "Please fill in all fields.";
            }
        }
        require __DIR__ . '/../../views/register.php';
    }

    public function forgotPwd(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            if ($email) {
                // Check if user exists
                $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    // Generate token and expiry
                    $token = bin2hex(random_bytes(32)); // 64 chars
                    $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiry

                    // Insert/update token
                    // We delete any existing token for this user
                    $stmt = $this->db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                    $stmt->execute([$user['id']]);

                    $stmt = $this->db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                    $stmt->execute([$user['id'], $token, $expires_at]);

                    // Send email using PHPMailer
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset-pwd?token=" . $token;
                    
                    $mail = new PHPMailer(true);
                    try {
                        // Server settings
                        $mail->isSMTP();
                        $mail->Host       = getenv('SMTP_HOST') ?: 'mailpit';
                        $mail->Port       = getenv('SMTP_PORT') ?: 1025;
                        
                        $smtp_user = getenv('SMTP_USER');
                        if ($smtp_user) {
                            $mail->SMTPAuth   = true;
                            $mail->Username   = $smtp_user;
                            $mail->Password   = getenv('SMTP_PASS') ?: '';
                            $mail->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS;
                        } else {
                            $mail->SMTPAuth = false;
                        }

                        // Recipients
                        $mail->setFrom('noreply@scottjones.med', 'Scott Jones Medical');
                        $mail->addAddress($email);

                        // Content
                        $mail->isHTML(true);
                        $mail->Subject = 'Password Reset - Scott Jones Medical';
                        
                        // Brutalist HTML Email Template
                        $htmlBody = "
                        <!DOCTYPE html>
                        <html lang='en'>
                        <head>
                            <meta charset='UTF-8'>
                            <style>
                                @import url('https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@800,500,700,400&f[]=instrument-serif@400&display=swap');
                                body {
                                    font-family: 'Cabinet Grotesk', Arial, sans-serif;
                                    background-color: #F4F4F0;
                                    color: #121212;
                                    padding: 40px 20px;
                                    margin: 0;
                                }
                                .container {
                                    max-width: 500px;
                                    margin: 0 auto;
                                    background-color: #ffffff;
                                    border: 3px solid #121212;
                                    padding: 40px;
                                    box-shadow: 8px 8px 0px #121212;
                                }
                                h1 {
                                    font-family: 'Cabinet Grotesk', Arial, sans-serif;
                                    font-size: 28px;
                                    margin-top: 0;
                                    text-transform: uppercase;
                                    letter-spacing: -0.5px;
                                    border-bottom: 3px solid #121212;
                                    padding-bottom: 15px;
                                }
                                p {
                                    font-family: 'Instrument Serif', Georgia, serif;
                                    font-size: 20px;
                                    line-height: 1.6;
                                }
                                .accent {
                                    color: #E63946;
                                }
                                .btn {
                                    display: inline-block;
                                    background-color: #E63946;
                                    color: #ffffff !important;
                                    text-decoration: none;
                                    padding: 14px 28px;
                                    font-weight: bold;
                                    border: 2px solid #121212;
                                    box-shadow: 4px 4px 0px #121212;
                                    margin: 25px 0;
                                    font-family: 'Cabinet Grotesk', Arial, sans-serif;
                                    text-transform: uppercase;
                                    letter-spacing: 1px;
                                    font-size: 16px;
                                }
                                .footer {
                                    margin-top: 40px;
                                    padding-top: 20px;
                                    border-top: 2px solid #121212;
                                    font-family: 'Cabinet Grotesk', Arial, sans-serif;
                                    font-size: 14px;
                                    color: #121212;
                                    font-weight: 500;
                                }
                                .raw-link {
                                    word-break: break-all;
                                    font-size: 14px;
                                    font-family: monospace;
                                    background: #F4F4F0;
                                    padding: 10px;
                                    border: 1px solid #121212;
                                }
                            </style>
                        </head>
                        <body>
                            <div class='container'>
                                <h1>Scott Jones <span class='accent'>Medical</span></h1>
                                <p>Hello,</p>
                                <p>We received a request to reset the password for your account. Click the button below to choose a new, secure password.</p>
                                
                                <a href='{$reset_link}' class='btn'>Reset Password</a>
                                
                                <p>If the button doesn't work, copy and paste this link into your browser:</p>
                                <div class='raw-link'>{$reset_link}</div>
                                
                                <p>If you didn't request this, you can safely ignore this email.</p>
                                
                                <div class='footer'>
                                    &copy; " . date('Y') . " Scott Jones Medical Group. All rights reserved.
                                </div>
                            </div>
                        </body>
                        </html>
                        ";
                        
                        $mail->Body    = $htmlBody;
                        $mail->AltBody = "Please click the following link to reset your password: $reset_link";

                        $mail->send();
                    } catch (Exception $e) {
                        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
                    }
                    
                    // Display success (in reality, even if email doesn't exist, we'd say "if an account exists..." to prevent email enumeration, but here we can just show success)
                    $success = "If an account with that email exists, a reset link has been sent.";
                } else {
                    // Same message for security
                    $success = "If an account with that email exists, a reset link has been sent.";
                }
            } else {
                $error = "Please enter a valid email address.";
            }
        }
        require __DIR__ . '/../../views/forgot-password.php';
    }

    public function resetPwd(): void {
        $token = $_GET['token'] ?? '';
        $invalid_token = true;

        if ($token) {
            $stmt = $this->db->prepare("SELECT user_id, expires_at FROM password_resets WHERE token = ?");
            $stmt->execute([$token]);
            $reset = $stmt->fetch();

            if ($reset && strtotime($reset['expires_at']) > time()) {
                $invalid_token = false;

                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $password = $_POST['password'] ?? '';
                    $confirm_password = $_POST['confirm_password'] ?? '';

                    if ($password && $password === $confirm_password) {
                        // Password complexity check
                        $uppercase = preg_match('@[A-Z]@', $password);
                        $lowercase = preg_match('@[a-z]@', $password);
                        $number    = preg_match('@[0-9]@', $password);
                        $specialChars = preg_match('@[^\w]@', $password);

                        if(!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
                            $error = "Password must be at least 8 characters long and include at least one uppercase letter, one number, and one special character.";
                        } else {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                            
                            if ($stmt->execute([$hash, $reset['user_id']])) {
                                // Delete the token after use
                                $stmt = $this->db->prepare("DELETE FROM password_resets WHERE token = ?");
                                $stmt->execute([$token]);
                                
                                $success = "Password has been successfully reset. You can now login.";
                            } else {
                                $error = "Failed to reset password. Please try again.";
                            }
                        }
                    } else {
                        $error = "Passwords do not match or are empty.";
                    }
                }
            } else {
                $error = "Invalid or expired reset token.";
            }
        } else {
            $error = "No reset token provided.";
        }
        require __DIR__ . '/../../views/reset-password.php';
    }

    public function logout(): void {
        session_destroy();
        header('Location: /login');
        exit;
    }
}
