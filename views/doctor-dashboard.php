<?php
// /views/doctor-dashboard.php
require_once __DIR__ . '/../includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="font-display">Doctor <span class="text-accent">Dashboard</span></h1>
        <div>
            <span class="font-body fw-bold text-uppercase me-3"><?= htmlspecialchars($doctor['clinic_name']) ?></span>
            <span class="badge bg-dark rounded-0 border-brutal fs-6">Hours: <?= htmlspecialchars($doctor['opening_time']) ?> - <?= htmlspecialchars($doctor['closing_time']) ?></span>
        </div>
    </div>

    <div class="row mb-5 g-5">
        <!-- Calendar Section (Full Width) -->
        <div class="col-lg-12">
            <div class="border-brutal shadow-brutal bg-white p-5 h-100">
                <h2 class="font-display mb-3">Welcome Dr. <?= htmlspecialchars($userName) ?></h2>
                <p class="font-body fs-4">Manage your daily schedule and view patient records. Click and drag across dates in the all-day slot to mark yourself as Away/On Leave.</p>
                
                <div id="calendar-mount" class="mt-5 border-top-brutal pt-5">
                    <div id="doctor-calendar"></div>
                </div>
            </div>
        </div>

        <!-- Analytics Section (Below Calendar) -->
        <div class="col-lg-6 mx-auto">
            <div class="border-brutal shadow-brutal bg-white p-5">
                <h2 class="font-display mb-4 fs-4 border-bottom-brutal pb-2 text-center">Appointment Analytics</h2>
                <?php if(empty($analytics)): ?>
                    <p class="font-body text-muted text-center py-5">No data available yet.</p>
                <?php else: ?>
                    <canvas id="analyticsChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script type="module">
    import { notifications } from '/js/Notifications.js';
    import { modals } from '/js/Modals.js';

    document.addEventListener('DOMContentLoaded', function() {
        <?php if(!empty($analytics)): ?>
        const ctx = document.getElementById('analyticsChart').getContext('2d');
        const analyticsData = <?= json_encode($analytics) ?>;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: analyticsData.map(item => item.reason),
                datasets: [{
                    data: analyticsData.map(item => item.count),
                    backgroundColor: [
                        '#121212', '#0B3B24', '#E63946', '#D4D4D0', '#7A7A7A'
                    ],
                    borderWidth: 2,
                    borderColor: '#121212'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: "'Instrument Serif', serif", size: 16 },
                            color: '#121212'
                        }
                    }
                }
            }
        });
        <?php endif; ?>

        const calendarEl = document.getElementById('doctor-calendar');

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            slotDuration: '00:30:00',
            allDaySlot: true,
            selectable: true,
            selectMirror: true,
            height: 'auto',
            displayEventEnd: false, // Prevents the long "12:30 - 1:00" range
            slotMinTime: '<?= $doctor['opening_time'] ?>',
            slotMaxTime: '<?= $doctor['closing_time'] ?>',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            businessHours: {
                daysOfWeek: [ 1, 2, 3, 4, 5, 6 ],
                startTime: '<?= $doctor['opening_time'] ?>',
                endTime: '<?= $doctor['closing_time'] ?>',
            },
            events: '/api/doctor/schedule',
            
            // Allow setting leaves by dragging across days in the all-day slot or month view
            select: function(info) {
                // 1. Check for overlap with existing leaves
                const events = calendar.getEvents();
                const overlapsLeave = events.some(event => {
                    return event.extendedProps.type === 'leave' && 
                           (info.start < event.end && info.end > event.start);
                });

                if (overlapsLeave) {
                    notifications.error("You have already marked yourself as away during this period.");
                    calendar.unselect();
                    return;
                }

                // If the selection is not 'all day' or spans multiple days in timegrid, prompt for leave
                if (info.allDay) {
                    modals.confirm(`Mark yourself as "Away" from ${info.startStr} to ${info.endStr}?`, async () => {
                        try {
                            const response = await fetch('/api/doctor/leave', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    start_date: info.startStr,
                                    end_date: info.endStr
                                })
                            });
                            
                            const result = await response.json();
                            if (result.success) {
                                notifications.success("Leave marked successfully.");
                                calendar.refetchEvents();
                            } else {
                                notifications.error(result.message);
                            }
                        } catch(err) {
                            notifications.error("Network error.");
                        }
                    });
                }
                calendar.unselect();
            },

            eventClick: function(info) {
                if (info.event.extendedProps.type === 'appointment') {
                    const props = info.event.extendedProps;
                    modals.info('Appointment Details', `<strong>Patient:</strong> ${props.patient_name}<br><br><strong>Reason:</strong> ${props.reason}<br><br><strong>Notes:</strong><br>${props.notes || 'None provided.'}`);
                } else if (info.event.extendedProps.type === 'leave') {
                    modals.confirm("Do you want to cancel this leave?", async () => {
                        try {
                            const response = await fetch('/api/doctor/leave/cancel', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    leave_id: info.event.id.replace('leave_', '')
                                })
                            });
                            
                            const result = await response.json();
                            if (result.success) {
                                notifications.success("Leave cancelled.");
                                calendar.refetchEvents();
                            } else {
                                notifications.error(result.message);
                            }
                        } catch(err) {
                            notifications.error("Network error.");
                        }
                    });
                }
            }
        });

        calendar.render();
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
