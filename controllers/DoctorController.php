<?php
// /controllers/DoctorController.php

class DoctorController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function index() {
        // Fetch doctors and their clinics
        $query = "
            SELECT d.id, u.full_name, d.specialty, d.bio, d.portrait_url, c.name as clinic_name
            FROM doctors d
            JOIN users u ON d.user_id = u.id
            JOIN clinics c ON d.clinic_id = c.id
            ORDER BY c.name, u.full_name
        ";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $doctors = $stmt->fetchAll();
            
            // Render the view
            require __DIR__ . '/../views/doctor-directory.php';
        } catch(PDOException $e) {
            echo "Error loading directory: " . $e->getMessage();
        }
    }
}
