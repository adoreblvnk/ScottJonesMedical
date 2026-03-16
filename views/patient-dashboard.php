<?php
// /views/patient-dashboard.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="font-display">Patient <span class="text-accent">Dashboard</span></h1>
        <a href="/directory" class="btn-brutal btn-brutal-primary">Book New Consultation</a>
    </div>

    <div class="row g-5">
        <!-- Upcoming Appointments -->
        <div class="col-lg-12">
            <section class="border-brutal shadow-brutal bg-white p-4">
                <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Upcoming Appointments</h2>
                <?php if (empty($upcoming)): ?>
                    <p class="font-body text-muted py-4 text-center">No upcoming appointments scheduled.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="font-display text-uppercase small">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Doctor</th>
                                    <th>Clinic</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody class="font-body">
                                <?php foreach ($upcoming as $app): ?>
                                    <tr>
                                        <td class="fw-bold"><?= date('D, d M Y, H:i', strtotime($app['start_time'])) ?></td>
                                        <td>Dr. <?= htmlspecialchars($app['doctor_name']) ?></td>
                                        <td><?= htmlspecialchars($app['clinic_name']) ?></td>
                                        <td><span class="badge border-brutal text-dark fw-bold"><?= htmlspecialchars($app['reason']) ?></span></td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn-brutal px-3 py-1 small dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    Manage
                                                </button>
                                                <ul class="dropdown-menu border-brutal shadow-brutal rounded-0">
                                                    <li><a class="dropdown-item font-display text-uppercase small py-2" href="#" onclick="cancelAppointment(<?= $app['id'] ?>)">Cancel Appointment</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Past Appointments -->
        <div class="col-lg-12 mt-5">
            <section class="border-brutal shadow-brutal bg-white p-4">
                <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Past & Cancelled</h2>
                <?php if (empty($past)): ?>
                    <p class="font-body text-muted py-4 text-center">No history found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="font-display text-uppercase small text-muted">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Doctor</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody class="font-body text-muted">
                                <?php foreach ($past as $app): ?>
                                    <tr>
                                        <td><?= date('d M Y, H:i', strtotime($app['start_time'])) ?></td>
                                        <td>Dr. <?= htmlspecialchars($app['doctor_name']) ?></td>
                                        <td><?= htmlspecialchars($app['reason']) ?></td>
                                        <td>
                                            <span class="text-uppercase small fw-bold <?= $app['status'] === 'cancelled' ? 'text-danger' : '' ?>">
                                                <?= htmlspecialchars($app['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>

<script type="module">
    import { notifications } from '/js/Notifications.js';
    import { modals } from '/js/Modals.js';

    window.cancelAppointment = function(id) {
        modals.confirm('Are you sure you want to cancel this appointment?', async () => {
            try {
                const response = await fetch('/api/appointments/cancel', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ appointment_id: id })
                });

                const result = await response.json();
                if (result.success) {
                    notifications.success('Appointment cancelled successfully.');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    notifications.error(result.message);
                }
            } catch (err) {
                notifications.error('A network error occurred.');
            }
        });
    };
</script>

<style>
    .table thead th { border-bottom: 2px solid var(--color-obsidian); }
    .table td { border-bottom: 1px solid var(--color-obsidian); padding: 1.5rem 0.75rem; }
    .badge { border-radius: 0; background: var(--color-alabaster); }
    .dropdown-item:hover { background-color: var(--color-safety-vermilion); color: white; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
