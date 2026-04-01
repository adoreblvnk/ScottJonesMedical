<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;
use Exception;
use DateTime;

class AppointmentController extends BaseController {

    public function getBookedSlots(): void {
        $doctorId = $_GET['doctor_id'] ?? null;
        if (!$doctorId) $this->json([]);

        try {
            $stmt = $this->db->prepare("SELECT patient_id, start_time as start, end_time as end FROM appointments WHERE doctor_id = ? AND status != 'cancelled'");
            $stmt->execute([$doctorId]);
            $bookedEvents = array_map(fn($app) => [
                'start' => str_replace(' ', 'T', $app['start']), 
                'end' => str_replace(' ', 'T', $app['end']), 
                'title' => 'Booked',
                'color' => '#121212', 'textColor' => '#F4F4F0',
                'extendedProps' => ['isOwn' => (isset($_SESSION['user_id']) && $app['patient_id'] == $_SESSION['user_id'])]
            ], $stmt->fetchAll());

            $stmt = $this->db->prepare("SELECT leave_start_date as start, leave_end_date as end FROM doctor_leaves WHERE doctor_id = ?");
            $stmt->execute([$doctorId]);
            $leaveEvents = array_map(fn($leave) => [
                'start' => $leave['start'], 'end' => $leave['end'], 'allDay' => true,
                'color' => '#E63946', 'textColor' => '#F4F4F0', 'title' => 'Doctor Away', 'extendedProps' => ['type' => 'leave']
            ], $stmt->fetchAll());

            $this->json(array_merge($bookedEvents, $leaveEvents));
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function create(): void {
        $this->requirePost(true);
        $this->requireRole('patient', true);
         $this->verifyCsrfToken(); //CSRF

        $input = $this->getJsonInput();
        $doctorId = $input['doctor_id'] ?? null;
        $start = $input['start_time'] ?? null;
        $reason = htmlspecialchars($input['reason'] ?? '');
        $notes = htmlspecialchars($input['notes'] ?? '');
        
        if (!$doctorId || !$start || !$reason) $this->json(['success' => false, 'message' => 'Missing data (Reason is required)']);

        try {
            $startDT = new \DateTime($start);
            $endDT = (clone $startDT)->modify('+30 minutes');
            $startTime = $startDT->format('Y-m-d H:i:s');
            $endTime = $endDT->format('Y-m-d H:i:s');

            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT c.opening_time, c.closing_time FROM doctors d JOIN clinics c ON d.clinic_id = c.id WHERE d.id = ?");
            $stmt->execute([$doctorId]);
            $clinic = $stmt->fetch();
            if (!$clinic) throw new Exception("Doctor or Clinic not found.");

            if ($startDT < new \DateTime()) throw new Exception("Cannot book in the past.");
            if ($startDT->format('w') == 0) throw new Exception("Closed on Sundays.");
            if ($startDT->format('H:i:s') < $clinic['opening_time'] || $endDT->format('H:i:s') > $clinic['closing_time']) throw new Exception("Must be within operating hours.");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status != 'cancelled' AND (start_time < ? AND end_time > ?)");
            $stmt->execute([$_SESSION['user_id'], $endTime, $startTime]);
            if ($stmt->fetchColumn() > 0) throw new Exception("You already have an appointment at this time.");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status != 'cancelled' AND (start_time < ? AND end_time > ?) FOR UPDATE");
            $stmt->execute([$doctorId, $endTime, $startTime]);
            if ($stmt->fetchColumn() > 0) throw new Exception("This slot is already booked.");

            $stmt = $this->db->prepare("INSERT INTO appointments (patient_id, doctor_id, start_time, end_time, status, reason, notes) VALUES (?, ?, ?, ?, 'booked', ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $doctorId, $startTime, $endTime, $reason, $notes]);

            $this->db->commit();
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function cancel(): void {
        $this->requirePost(true);
        $this->requireRole('patient', true);
        $input = $this->getJsonInput();
        $id = $input['appointment_id'] ?? null;
        if (!$id) $this->json(['success' => false, 'message' => 'Missing ID']);

        try {
            $stmt = $this->db->prepare("SELECT start_time FROM appointments WHERE id = ? AND patient_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            $app = $stmt->fetch();
            if (!$app) $this->json(['success' => false, 'message' => 'Not found']);

            $start = new \DateTime($app['start_time']);
            $now = new \DateTime();
            $hours = ($start->getTimestamp() - $now->getTimestamp()) / 3600;

            if ($start < $now) $this->json(['success' => false, 'message' => 'Cannot cancel past appointments']);
            if ($hours < 24) $this->json(['success' => false, 'message' => 'Must cancel 24h in advance.']);

            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$id]);
            $this->json(['success' => true]);
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => 'Error'], 500);
        }
    }

    public function reschedule(): void {
        $this->requirePost(true);
        $this->requireRole('patient', true);
        $this->verifyCsrfToken(true); //CSRF

        $input = $this->getJsonInput();
        $id = $input['appointment_id'] ?? null;
        $newStart = $input['new_start_time'] ?? null;
        if (!$id || !$newStart) $this->json(['success' => false, 'message' => 'Missing data']);

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("SELECT a.*, c.opening_time, c.closing_time FROM appointments a JOIN doctors d ON a.doctor_id = d.id JOIN clinics c ON d.clinic_id = c.id WHERE a.id = ? AND a.patient_id = ? AND a.status != 'cancelled' FOR UPDATE");
            $stmt->execute([$id, $_SESSION['user_id']]);
            $app = $stmt->fetch();
            if (!$app) throw new Exception("Not found.");

            $now = new \DateTime();
            if (((new \DateTime($app['start_time']))->getTimestamp() - $now->getTimestamp()) / 3600 < 24) throw new Exception("Cannot reschedule within 24h.");

            $newStartDT = new \DateTime($newStart);
            $newEndDT = (clone $newStartDT)->modify('+30 minutes');
            if (($newStartDT->getTimestamp() - $now->getTimestamp()) / 3600 < 24) throw new Exception("New time must be 24h away.");

            if ($newStartDT->format('w') == 0) throw new Exception("Closed on Sundays.");
            if ($newStartDT->format('H:i:s') < $app['opening_time'] || $newEndDT->format('H:i:s') > $app['closing_time']) throw new Exception("Outside operating hours.");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status != 'cancelled' AND id != ? AND (start_time < ? AND end_time > ?)");
            $stmt->execute([$app['doctor_id'], $id, $newEndDT->format('Y-m-d H:i:s'), $newStartDT->format('Y-m-d H:i:s')]);
            if ($stmt->fetchColumn() > 0) throw new Exception("Slot booked.");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status != 'cancelled' AND id != ? AND (start_time < ? AND end_time > ?)");
            $stmt->execute([$_SESSION['user_id'], $id, $newEndDT->format('Y-m-d H:i:s'), $newStartDT->format('Y-m-d H:i:s')]);
            if ($stmt->fetchColumn() > 0) throw new Exception("Overlap.");

            $stmt = $this->db->prepare("UPDATE appointments SET start_time = ?, end_time = ?, status = 'rescheduled' WHERE id = ?");
            $stmt->execute([$newStartDT->format('Y-m-d H:i:s'), $newEndDT->format('Y-m-d H:i:s'), $id]);

            $this->db->commit();
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
