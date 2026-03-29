<?php
// /views/reschedule-appt.php
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container mt-5">
    <section class="border-brutal shadow-brutal bg-white p-4">
        <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3 text-danger">
            Reschedule Appointment
        </h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger border-brutal shadow-brutal">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success border-brutal shadow-brutal">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <p class="mb-3 font-body">
            <strong>Doctor:</strong> Dr. <?= htmlspecialchars($appt['doctor_name']) ?> (<?= htmlspecialchars($appt['specialty']) ?>)<br>
            <strong>Clinic:</strong> <?= htmlspecialchars($appt['clinic_name']) ?><br>
            <strong>Current Time:</strong> <?= date('l, d M Y g:i A', strtotime($appt['start_time'])) ?><br>
            <strong>Reason:</strong> <?= htmlspecialchars($appt['reason']) ?>
        </p>

        <form method="post" class="font-body">
            <div class="mb-3">
                <label for="new_start_time" class="form-label fw-bold">Select New Appointment Time</label>
                <input type="datetime-local" class="form-control border-brutal" id="new_start_time" name="new_start_time" step="1800" required>
                <small class="form-text text-muted">
                    Must be at least 24 hours from now and within clinic hours (<?= $openTime ?> – <?= $closeTime ?>).
                </small>
            </div>
            <button type="submit" class="btn btn-brutal bg-danger text-white px-4 py-2">
                Reschedule
            </button>
            <a href="/index.php?route=patient/dashboard" class="btn btn-brutal bg-dark text-white px-4 py-2 ms-2">
                Back to Dashboard
            </a>
        </form>
    </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
