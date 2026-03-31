<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use Dompdf\Dompdf;
use Dompdf\Options;

class PatientController extends BaseController {

    public function dashboard(): void {
        $this->requireRole('patient');
        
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

        $this->render('patient-dashboard', [
            'upcoming' => $upcoming,
            'past' => $past,
            'userName' => $_SESSION['full_name']
        ]);
    }

    public function book(): void {
        $this->requireRole('patient');
        
        $doctorId = $_GET['doctor_id'] ?? null;
        if (!$doctorId) {
            header('Location: /directory');
            exit;
        }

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

        $this->render('patient-book', compact('doctor', 'doctorId'));
    }

    public function reschedule(): void {
        $this->requireRole('patient');
        
        $apptId = $GLOBALS['routeParam'] ?? null;
        if (!$apptId) {
            header('Location: /patient/dashboard');
            exit;
        }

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

        $this->render('reschedule-appt', compact('appt'));
    }

    public function profile(): void {
        $this->requireRole('patient');

        $userId = $_SESSION['user_id'];
        
        $stmt = $this->db->prepare("SELECT full_name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $stmt = $this->db->prepare("SELECT blood_type, allergies, past_medical_history FROM medical_records WHERE patient_id = ?");
        $stmt->execute([$userId]);
        $medicalRecord = $stmt->fetch();

        $this->render('patient-profile', compact('user', 'medicalRecord'));
    }

    public function updateProfile(): void {
        $this->requireRole('patient');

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

            $stmt = $this->db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullName, $email, $userId]);
            
            $_SESSION['full_name'] = $fullName;

            if (!empty($_POST['new_password'])) {
                $passwordHash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$passwordHash, $userId]);
            }

            $stmt = $this->db->prepare("SELECT id FROM medical_records WHERE patient_id = ?");
            $stmt->execute([$userId]);
            
            if ($stmt->fetch()) {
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
            $_SESSION['error_message'] = ($e->errorInfo[1] == 1062) ? "Email is already in use." : "An error occurred.";
        }

        header('Location: /patient/profile');
        exit;
    }

    public function deleteAccount(): void {
        $this->requireRole('patient');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['confirm_delete'])) {
            $_SESSION['error_message'] = "You must confirm account deletion.";
            header('Location: /patient/profile');
            exit;
        }

        $userId = $_SESSION['user_id'];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled', reason = 'Patient deleted account' WHERE patient_id = ? AND end_time > NOW()");
            $stmt->execute([$userId]);

            $deletedEmail = 'deleted_' . bin2hex(random_bytes(8)) . '@deleted.local';
            $stmt = $this->db->prepare("UPDATE users SET full_name = 'Deleted Patient', email = ?, password_hash = '' WHERE id = ?");
            $stmt->execute([$deletedEmail, $userId]);
            
            $stmt = $this->db->prepare("DELETE FROM medical_records WHERE patient_id = ?");
            $stmt->execute([$userId]);

            $this->db->commit();
            session_destroy();
            session_start();
            $_SESSION['success_message'] = "Your account has been successfully deleted.";
            header('Location: /login');
            exit;

        } catch (\Exception $e) {
            $this->db->rollBack();
            $_SESSION['error_message'] = "An error occurred.";
            header('Location: /patient/profile');
            exit;
        }
    }

    public function exportPdf(): void {
        $this->requireRole('patient');

        $userId = $_SESSION['user_id'];
        
        $stmt = $this->db->prepare("SELECT full_name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        $stmt = $this->db->prepare("SELECT blood_type, allergies, past_medical_history FROM medical_records WHERE patient_id = ?");
        $stmt->execute([$userId]);
        $medicalRecord = $stmt->fetch() ?: ['blood_type' => 'Unknown', 'allergies' => 'None recorded', 'past_medical_history' => 'None recorded'];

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

        ob_start();
        require __DIR__ . '/../../views/pdf/medical-report.php';
        $html = ob_get_clean();

        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isHtml5ParserEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream("medical_record_" . date('Ymd_His') . ".pdf", ["Attachment" => false]);
    }
}
