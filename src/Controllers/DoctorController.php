<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class DoctorController {
    public function __construct(private readonly PDO $db) {}

    public function index(): void {
        $clinicId = $_GET['clinic'] ?? null;
        
        $query = "
            SELECT d.id, u.full_name, d.specialty, d.bio, d.portrait_url, c.name as clinic_name
            FROM doctors d
            JOIN users u ON d.user_id = u.id
            JOIN clinics c ON d.clinic_id = c.id
        ";
        $params = [];
        
        if ($clinicId && is_numeric($clinicId)) {
            $query .= " WHERE c.id = :clinic_id ";
            $params['clinic_id'] = (int)$clinicId;
        }

        $query .= " ORDER BY c.name, u.full_name";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $doctors = $stmt->fetchAll();
            
            // Render the view
            require __DIR__ . '/../../views/doctor-directory.php';
        } catch(PDOException $e) {
            echo "Error loading directory: " . $e->getMessage();
        }
    }
}
