import { notifications } from './Notifications.js';

export function initBookingCalendar(doctorId, calendarEl, selectionInfo, timeDisplay, confirmBtn, clearBtn, clinicHours) {
    let selectedSlot = null;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        slotDuration: '00:30:00',
        allDaySlot: false,
        selectable: true,
        height: 'auto',
        slotMinTime: clinicHours.opening_time,
        slotMaxTime: clinicHours.closing_time,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,timeGridDay'
        },
        businessHours: {
            daysOfWeek: [ 1, 2, 3, 4, 5, 6 ],
            startTime: clinicHours.opening_time,
            endTime: clinicHours.closing_time,
        },
        selectConstraint: 'businessHours',
        events: '/api/appointments?doctor_id=' + doctorId,
        eventClick: function(info) {
            if (info.event.extendedProps.type === 'leave') {
                notifications.error("The doctor is unavailable on this day.");
                return;
            }
            
            if (info.event.extendedProps.isOwn) {
                notifications.error("You have already booked this slot.");
            } else {
                notifications.error("This slot is already booked by another patient.");
            }
        },
        select: function(info) {
            const duration = (info.end - info.start) / (1000 * 60);
            if (duration !== 30) {
                calendar.unselect();
                notifications.error("Please select exactly one 30-minute slot.");
                return;
            }

            if (info.start < new Date()) {
                calendar.unselect();
                notifications.error("You cannot book appointments in the past.");
                return;
            }

            selectedSlot = info.startStr;
            timeDisplay.textContent = new Date(info.start).toLocaleString('en-SG', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            selectionInfo.classList.remove('d-none');
        }
    });

    calendar.render();

    clearBtn.addEventListener('click', function() {
        selectedSlot = null;
        selectionInfo.classList.add('d-none');
        calendar.unselect();
    });

    confirmBtn.addEventListener('click', async function() {
        if (!selectedSlot) return;

        const reason = document.getElementById('appointment-reason').value;
        const notes = document.getElementById('appointment-notes').value;

        if (!reason) {
            notifications.error('Please select a reason for your visit.');
            return;
        }

        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Booking...';

        try {
            const response = await fetch('/api/appointments/book', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                body: JSON.stringify({
                    doctor_id: doctorId,
                    start_time: selectedSlot,
                    reason: reason,
                    notes: notes
                })
            });

            const result = await response.json();
            if (result.success) {
                notifications.success('Booking Successful! Redirecting...');
                setTimeout(() => {
                    window.location.href = '/patient/dashboard';
                }, 1500);
            } else {
                notifications.error(result.message);
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm Booking';
            }
        } catch (err) {
            notifications.error('A network error occurred.');
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Confirm Booking';
        }
    });

    return calendar;
}
