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

    public function reschedule(): void {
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
        $rawNewStartTime = $input['new_start_time'] ?? null;

        if (!$appointmentId || !$rawNewStartTime) {
            echo json_encode(['success' => false, 'message' => 'Missing data']);
            exit;
        }

        try {
            $this->db->beginTransaction();

            // 1. Fetch current appointment and doctor info
            $stmt = $this->db->prepare("
                SELECT a.id, a.start_time, a.doctor_id, c.opening_time, c.closing_time, a.status
                FROM appointments a
                JOIN doctors d ON a.doctor_id = d.id
                JOIN clinics c ON d.clinic_id = c.id
                WHERE a.id = ? AND a.patient_id = ? AND a.status != 'cancelled'
                FOR UPDATE
            ");
            $stmt->execute([$appointmentId, $_SESSION['user_id']]);
            $app = $stmt->fetch();

            if (!$app) {
                throw new Exception("Appointment not found or already cancelled.");
            }

            // 2. 24-hour check for current appointment
            $now = new DateTime();
            $currentStart = new DateTime($app['start_time']);
            $diffCurrent = ($currentStart->getTimestamp() - $now->getTimestamp()) / 3600;
            if ($diffCurrent < 24) {
                throw new Exception("Appointments cannot be rescheduled within 24 hours of the scheduled time.");
            }

            // 3. Prepare new times
            $newStartDT = new DateTime($rawNewStartTime);
            $newEndDT = clone $newStartDT;
            $newEndDT->modify('+30 minutes');
            $newStartFmt = $newStartDT->format('Y-m-d H:i:s');
            $newEndFmt = $newEndDT->format('Y-m-d H:i:s');

            // 4. 24-hour check for new appointment
            $diffNew = ($newStartDT->getTimestamp() - $now->getTimestamp()) / 3600;
            if ($diffNew < 24) {
                throw new Exception("New appointment time must be at least 24 hours from now.");
            }

            // 5. Operating hours check
            if ($newStartDT->format('w') == 0) {
                throw new Exception("Clinic is closed on Sundays.");
            }
            $newTime = $newStartDT->format('H:i:s');
            $newEndTime = $newEndDT->format('H:i:s');
            if ($newTime < $app['opening_time'] || $newEndTime > $app['closing_time']) {
                throw new Exception("New time must be within clinic operating hours.");
            }

            // 6. Check doctor availability (overlap)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM appointments
                WHERE doctor_id = ? AND status != 'cancelled' AND id != ?
                AND (start_time < ? AND end_time > ?)
            ");
            $stmt->execute([$app['doctor_id'], $appointmentId, $newEndFmt, $newStartFmt]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("The selected slot is already booked.");
            }

            // 7. Check if doctor is on leave
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM doctor_leaves
                WHERE doctor_id = ?
                AND (? < leave_end_date AND ? > leave_start_date)
            ");
            $stmt->execute([$app['doctor_id'], $newStartFmt, $newEndFmt]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("The doctor is on leave during the selected time.");
            }

            // 8. Check patient overlap
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM appointments
                WHERE patient_id = ? AND status != 'cancelled' AND id != ?
                AND (start_time < ? AND end_time > ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $appointmentId, $newEndFmt, $newStartFmt]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("You already have another appointment scheduled at this time.");
            }

            // 9. Update appointment
            $stmt = $this->db->prepare("
                UPDATE appointments
                SET start_time = ?, end_time = ?, status = 'rescheduled'
                WHERE id = ?
            ");
            $stmt->execute([$newStartFmt, $newEndFmt, $appointmentId]);

            $this->db->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $this->db->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
