<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use Dompdf\Dompdf;
use Dompdf\Options;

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
            WHERE a.patient_id = ? AND a.end_time >= NOW() AND a.status IN ('booked','rescheduled')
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
            WHERE a.patient_id = ? AND (a.end_time < NOW() OR a.status IN ('cancelled','completed'))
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

    public function profile(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }

        $userId = $_SESSION['user_id'];
        
        // Fetch user data
        $stmt = $this->db->prepare("SELECT full_name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        // Fetch medical records
        $stmt = $this->db->prepare("SELECT blood_type, allergies, past_medical_history FROM medical_records WHERE patient_id = ?");
        $stmt->execute([$userId]);
        $medicalRecord = $stmt->fetch();

        require __DIR__ . '/../../views/patient-profile.php';
    }

    public function updateProfile(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /patient/profile');
            exit;
        }

        $userId = $_SESSION['user_id'];
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bloodType = trim($_POST['blood_type'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $history = trim($_POST['past_medical_history'] ?? '');

        if (empty($fullName) || empty($email)) {
            $_SESSION['error_message'] = "Name and Email are required.";
            header('Location: /patient/profile');
            exit;
        }

        try {
            $this->db->beginTransaction();

            // Update user
            $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullName, $email, $userId]);
            
            // Update session name if changed
            $_SESSION['full_name'] = $fullName;

            // Update password if provided
            if (!empty($_POST['new_password'])) {
                $passwordHash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$passwordHash, $userId]);
            }

            // Check if medical record exists
            $stmt = $this->db->prepare("SELECT id FROM medical_records WHERE patient_id = ?");
            $stmt->execute([$userId]);
            $exists = $stmt->fetch();

            if ($exists) {
                $stmt = $this->db->prepare("UPDATE medical_records SET blood_type = ?, allergies = ?, past_medical_history = ? WHERE patient_id = ?");
                $stmt->execute([$bloodType, $allergies, $history, $userId]);
            } else {
                $stmt = $this->db->prepare("INSERT INTO medical_records (patient_id, blood_type, allergies, past_medical_history) VALUES (?, ?, ?, ?)");
                $stmt->execute([$userId, $bloodType, $allergies, $history]);
            }

            $this->db->commit();
            $_SESSION['success_message'] = "Profile updated successfully.";

        } catch (\PDOException $e) {
            $this->db->rollBack();
            // Handle duplicate email error
            if ($e->errorInfo[1] == 1062) {
                $_SESSION['error_message'] = "Email is already in use by another account.";
            } else {
                $_SESSION['error_message'] = "An error occurred while updating profile.";
            }
        }

        header('Location: /patient/profile');
        exit;
    }

    public function deleteAccount(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['confirm_delete'])) {
            $_SESSION['error_message'] = "You must confirm account deletion.";
            header('Location: /patient/profile');
            exit;
        }

        $userId = $_SESSION['user_id'];

        try {
            $this->db->beginTransaction();

            // Handle future appointments safely (Cancel them so doctors know)
            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled', reason = 'Patient deleted account' WHERE patient_id = ? AND end_time > NOW()");
            $stmt->execute([$userId]);

            // Anonymize user to maintain historical data integrity
            $deletedEmail = 'deleted_' . bin2hex(random_bytes(8)) . '@deleted.local';
            $stmt = $this->db->prepare("UPDATE users SET full_name = 'Deleted Patient', email = ?, password_hash = '' WHERE id = ?");
            $stmt->execute([$deletedEmail, $userId]);
            
            // Delete personal medical records
            $stmt = $this->db->prepare("DELETE FROM medical_records WHERE patient_id = ?");
            $stmt->execute([$userId]);

            $this->db->commit();

            // Destroy session
            session_destroy();
            
            // Start a new session for the flash message
            session_start();
            $_SESSION['success_message'] = "Your account has been successfully deleted.";
            
            header('Location: /login');
            exit;

        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = "An error occurred while deleting your account.";
            header('Location: /patient/profile');
            exit;
        }
    }

    public function exportPdf(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }

        $userId = $_SESSION['user_id'];
        
        // Fetch user data
        $stmt = $this->db->prepare("SELECT full_name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        // Fetch medical records
        $stmt = $this->db->prepare("SELECT blood_type, allergies, past_medical_history FROM medical_records WHERE patient_id = ?");
        $stmt->execute([$userId]);
        $medicalRecord = $stmt->fetch() ?: ['blood_type' => 'Unknown', 'allergies' => 'None recorded', 'past_medical_history' => 'None recorded'];

        // Fetch all appointments (past and upcoming)
        $stmt = $this->db->prepare("
            SELECT a.start_time, a.end_time, a.reason, a.status, a.notes, u.full_name as doctor_name, c.name as clinic_name, d.specialty
            FROM appointments a 
            JOIN doctors d ON a.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE a.patient_id = ?
            ORDER BY a.start_time DESC
        ");
        $stmt->execute([$userId]);
        $appointments = $stmt->fetchAll();

        // Prepare the PDF view
        ob_start();
        require __DIR__ . '/../../views/pdf/medical-report.php';
        $html = ob_get_clean();

        // Configure and instantiate Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isHtml5ParserEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Stream output to browser in a new tab
        $filename = "medical_record_" . date('Ymd_His') . ".pdf";
        $dompdf->stream($filename, ["Attachment" => false]);
    }
}
