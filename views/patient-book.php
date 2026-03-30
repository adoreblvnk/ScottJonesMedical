<?php
// /views/patient-book.php
require_once __DIR__ . '/../includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-lg-12">
            <h1 class="font-display page-title-responsive">Book <span class="text-accent">Appointment</span></h1>
            <p class="font-body fs-4 page-subtitle-responsive">Consultation with <strong><?= htmlspecialchars($doctor['full_name']) ?></strong> at <strong><?= htmlspecialchars($doctor['clinic_name']) ?></strong></p>
        </div>
    </div>

    <!-- Preact Mount Point -->
    <div id="booking-app"></div>
</div>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script type="module">
    import { h, render } from 'preact';
    import htm from 'htm';
    import BookingApp from '@components/BookingApp.js';

    const html = htm.bind(h);
    const doctorId = <?= (int)$doctorId ?>;
    const clinicHours = {
        opening_time: '<?= $doctor['opening_time'] ?>',
        closing_time: '<?= $doctor['closing_time'] ?>'
    };

    render(
        html`<${BookingApp} doctorId=${doctorId} clinicHours=${clinicHours} />`, 
        document.getElementById('booking-app')
    );
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
