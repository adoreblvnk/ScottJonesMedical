<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class DoctorController {
    public function __construct(private readonly PDO $db) {}

    public function index(): void {
        $clinicId = $_GET['clinic'] ?? null;
        $specialty = $_GET['specialty'] ?? null; // Added for specialty filtering

        $query = "
            SELECT d.id, u.full_name, d.specialty, d.bio, d.portrait_url, c.name as clinic_name
            FROM doctors d
            JOIN users u ON d.user_id = u.id
            JOIN clinics c ON d.clinic_id = c.id
        ";
        $conditions = [];
        $params = [];
        
        if ($clinicId && is_numeric($clinicId)) {
            $conditions[] = "c.id = :clinic_id";
            $params['clinic_id'] = (int)$clinicId;
        }

        if ($specialty && is_string($specialty)) { // Added for specialty filtering
            $conditions[] = "d.specialty = :specialty";
            $params['specialty'] = $specialty;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY c.name, u.full_name";
        
        try {
            // Fetch filtered doctors
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $doctors = $stmt->fetchAll();

            // Fetch all unique specialties for the dropdown
            $specialtiesQuery = "SELECT DISTINCT specialty FROM doctors ORDER BY specialty ASC";
            $specialtiesStmt = $this->db->query($specialtiesQuery);
            $all_specialties = $specialtiesStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Render the view
            require __DIR__ . '/../../views/doctor-directory.php';
        } catch(PDOException $e) {
            echo "Error loading directory: " . $e->getMessage();
        }
    }
}
