<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use Sjm\Services\EmailService;

class AuthController extends BaseController {

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'] ?? '';

            if ($email && $password) {
                $stmt = $this->db->prepare("SELECT id, role, password_hash, full_name FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];

                    $redirect = ($user['role'] === 'patient') ? '/patient/dashboard' : '/doctor/dashboard';
                    header("Location: $redirect");
                    exit;
                }
                $error = "Email not found or password doesn't match.";
            } else {
                $error = "Please fill in all fields.";
            }
        }
        
        $this->render('login', compact('error'));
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
                    $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = "An account with this email already exists.";
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $this->db->prepare("INSERT INTO users (role, full_name, email, password_hash) VALUES ('patient', ?, ?, ?)");
                        
                        if ($stmt->execute([$full_name, $email, $hash])) {
                            header('Location: /login?registered=1');
                            exit;
                        }
                        $error = "Registration failed. Please try again.";
                    }
                }
            } else {
                $error = "Please fill in all fields.";
            }
        }
        $this->render('register', compact('error'));
    }

    public function forgotPwd(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            if ($email) {
                $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $expires_at = date('Y-m-d H:i:s', time() + 3600);

                    $stmt = $this->db->prepare("DELETE FROM password_resets WHERE user_id = ?");
                    $stmt->execute([$user['id']]);

                    $stmt = $this->db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
                    $stmt->execute([$user['id'], $token, $expires_at]);

                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset-pwd?token=" . $token;
                    EmailService::send($email, 'Password Reset - Scott Jones Medical', 'reset-password', compact('reset_link'));
                }
                $success = "If an account with that email exists, a reset link has been sent.";
            } else {
                $error = "Please enter a valid email address.";
            }
        }
        $this->render('forgot-password', compact('error', 'success'));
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
        $this->render('reset-password', compact('error', 'success', 'invalid_token', 'token'));
    }

    public function logout(): void {
        session_destroy();
        header('Location: /login');
        exit;
    }
}
