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
        // --- Auth guard ---
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
            header('Location: /login');
            exit;
        }
 
        // ID comes from the URL path: /patient/reschedule/{id}
        // index.php extracts it and stores it in $GLOBALS['routeParam']
        $apptId    = isset($GLOBALS['routeParam']) ? (int)$GLOBALS['routeParam'] : 0;
        $patientId = $_SESSION['user_id'];
        $error     = '';
        $success   = '';
 
        if (!$apptId) {
            header('Location: /patient/dashboard');
            exit;
        }
 
        // --- Fetch appointment (must belong to this patient, must not be cancelled) ---
        $stmt = $this->db->prepare("
            SELECT a.id, a.start_time, a.end_time, a.status, a.reason,
                   u.full_name AS doctor_name, d.specialty,
                   c.name AS clinic_name, c.opening_time, c.closing_time,
                   d.id AS doctor_id
            FROM   appointments a
            JOIN   doctors  d ON a.doctor_id  = d.id
            JOIN   users    u ON d.user_id    = u.id
            JOIN   clinics  c ON d.clinic_id  = c.id
            WHERE  a.id = ? AND a.patient_id = ? AND a.status != 'cancelled'
        ");
        $stmt->execute([$apptId, $patientId]);
        $appt = $stmt->fetch(PDO::FETCH_ASSOC);
 
        if (!$appt) {
            header('Location: /patient/dashboard?error=appt_not_found');
            exit;
        }
 
        // --- 24-hour lock ---
        $startDT   = new \DateTime($appt['start_time']);
        $now       = new \DateTime();
        $hoursAway = ($startDT->getTimestamp() - $now->getTimestamp()) / 3600;
 
        if ($hoursAway < 24) {
            header('Location: /patient/dashboard?error=too_late');
            exit;
        }
 
        // --- Handle POST ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newStart = htmlspecialchars(trim($_POST['new_start_time'] ?? ''));
 
            if (empty($newStart)) {
                $error = 'Please select a new appointment time.';
            } else {
                try {
                    $newStartDT  = new \DateTime($newStart);
                    $newEndDT    = clone $newStartDT;
                    $newEndDT->modify('+30 minutes');
                    $newStartFmt = $newStartDT->format('Y-m-d H:i:s');
                    $newEndFmt   = $newEndDT->format('Y-m-d H:i:s');
 
                    if ($newStartDT <= $now) {
                        throw new \Exception('New appointment must be in the future.');
                    }
 
                    if (($newStartDT->getTimestamp() - $now->getTimestamp()) / 3600 < 24) {
                        throw new \Exception('New appointment must be at least 24 hours from now.');
                    }
 
                    if ($newStartDT->format('w') === '0') {
                        throw new \Exception('Clinic is closed on Sundays.');
                    }
 
                    $slotTime    = $newStartDT->format('H:i:s');
                    $slotEndTime = $newEndDT->format('H:i:s');
                    if ($slotTime < $appt['opening_time'] || $slotEndTime > $appt['closing_time']) {
                        throw new \Exception(
                            'Appointment must be within clinic hours (' .
                            substr($appt['opening_time'], 0, 5) . ' – ' .
                            substr($appt['closing_time'], 0, 5) . ').'
                        );
                    }
 
                    $stmt2 = $this->db->prepare("
                        SELECT COUNT(*) FROM appointments
                        WHERE  doctor_id = ? AND id != ? AND status != 'cancelled'
                        AND    (start_time < ? AND end_time > ?)
                    ");
                    $stmt2->execute([$appt['doctor_id'], $apptId, $newEndFmt, $newStartFmt]);
                    if ((int)$stmt2->fetchColumn() > 0) {
                        throw new \Exception('That slot is already taken. Please choose another time.');
                    }
 
                    $stmt3 = $this->db->prepare("
                        SELECT COUNT(*) FROM appointments
                        WHERE  patient_id = ? AND id != ? AND status != 'cancelled'
                        AND    (start_time < ? AND end_time > ?)
                    ");
                    $stmt3->execute([$patientId, $apptId, $newEndFmt, $newStartFmt]);
                    if ((int)$stmt3->fetchColumn() > 0) {
                        throw new \Exception('You already have another appointment at that time.');
                    }
 
                    $update = $this->db->prepare("
                        UPDATE appointments
                        SET    start_time = ?, end_time = ?, status = 'rescheduled'
                        WHERE  id = ? AND patient_id = ?
                    ");
                    $update->execute([$newStartFmt, $newEndFmt, $apptId, $patientId]);

                    header('Location: /index.php?route=patient/dashboard&success=rescheduled');

 
                    // Refresh $appt so the view shows the updated time
                    $stmt->execute([$apptId, $patientId]);
                    $appt = $stmt->fetch(PDO::FETCH_ASSOC);
 
                } catch (\Exception $e) {
                    $error = htmlspecialchars($e->getMessage());
                }
            }
        }
 
        // --- Prepare data for the JS slot picker ---
        $bookedStmt = $this->db->prepare("
            SELECT start_time, end_time FROM appointments
            WHERE  doctor_id = ? AND id != ? AND status != 'cancelled'
        ");
        $bookedStmt->execute([$appt['doctor_id'], $apptId]);
        $bookedSlots = $bookedStmt->fetchAll(PDO::FETCH_ASSOC);
 
        $leaveStmt = $this->db->prepare("
            SELECT leave_start_date, leave_end_date FROM doctor_leaves WHERE doctor_id = ?
        ");
        $leaveStmt->execute([$appt['doctor_id']]);
        $leaveRanges = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);
 
        $bookedJson = json_encode($bookedSlots);
        $leaveJson  = json_encode($leaveRanges);
        $openTime   = substr($appt['opening_time'], 0, 5);
        $closeTime  = substr($appt['closing_time'], 0, 5);
 
        require __DIR__ . '/../../views/reschedule-appt.php';
    }
}
