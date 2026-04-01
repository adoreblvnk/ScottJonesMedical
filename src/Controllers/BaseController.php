<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;

abstract class BaseController {
    public function __construct(protected readonly PDO $db) {}

    /**
     * Renders a view file.
     */
    protected function render(string $view, array $data = []): void {
        extract($data);
        // Only include header and footer for non-email/non-pdf views
        if (!str_starts_with($view, 'emails/') && !str_starts_with($view, 'pdf/')) {
            require_once __DIR__ . "/../../includes/header.php";
        }
        require_once __DIR__ . "/../../views/{$view}.php";
        if (!str_starts_with($view, 'emails/') && !str_starts_with($view, 'pdf/')) {
            require_once __DIR__ . "/../../includes/footer.php";
        }
    }

    /**
     * Sends a JSON response and exits.
     */
    protected function json(mixed $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Enforces a specific user role or redirects/errors.
     */
    protected function requireRole(string $role, bool $isApi = false): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
            } else {
                header('Location: /login');
                exit;
            }
        }
    }

    /**
     * Enforces any authenticated user.
     */
    protected function requireAuth(bool $isApi = false): void {
        if (!isset($_SESSION['user_id'])) {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
            } else {
                header('Location: /login');
                exit;
            }
        }
    }

    protected function requirePost(bool $isApi = false): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Method not allowed'], 405);
            } else {
                http_response_code(405);
                exit('Method Not Allowed');
            }
        }
    }

    protected function getJsonInput(): ?array {
        return json_decode(file_get_contents('php://input'), true);
    }

    //===========================================================================
    // CSRF Protection
    // =========================================================================
 
    /**
     * Returns the session CSRF token, creating it if it doesn't exist yet.
     * The token is a 32-byte (64 hex char) cryptographically random value
     * stored in $_SESSION and regenerated on each new session.
     */
    protected function getCsrfToken(): string {
        // Token is always generated in index.php after Zebra_Session starts.
        return $_SESSION['csrf_token'] ?? '';


    }
 
    /**
     * Verifies the CSRF token from either:
     *   - $_POST['csrf_token']         (HTML form submissions)
     *   - X-CSRF-Token request header  (JSON API fetch calls)
     *
     * Calls $this->json() or http 403 and exits on failure.
     */
    protected function verifyCsrfToken(bool $isApi = false): void {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
 
        // API requests send the token in the header
        $requestToken = $isApi
            ? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')
            : ($_POST['csrf_token'] ?? '');
 
        // hash_equals() prevents timing attacks
        if (!$sessionToken || !hash_equals($sessionToken, $requestToken)) {
            if ($isApi) {
                $this->json(['success' => false, 'message' => 'Invalid CSRF token.'], 403);}
            else {
                http_response_code(403);
                die('Invalid CSRF token.');
            }
        }
    }

    /**
     * Renders a hidden CSRF input field for use inside HTML <form> tags.
     * Usage in any view:  <?= $this->csrfField() ?>
     * Or call the global helper:  <?= csrf_field() ?>
     */
    protected function csrfField(): string {
        $token = htmlspecialchars($this->getCsrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}
