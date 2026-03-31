<?php
// /views/doctor-directory.php
require_once __DIR__ . '/../includes/header.php';
$isPatient = (isset($_SESSION['user_id']) && $_SESSION['role'] === 'patient') ? 'true' : 'false';
// Get the current specialty from the URL, if it exists.
$selectedSpecialty = isset($_GET['specialty']) ? htmlspecialchars($_GET['specialty']) : '';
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
    import { h, render } from 'preact';
    import htm from 'htm';
    import { DoctorDirectory } from '@components/DoctorComponents.js';

    const html = htm.bind(h);
    const doctors = <?= json_encode($doctors) ?>;
    const isPatient = <?= $isPatient ?>;
    const selectedSpecialty = '<?= $selectedSpecialty ?>';
    const allSpecialties = <?= json_encode($all_specialties) ?>;

    render(
        html`<${DoctorDirectory} doctors=${doctors} isPatient=${isPatient} selectedSpecialty=${selectedSpecialty} allSpecialties=${allSpecialties} />`,
        document.getElementById('doctor-directory-app')
    );
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
