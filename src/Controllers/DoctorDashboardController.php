<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class DoctorDashboardController extends BaseController {

    private function getDoctorId(): ?int {
        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctorId = $stmt->fetchColumn();
        return $doctorId ? (int)$doctorId : null;
    }


    public function dashboard(): void {
        $this->requireRole('doctor');
        $userName = $_SESSION['full_name'];

        $stmt = $this->db->prepare("
            SELECT d.id, c.name as clinic_name, c.opening_time, c.closing_time
            FROM doctors d 
            JOIN clinics c ON d.clinic_id = c.id 
            WHERE d.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();

        if (!$doctor) {
            die("Error: Doctor profile not found.");
        }

        // Fetch Analytics Data
        $stmt = $this->db->prepare("
            SELECT reason, COUNT(*) as count 
            FROM appointments 
            WHERE doctor_id = ? AND status != 'cancelled' 
            GROUP BY reason
        ");
        $stmt->execute([$doctor['id']]);
        $analytics = $stmt->fetchAll();

        // Today's Count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'booked' AND DATE(start_time) = CURDATE()");
        $stmt->execute([$doctor['id']]);
        $todayCount = $stmt->fetchColumn();

        // Patient Count
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?");
        $stmt->execute([$doctor['id']]);
        $patientCount = $stmt->fetchColumn();

        $this->render('doctor-dashboard', compact('userName', 'doctor', 'analytics', 'todayCount', 'patientCount'));
    }

    public function getSchedule(): void {
        $this->requireRole('doctor', true);

        try {
            $doctorId = $this->getDoctorId();

            $stmt = $this->db->prepare("
                SELECT a.id, a.patient_id, a.start_time as start, a.end_time as end, a.reason, a.notes, u.full_name as patient_name
                FROM appointments a JOIN users u ON a.patient_id = u.id
                WHERE a.doctor_id = ? AND a.status != 'cancelled'
            ");
            $stmt->execute([$doctorId]);
            $bookedEvents = array_map(fn($app) => [
                'id' => 'app_' . $app['id'], 
                'start' => str_replace(' ', 'T', $app['start']), 
                'end' => str_replace(' ', 'T', $app['end']),
                'title' => htmlspecialchars($app['patient_name']), 'color' => '#0B3B24', 'textColor' => '#F4F4F0',
                'extendedProps' => ['type' => 'appointment', 'patient_id' => $app['patient_id'], 'patient_name' => $app['patient_name'], 'reason' => $app['reason'], 'notes' => $app['notes']]
            ], $stmt->fetchAll());

            $stmt = $this->db->prepare("SELECT id, leave_start_date as start, leave_end_date as end FROM doctor_leaves WHERE doctor_id = ?");
            $stmt->execute([$doctorId]);
            $leaveEvents = array_map(fn($leave) => [
                'id' => 'leave_' . $leave['id'], 'start' => $leave['start'], 'end' => $leave['end'], 
                'allDay' => true, 'color' => '#E63946', 'textColor' => '#F4F4F0', 'title' => 'Away/On Leave', 'extendedProps' => ['type' => 'leave']
            ], $stmt->fetchAll());

            $this->json(array_merge($bookedEvents, $leaveEvents));
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function setLeave(): void {
        $this->requirePost(true);
        $this->requireRole('doctor', true);
        $this->verifyCsrfToken(true); //CSRF

        $input = $this->getJsonInput();
        $start = $input['start_date'] ?? null;
        $end = $input['end_date'] ?? null;

        if (!$start || !$end) $this->json(['success' => false, 'message' => 'Missing dates']);

        // Check if start date is in the past
        if (strtotime($start) < strtotime(date('Y-m-d'))) {
            $this->json(['success' => false, 'message' => 'Cannot mark leave for past dates.']);
        }

        try {
            $doctorId = $this->getDoctorId();

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM doctor_leaves WHERE doctor_id = ? AND (leave_start_date < ? AND leave_end_date > ?)");
            $stmt->execute([$doctorId, $end, $start]);
            if ($stmt->fetchColumn() > 0) $this->json(['success' => false, 'message' => 'Overlapping leave exists.']);

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status != 'cancelled' AND (start_time < ? AND end_time > ?)");
            $stmt->execute([$doctorId, $end, $start]);
            if ($stmt->fetchColumn() > 0) $this->json(['success' => false, 'message' => 'Active appointments exist in this range.']);

            $stmt = $this->db->prepare("INSERT INTO doctor_leaves (doctor_id, leave_start_date, leave_end_date) VALUES (?, ?, ?)");
            $stmt->execute([$doctorId, $start, $end]);
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    public function cancelAppointment(): void {
        $this->requirePost(true);
        $this->requireRole('doctor', true);
        $this->verifyCsrfToken(true); //CSRF

        $input = $this->getJsonInput();
        $id = $input['appointment_id'] ?? null;
        if (!$id) $this->json(['success' => false, 'message' => 'Missing ID']);

        try {
            $doctorId = $this->getDoctorId();

            $stmt = $this->db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$id, $doctorId]);
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    public function cancelLeave(): void {
        $this->requirePost(true);
        $this->requireRole('doctor', true);
        $this->verifyCsrfToken(true); //CSRF

        $input = $this->getJsonInput();
        $id = $input['leave_id'] ?? null;
        if (!$id) $this->json(['success' => false, 'message' => 'Missing ID']);

        try {
            $doctorId = $this->getDoctorId();

            $stmt = $this->db->prepare("SELECT leave_end_date FROM doctor_leaves WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$id, $doctorId]);
            $leaveEnd = $stmt->fetchColumn();

            if (!$leaveEnd) {
                $this->json(['success' => false, 'message' => 'Leave record not found.']);
            }

            if (strtotime($leaveEnd) < strtotime(date('Y-m-d'))) {
                $this->json(['success' => false, 'message' => 'Cannot cancel past leave periods.']);
            }

            $stmt = $this->db->prepare("DELETE FROM doctor_leaves WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$id, $doctorId]);
            $this->json(['success' => true]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }
}
