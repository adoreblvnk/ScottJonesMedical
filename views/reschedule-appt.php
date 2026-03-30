<?php
// /views/reschedule-appt.php
require_once __DIR__ . '/../includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-lg-12">
            <h1 class="font-display page-title-responsive">Reschedule <span class="text-accent">Appointment</span></h1>
        </div>
    </div>

    <!-- Preact Mount Point -->
    <div id="reschedule-app"></div>
</div>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script type="module">
    import { h, render } from 'preact';
    import htm from 'htm';
    import RescheduleApp from '/js/RescheduleApp.js';

    const html = htm.bind(h);
    const apptId = <?= (int)$appt['id'] ?>;
    const doctorId = <?= (int)$appt['doctor_id'] ?>;
    const doctorName = '<?= addslashes($appt['doctor_name']) ?>';
    const clinicName = '<?= addslashes($appt['clinic_name']) ?>';
    const currentStartTime = '<?= $appt['start_time'] ?>';
    const reason = '<?= addslashes($appt['reason']) ?>';
    const clinicHours = {
        opening_time: '<?= $appt['opening_time'] ?>',
        closing_time: '<?= $appt['closing_time'] ?>'
    };

    render(
        html`<${RescheduleApp} 
            appointmentId=${apptId} 
            doctorId=${doctorId} 
            doctorName="${doctorName}"
            clinicName="${clinicName}"
            currentStartTime="${currentStartTime}"
            reason="${reason}"
            clinicHours=${clinicHours} 
        />`, 
        document.getElementById('reschedule-app')
    );
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
