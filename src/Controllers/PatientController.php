<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;

class PatientController {
    public function __construct(private readonly PDO $db) {}

    public function dashboard(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }
        
        $patientId = $_SESSION['user_id'];

        // Fetch upcoming appointments
        $stmt = $this->db->prepare("
            SELECT a.id, a.start_time, a.reason, u.full_name as doctor_name, c.name as clinic_name 
            FROM appointments a 
            JOIN doctors d ON a.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE a.patient_id = ? AND a.start_time >= NOW() AND a.status IN ('booked','rescheduled')
            ORDER BY a.start_time ASC
        ");
        $stmt->execute([$patientId]);
        $upcoming = $stmt->fetchAll();

        // Fetch past appointments
        $stmt = $this->db->prepare("
            SELECT a.id, a.start_time, a.reason, u.full_name as doctor_name, c.name as clinic_name, a.status
            FROM appointments a 
            JOIN doctors d ON a.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE a.patient_id = ? AND (a.start_time < NOW() OR a.status IN ('cancelled','completed'))
            ORDER BY a.start_time DESC
        ");
        $stmt->execute([$patientId]);
        $past = $stmt->fetchAll();

        $userName = $_SESSION['full_name'];
        require __DIR__ . '/../../views/patient-dashboard.php';
    }

    public function book(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }
        
        $doctorId = $_GET['doctor_id'] ?? null;
        if (!$doctorId) {
            header('Location: /directory');
            exit;
        }

        // Fetch doctor details and clinic hours to show on booking page
        $stmt = $this->db->prepare("
            SELECT u.full_name, d.specialty, c.name as clinic_name, c.opening_time, c.closing_time 
            FROM doctors d 
            JOIN users u ON d.user_id = u.id 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE d.id = ?
        ");
        $stmt->execute([$doctorId]);
        $doctor = $stmt->fetch();

        if (!$doctor) {
            header('Location: /directory');
            exit;
        }

        require __DIR__ . '/../../views/patient-book.php';
    }

    public function reschedule(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }
        
        $apptId = $GLOBALS['routeParam'] ?? null;
        if (!$apptId) {
            header('Location: /patient/dashboard');
            exit;
        }

        // Fetch appointment details
        $stmt = $this->db->prepare("
            SELECT a.id, a.start_time, a.reason, u.full_name as doctor_name, d.id as doctor_id, c.name as clinic_name, c.opening_time, c.closing_time 
            FROM appointments a 
            JOIN doctors d ON a.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE a.id = ? AND a.patient_id = ? AND a.status != 'cancelled'
        ");
        $stmt->execute([$apptId, $_SESSION['user_id']]);
        $appt = $stmt->fetch();

        if (!$appt) {
            header('Location: /patient/dashboard?error=appt_not_found');
            exit;
        }

        require __DIR__ . '/../../views/reschedule-appt.php';
    }
}
