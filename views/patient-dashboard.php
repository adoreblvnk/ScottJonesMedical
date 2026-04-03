
<?php if (isset($_GET['success']) && $_GET['success'] === 'rescheduled'): ?>
    <div class="notification-container">
        <div class="brutal-toast success" id="reschedule-success">
            <div class="brutal-toast-content">Appointment successfully rescheduled.</div>
        </div>
    </div>
    <script>
        setTimeout(() => {
            const toast = document.getElementById('reschedule-success');
            if (toast) {
                toast.style.animation = 'fadeOut 0.5s forwards';
                setTimeout(() => toast.remove(), 500);
            }
        }, 4000);
    </script>
<?php endif; ?>

<div class="container py-5">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-5 patient-dashboard-header">
        <h1 class="font-display mb-0">Patient <span class="text-accent">Dashboard</span></h1>
        <div class="d-flex flex-column flex-sm-row gap-2 w-100 w-lg-auto patient-dashboard-actions">
            <a href="/patient/profile" class="btn-brutal text-decoration-none text-center">My Profile</a>
            <a href="/directory" class="btn-brutal btn-brutal-primary text-center">Book New Consultation</a>
        </div>
    </div>

    <!-- Preact Mount Point -->
    <div id="patient-dashboard-app"></div>
</div>

<script type="module">
    import { h, render } from 'preact';
    import htm from 'htm';
    import PatientDashboard from '@components/PatientDashboard.js';

    const html = htm.bind(h);
    const upcoming = <?= json_encode($upcoming) ?>;
    const past = <?= json_encode($past) ?>;

    render(
        html`<${PatientDashboard} upcoming=${upcoming} past=${past} />`, 
        document.getElementById('patient-dashboard-app')
    );
</script>



