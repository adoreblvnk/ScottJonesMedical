import { h, Component, createRef } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';

const html = htm.bind(h);

export default class RescheduleApp extends Component {
    constructor(props) {
        super(props);
        this.calendarRef = createRef();
        this.calendar = null;
        this.state = {
            selectedSlot: null,
            isRescheduling: false
        };
    }

    componentDidMount() {
        this.initCalendar();
    }

    initCalendar() {
        const { doctorId, clinicHours, appointmentId } = this.props;
        const calendarEl = this.calendarRef.current;

        this.calendar = new FullCalendar.Calendar(calendarEl, {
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
            
            eventClick: (info) => {
                if (info.event.extendedProps.type === 'leave') {
                    notifications.error("The doctor is unavailable on this day.");
                    return;
                }
                
                if (info.event.extendedProps.isOwn) {
                    notifications.error("This is your currently booked slot.");
                } else {
                    notifications.error("This slot is already booked by another patient.");
                }
            },
            
            select: (info) => {
                const duration = (info.end - info.start) / (1000 * 60);
                if (duration !== 30) {
                    this.calendar.unselect();
                    notifications.error("Please select exactly one 30-minute slot.");
                    return;
                }

                if (info.start < new Date()) {
                    this.calendar.unselect();
                    notifications.error("You cannot reschedule to a past time.");
                    return;
                }

                // 24 hour check on client side for better UX
                const now = new Date();
                const diff = (info.start - now) / (1000 * 60 * 60);
                if (diff < 24) {
                    this.calendar.unselect();
                    notifications.error("New appointment time must be at least 24 hours from now.");
                    return;
                }

                this.setState({ selectedSlot: info.startStr });
            }
        });

        this.calendar.render();
    }

    handleClear = () => {
        this.setState({ selectedSlot: null });
        this.calendar.unselect();
    }

    handleConfirm = async () => {
        const { selectedSlot } = this.state;
        const { appointmentId } = this.props;

        if (!selectedSlot) return;

        modals.confirm('Are you sure you want to reschedule this appointment to ' + this.formatSelectedTime(selectedSlot) + '?', async () => {
            this.setState({ isRescheduling: true });

            try {
                const response = await fetch('/api/appointments/reschedule', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json', 
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
                    },
                    body: JSON.stringify({
                        appointment_id: appointmentId,
                        new_start_time: selectedSlot
                    })
                });

                const result = await response.json();
                if (result.success) {
                    notifications.success('Reschedule Successful! Redirecting...');
                    setTimeout(() => {
                        window.location.href = '/index.php?route=patient/dashboard&success=rescheduled';
                    }, 1500);
                } else {
                    notifications.error(result.message);
                    this.setState({ isRescheduling: false });
                }
            } catch (err) {
                notifications.error('A network error occurred.');
                this.setState({ isRescheduling: false });
            }
        });
    }

    formatSelectedTime(dateString) {
        if (!dateString) return '';
        return new Date(dateString).toLocaleString('en-SG', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    }

    render() {
        const { selectedSlot, isRescheduling } = this.state;
        const { doctorName, clinicName, currentStartTime, reason } = this.props;

        return html`
            <div class="row g-5">
                <!-- Left Column: Appointment Info -->
                <div class="col-lg-4">
                    <div class="border-brutal shadow-brutal bg-white p-4 sticky-top" style="top: 2rem; z-index: 10;">
                        <h2 class="font-display mb-4 fs-3">Reschedule Request</h2>
                        
                        <div class="mb-4 font-body">
                            <p class="mb-1"><strong>Doctor:</strong> Dr. ${doctorName}</p>
                            <p class="mb-1"><strong>Clinic:</strong> ${clinicName}</p>
                            <p class="mb-1"><strong>Current Time:</strong> ${this.formatSelectedTime(currentStartTime)}</p>
                            <p class="mb-0"><strong>Reason:</strong> ${reason}</p>
                        </div>

                        <div class="alert alert-info border-brutal font-body small mb-4">
                            Appointments must be rescheduled at least 24 hours in advance.
                        </div>

                        ${selectedSlot ? html`
                            <div id="selection-info" class="border-top-brutal pt-4">
                                <h3 class="font-display fs-4">New Slot</h3>
                                <p class="font-body fs-5 text-accent fw-bold">${this.formatSelectedTime(selectedSlot)}</p>
                                <div class="mt-4 d-grid gap-2">
                                    <button 
                                        id="confirm-reschedule-btn" 
                                        class="btn-brutal btn-brutal-primary fs-5"
                                        onClick=${this.handleConfirm}
                                        disabled=${isRescheduling}
                                    >
                                        ${isRescheduling ? 'Processing...' : 'Confirm Reschedule'}
                                    </button>
                                    <button 
                                        id="clear-selection-btn" 
                                        class="btn-brutal"
                                        onClick=${this.handleClear}
                                        disabled=${isRescheduling}
                                    >
                                        Clear Selection
                                    </button>
                                </div>
                            </div>
                        ` : html`
                            <div id="no-selection-msg" class="font-body text-muted mt-4">
                                <p>Please select an available 30-minute slot from the calendar on the right to reschedule your appointment.</p>
                            </div>
                        `}

                        <div class="mt-4 pt-4 border-top-brutal text-center">
                             <a href="/index.php?route=patient/dashboard" class="text-dark font-display text-uppercase small">Back to Dashboard</a>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Calendar -->
                <div class="col-lg-8">
                    <div class="border-brutal shadow-brutal bg-white p-4">
                        <div ref=${this.calendarRef}></div>
                    </div>
                </div>
            </div>
        `;
    }
}
