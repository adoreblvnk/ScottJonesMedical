<?php
// /views/patient-book.php
require_once __DIR__ . '/../includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-lg-12">
            <h1 class="font-display">Book <span class="text-accent">Appointment</span></h1>
            <p class="font-body fs-4">Consultation with <strong><?= htmlspecialchars($doctor['full_name']) ?></strong> at <strong><?= htmlspecialchars($doctor['clinic_name']) ?></strong></p>
        </div>
    </div>

    <div class="row g-5">
        <!-- Left Column: Appointment Form -->
        <div class="col-lg-4">
            <div class="border-brutal shadow-brutal bg-white p-4 sticky-top" style="top: 2rem; z-index: 10;">
                <h2 class="font-display mb-4 fs-3">Appointment Details</h2>
                
                <div class="mb-4">
                    <label for="appointment-reason">Reason for Visit</label>
                    <select id="appointment-reason" class="form-control form-control-brutal w-100" required>
                        <option value="">Select a reason...</option>
                        <option value="General Consultation">General Consultation</option>
                        <option value="Follow-up Visit">Follow-up Visit</option>
                        <option value="Acute Illness">Acute Illness (Fever, Pain, etc.)</option>
                        <option value="Specialist Referral">Specialist Referral</option>
                        <option value="Medical Report">Medical Report</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="appointment-notes">Additional Notes (Optional)</label>
                    <textarea id="appointment-notes" class="form-control form-control-brutal w-100" rows="3" placeholder="Briefly describe your symptoms or concerns..."></textarea>
                </div>

                <div id="selection-info" class="border-top-brutal pt-4 d-none">
                    <h3 class="font-display fs-4">Selected Slot</h3>
                    <p class="font-body fs-5 text-accent fw-bold" id="selected-time-display"></p>
                    <div class="mt-4 d-grid gap-2">
                        <button id="confirm-booking-btn" class="btn-brutal btn-brutal-primary fs-5">Confirm Booking</button>
                        <button id="clear-selection-btn" class="btn-brutal">Clear Selection</button>
                    </div>
                </div>
                
                <div id="no-selection-msg" class="font-body text-muted mt-4">
                    <p>Please select an available 30-minute slot from the calendar on the right to proceed.</p>
                </div>
            </div>
        </div>

        <!-- Right Column: Calendar -->
        <div class="col-lg-8">
            <div class="border-brutal shadow-brutal bg-white p-4">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
</div>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script type="module">
    import { initBookingCalendar } from '/js/BookingGrid.js';
    
    document.addEventListener('DOMContentLoaded', function() {
        const clinicHours = {
            opening_time: '<?= $doctor['opening_time'] ?>',
            closing_time: '<?= $doctor['closing_time'] ?>'
        };

        initBookingCalendar(
            <?= (int)$doctorId ?>,
            document.getElementById('calendar'),
            document.getElementById('selection-info'),
            document.getElementById('selected-time-display'),
            document.getElementById('confirm-booking-btn'),
            document.getElementById('clear-selection-btn'),
            clinicHours
        );

        // Hide/Show message logic
        const observer = new MutationObserver(function(mutations) {
            const selectionInfo = document.getElementById('selection-info');
            const noSelectionMsg = document.getElementById('no-selection-msg');
            if (selectionInfo.classList.contains('d-none')) {
                noSelectionMsg.classList.remove('d-none');
            } else {
                noSelectionMsg.classList.add('d-none');
            }
        });
        observer.observe(document.getElementById('selection-info'), { attributes: true, attributeFilter: ['class'] });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
