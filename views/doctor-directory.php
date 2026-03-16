<?php
// /views/doctor-directory.php
require_once __DIR__ . '/../includes/header.php';
$isPatient = (isset($_SESSION['user_id']) && $_SESSION['role'] === 'patient') ? 'true' : 'false';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <h1 class="font-display">Our <span class="text-accent">Specialists</span></h1>
        <p class="font-body fs-4 max-w-2xl mx-auto">Browse our directory of world-class medical professionals.</p>
    </div>

    <!-- Preact Mount Point -->
    <div id="doctor-directory-app"></div>
</div>

<script type="module">
    import { h, render } from 'https://unpkg.com/preact?module';
    import htm from 'https://unpkg.com/htm?module';
    import { DoctorDirectory } from '/js/DoctorComponents.js';

    const html = htm.bind(h);
    const doctors = <?= json_encode($doctors) ?>;
    const isPatient = <?= $isPatient ?>;

    render(
        html`<${DoctorDirectory} doctors=${doctors} isPatient=${isPatient} />`, 
        document.getElementById('doctor-directory-app')
    );
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
