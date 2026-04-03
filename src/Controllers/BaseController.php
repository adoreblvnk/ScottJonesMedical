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
        $page = "";
  
        //Include custom style for clinics page
        if (str_starts_with($view, 'clinic-search')) {
            $page = "clinics";
        }
        //Include custom style for blog page
        if (str_starts_with($view, 'blog')) {
            $page = "blog";
        }
        //Include custom style for register and reset pwd page
        if (str_starts_with($view, 'register') || str_starts_with($view, 'reset-password')) {
            $page = "formreq";
        }
        //Include custom style for patient dashboard
        if (str_starts_with($view, 'patient-dashboard')) {
            $page = "patientdsh";
        }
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
}
