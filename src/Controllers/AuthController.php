<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use Sjm\Security\Csrf;
use PDO;

class AuthController {
    public function __construct(private readonly PDO $db) {}

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validateToken($_POST['csrf_token'] ?? null)) {
                $error = "Invalid CSRF token.";
            } else {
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
        }
        
        require __DIR__ . '/../../views/login.php';
    }

    public function register(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validateToken($_POST['csrf_token'] ?? null)) {
                $error = "Invalid CSRF token.";
            } else {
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
        }
        require __DIR__ . '/../../views/register.php';
    }

    public function logout(): void {
        session_destroy();
        header('Location: /login');
        exit;
    }
}
