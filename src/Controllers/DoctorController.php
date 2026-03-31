<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class DoctorController extends BaseController {

    public function index(): void {
        $clinicId = $_GET['clinic'] ?? null;
        $specialty = $_GET['specialty'] ?? null;

        $query = "SELECT d.id, u.full_name, d.specialty, d.bio, d.portrait_url, c.name as clinic_name FROM doctors d JOIN users u ON d.user_id = u.id JOIN clinics c ON d.clinic_id = c.id";
        $conditions = []; $params = [];
        
        if ($clinicId && is_numeric($clinicId)) { $conditions[] = "c.id = :clinic_id"; $params['clinic_id'] = (int)$clinicId; }
        if ($specialty && is_string($specialty)) { $conditions[] = "d.specialty = :specialty"; $params['specialty'] = $specialty; }
        if (!empty($conditions)) $query .= " WHERE " . implode(" AND ", $conditions);
        $query .= " ORDER BY c.name, u.full_name";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            $doctors = $stmt->fetchAll();
            $specialtiesStmt = $this->db->query("SELECT DISTINCT specialty FROM doctors ORDER BY specialty ASC");
            $all_specialties = $specialtiesStmt->fetchAll(PDO::FETCH_COLUMN);
            $this->render('doctor-directory', compact('doctors', 'all_specialties'));
        } catch(PDOException $e) {
            die("Error loading directory: " . $e->getMessage());
        }
    }
}
