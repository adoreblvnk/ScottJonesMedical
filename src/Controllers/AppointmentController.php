<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use Sjm\Security\Csrf;
use PDO;
use PDOException;
use Exception;
use DateTime;

class AppointmentController {
    public function __construct(private readonly PDO $db) {}

    public function getBookedSlots(): void {
        header('Content-Type: application/json');
        $doctorId = $_GET['doctor_id'] ?? null;

        if (!$doctorId) {
            echo json_encode([]);
            exit;
        }

        try {
            // Get booked appointments
            $stmt = $this->db->prepare("SELECT patient_id, start_time as start, end_time as end FROM appointments WHERE doctor_id = ? AND status != 'cancelled'");
            $stmt->execute([$doctorId]);
            $appointments = $stmt->fetchAll();

            // Get doctor leaves
            $stmt = $this->db->prepare("SELECT leave_start_date as start, leave_end_date as end FROM doctor_leaves WHERE doctor_id = ?");
            $stmt->execute([$doctorId]);
            $leaves = $stmt->fetchAll();

            // Transform leaves to FullCalendar events (all day)
            $leaveEvents = array_map(function($leave) {
                return [
                    'start' => $leave['start'],
                    'end' => $leave['end'], 
                    'allDay' => true,
                    'color' => '#E63946',
                    'textColor' => '#F4F4F0',
                    'title' => 'Doctor Away',
                    'extendedProps' => ['type' => 'leave']
                ];
            }, $leaves);

            $bookedEvents = array_map(function($app) {
                $isOwn = isset($_SESSION['user_id']) && $app['patient_id'] == $_SESSION['user_id'];
                return [
                    'start' => $app['start'],
                    'end' => $app['end'],
                    'title' => 'Booked',
                    'color' => '#121212',
                    'textColor' => '#F4F4F0',
                    'extendedProps' => [
                        'isOwn' => $isOwn
                    ]
                ];
            }, $appointments);

            echo json_encode(array_merge($bookedEvents, $leaveEvents));
        } catch (PDOException $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function create(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid method']);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        if (!Csrf::validateToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $doctorId = $input['doctor_id'] ?? null;
        $rawStartTime = $input['start_time'] ?? null;
        $reason = htmlspecialchars($input['reason'] ?? '');
        $notes = htmlspecialchars($input['notes'] ?? '');
        
        if (!$doctorId || !$rawStartTime || !$reason) {
            echo json_encode(['success' => false, 'message' => 'Missing data (Reason is required)']);
            exit;
        }

        try {
            $startDateTime = new DateTime($rawStartTime);
            $startTime = $startDateTime->format('Y-m-d H:i:s');
            $endDateTime = clone $startDateTime;
            $endDateTime->modify('+30 minutes');
            $endTime = $endDateTime->format('Y-m-d H:i:s');

            $this->db->beginTransaction();

            // 1. Fetch Doctor Clinic Hours
            $stmt = $this->db->prepare("
                SELECT c.opening_time, c.closing_time 
                FROM doctors d 
                JOIN clinics c ON d.clinic_id = c.id 
                WHERE d.id = ?
            ");
            $stmt->execute([$doctorId]);
            $clinic = $stmt->fetch();

            if (!$clinic) {
                throw new Exception("Doctor or Clinic not found.");
            }

            // 2. Validate Operating Hours & Date
            $startDateTime = new DateTime($startTime);
            $endDateTime = clone $startDateTime;
            $endDateTime->modify('+30 minutes');
            $now = new DateTime();

            if ($startDateTime < $now) {
                throw new Exception("Cannot book appointments in the past.");
            }

            if ($startDateTime->format('w') == 0) { // 0 is Sunday
                throw new Exception("Clinic is closed on Sundays.");
            }
            
            $appTime = $startDateTime->format('H:i:s');
            $appEndTime = $endDateTime->format('H:i:s');

            if ($appTime < $clinic['opening_time'] || $appEndTime > $clinic['closing_time']) {
                throw new Exception("Appointment must be within clinic operating hours (" . $clinic['opening_time'] . " - " . $clinic['closing_time'] . ").");
            }

            // 3. Check if patient is double-booking themselves
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM appointments 
                WHERE patient_id = ? AND status != 'cancelled' 
                AND (start_time < ? AND end_time > ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $endTime, $startTime]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("You already have an appointment scheduled at this time.");
            }

            // 4. Check for overlap for the doctor (Atomic check)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM appointments 
                WHERE doctor_id = ? AND status != 'cancelled' 
                AND (start_time < ? AND end_time > ?)
                FOR UPDATE
            ");
            $stmt->execute([$doctorId, $endTime, $startTime]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("This slot is already booked.");
            }

            // 5. Create appointment
            $stmt = $this->db->prepare("INSERT INTO appointments (patient_id, doctor_id, start_time, end_time, status, reason, notes) VALUES (?, ?, ?, ?, 'booked', ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $doctorId, $startTime, $endTime, $reason, $notes]);

            $this->db->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $this->db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function cancel(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid method']);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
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
            // Check if appointment belongs to user and is > 24 hours away (PRD Requirement)
            $stmt = $this->db->prepare("SELECT start_time FROM appointments WHERE id = ? AND patient_id = ?");
            $stmt->execute([$appointmentId, $_SESSION['user_id']]);
            $app = $stmt->fetch();

            if (!$app) {
                echo json_encode(['success' => false, 'message' => 'Appointment not found']);
                exit;
            }

            $startTime = new DateTime($app['start_time']);
            $now = new DateTime();
            $interval = $now->diff($startTime);
            $hours = ($interval->days * 24) + $interval->h;

            if ($startTime < $now) {
                echo json_encode(['success' => false, 'message' => 'Cannot cancel past appointments']);
                exit;
            }

            if ($hours < 24 && $interval->invert === 0) {
                echo json_encode(['success' => false, 'message' => 'Appointments must be cancelled at least 24 hours in advance.']);
                exit;
            }

            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$appointmentId]);

            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    }
}
