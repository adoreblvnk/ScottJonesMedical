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
        require __DIR__ . "/../../views/{$view}.php";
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
}
