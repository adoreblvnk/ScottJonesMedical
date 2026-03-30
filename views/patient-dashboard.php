<?php
// /views/patient-dashboard.php
require_once __DIR__ . '/../includes/header.php';
?>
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

<style>
    .table thead th { border-bottom: 2px solid var(--color-obsidian); }
    .table td { border-bottom: 1px solid var(--color-obsidian); padding: 1.5rem 0.75rem; }
    .badge { border-radius: 0; background: var(--color-alabaster); }
    .dropdown-item:hover { background-color: var(--color-safety-vermilion); color: white; }

    @media (max-width: 991.98px) {
        .patient-dashboard-header h1 {
            font-size: clamp(2rem, 10vw, 2.9rem);
            line-height: 1.05;
        }

        .patient-dashboard-actions .btn-brutal {
            width: 100%;
        }

        .table td,
        .table th {
            white-space: nowrap;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
