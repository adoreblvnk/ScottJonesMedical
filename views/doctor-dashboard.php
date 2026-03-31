<?php
// /views/doctor-dashboard.php
require_once __DIR__ . '/../includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />

<div class="container py-5">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-5 gap-4">
        <h1 class="font-display mb-0">Doctor <span class="text-accent">Dashboard</span></h1>
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            <a href="/doctor/blogs" class="btn-brutal text-decoration-none text-center">Manage Blogs</a>
            <span class="font-body fw-bold text-uppercase text-center text-md-start"><?= htmlspecialchars($doctor['clinic_name']) ?></span>
            <span class="badge bg-dark rounded-0 border-brutal fs-6 text-center text-md-start">Hours: <?= htmlspecialchars($doctor['opening_time']) ?> - <?= htmlspecialchars($doctor['closing_time']) ?></span>
        </div>
    </div>

    <!-- Preact Mount Point -->
    <div id="doctor-dashboard-app"></div>
</div>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script type="module">
    import { h, render } from 'preact';
    import htm from 'htm';
    import DoctorDashboard from '@components/DoctorDashboard.js';

    const html = htm.bind(h);
    const doctor = <?= json_encode($doctor) ?>;
    const userName = <?= json_encode($userName) ?>;
    const analytics = <?= json_encode($analytics) ?>;
    const stats = {
        todayCount: <?= json_encode($todayCount) ?>,
        patientCount: <?= json_encode($patientCount) ?>
    };

    render(
        html`<${DoctorDashboard} doctor=${doctor} userName=${userName} analytics=${analytics} stats=${stats} />`, 
        document.getElementById('doctor-dashboard-app')
    );
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
