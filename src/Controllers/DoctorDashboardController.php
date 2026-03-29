<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use Sjm\Security\Csrf;
use PDO;
use PDOException;

class DoctorDashboardController {
    public function __construct(private readonly PDO $db) {}

    public function dashboard(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            header('Location: /login');
            exit;
        }
        $userName = $_SESSION['full_name'];

        // Fetch doctor ID and clinic hours
        $stmt = $this->db->prepare("
            SELECT d.id, c.name as clinic_name, c.opening_time, c.closing_time
            FROM doctors d 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE d.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();

        if (!$doctor) {
            echo "Error: Doctor profile not found.";
            exit;
        }

        // Fetch Analytics Data for Chart.js
        $stmt = $this->db->prepare("
            SELECT reason, COUNT(*) as count 
            FROM appointments 
            WHERE doctor_id = ? AND status != 'cancelled' 
            GROUP BY reason
        ");
        $stmt->execute([$doctor['id']]);
        $analytics = $stmt->fetchAll();

        // Fetch Today's Appointments Count
        $stmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM appointments 
            WHERE doctor_id = ? AND status = 'booked' 
            AND DATE(start_time) = CURDATE()
        ");
        $stmt->execute([$doctor['id']]);
        $todayCount = $stmt->fetchColumn();

        // Fetch Total Patient Count
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT patient_id) 
            FROM appointments 
            WHERE doctor_id = ?
        ");
        $stmt->execute([$doctor['id']]);
        $patientCount = $stmt->fetchColumn();

        require __DIR__ . '/../../views/doctor-dashboard.php';
    }

    public function getSchedule(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            echo json_encode([]);
            exit;
        }

        try {
            // Get doctor ID
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctorId = $stmt->fetchColumn();

            // Get booked appointments with patient info
            $stmt = $this->db->prepare("
                SELECT a.id, a.patient_id, a.start_time as start, a.end_time as end, a.reason, a.notes, u.full_name as patient_name
                FROM appointments a
                JOIN users u ON a.patient_id = u.id
                WHERE a.doctor_id = ? AND a.status != 'cancelled'
            ");
            $stmt->execute([$doctorId]);
            $appointments = $stmt->fetchAll();

            // Get doctor leaves
            $stmt = $this->db->prepare("SELECT id, leave_start_date as start, leave_end_date as end FROM doctor_leaves WHERE doctor_id = ?");
            $stmt->execute([$doctorId]);
            $leaves = $stmt->fetchAll();

            $leaveEvents = array_map(function($leave) {
                return [
                    'id' => 'leave_' . $leave['id'],
                    'start' => $leave['start'],
                    'end' => $leave['end'], 
                    'allDay' => true,
                    'color' => '#E63946',
                    'textColor' => '#F4F4F0',
                    'title' => 'Away/On Leave',
                    'extendedProps' => ['type' => 'leave']
                ];
            }, $leaves);

            $bookedEvents = array_map(function($app) {
                return [
                    'id' => 'app_' . $app['id'],
                    'start' => $app['start'],
                    'end' => $app['end'],
                    'title' => htmlspecialchars($app['patient_name']),
                    'color' => '#0B3B24', // Deep Forest green for doctor's view
                    'textColor' => '#F4F4F0',
                    'extendedProps' => [
                        'type' => 'appointment',
                        'patient_id' => $app['patient_id'],
                        'patient_name' => $app['patient_name'],
                        'reason' => $app['reason'],
                        'notes' => $app['notes']
                    ]
                ];
            }, $appointments);

            echo json_encode(array_merge($bookedEvents, $leaveEvents));
        } catch (PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function setLeave(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if (!Csrf::validateToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $startDate = $input['start_date'] ?? null;
        $endDate = $input['end_date'] ?? null;

        if (!$startDate || !$endDate) {
            echo json_encode(['success' => false, 'message' => 'Missing dates']);
            exit;
        }

        try {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctorId = $stmt->fetchColumn();

            // Check for overlapping leave
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM doctor_leaves 
                WHERE doctor_id = ? 
                AND (leave_start_date < ? AND leave_end_date > ?)
            ");
            $stmt->execute([$doctorId, $endDate, $startDate]);
            
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'You have already marked yourself as away during this period.']);
                exit;
            }

            // CHECK FOR CONFLICTING APPOINTMENTS (FIX BUG)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM appointments 
                WHERE doctor_id = ? AND status != 'cancelled' 
                AND (start_time < ? AND end_time > ?)
            ");
            $stmt->execute([$doctorId, $endDate, $startDate]);

            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'You cannot mark leave while you have active appointments scheduled in this range.']);
                exit;
            }

            // Insert leave
            $stmt = $this->db->prepare("INSERT INTO doctor_leaves (doctor_id, leave_start_date, leave_end_date) VALUES (?, ?, ?)");
            $stmt->execute([$doctorId, $startDate, $endDate]);

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    }

    public function cancelAppointment(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if (!Csrf::validateToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $appointmentId = $input['appointment_id'] ?? null;

        if (!$appointmentId) {
            echo json_encode(['success' => false, 'message' => 'Missing appointment ID']);
            exit;
        }

        try {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctorId = $stmt->fetchColumn();

            // Check if appointment belongs to doctor
            $stmt = $this->db->prepare("SELECT id FROM appointments WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$appointmentId, $doctorId]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Appointment not found or unauthorized.']);
                exit;
            }

            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$appointmentId]);

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    }

    public function cancelLeave(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if (!Csrf::validateToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $leaveId = $input['leave_id'] ?? null;

        if (!$leaveId) {
            echo json_encode(['success' => false, 'message' => 'Missing leave ID']);
            exit;
        }

        try {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctorId = $stmt->fetchColumn();

            // Delete leave
            $stmt = $this->db->prepare("DELETE FROM doctor_leaves WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$leaveId, $doctorId]);

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    }

}
