import { h, Component, createRef } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';

const html = htm.bind(h);

export default class BookingApp extends Component {
    constructor(props) {
        super(props);
        this.calendarRef = createRef();
        this.calendar = null;
        this.state = {
            selectedSlot: null,
            reason: '',
            notes: '',
            isBooking: false
        };
    }

    componentDidMount() {
        this.initCalendar();
    }

    initCalendar() {
        const { doctorId, clinicHours } = this.props;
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
                    notifications.error("You have already booked this slot.");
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
                    notifications.error("You cannot book appointments in the past.");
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
        const { selectedSlot, reason, notes } = this.state;
        const { doctorId } = this.props;

        if (!selectedSlot) return;
        if (!reason) {
            notifications.error('Please select a reason for your visit.');
            return;
        }

        this.setState({ isBooking: true });

        try {
            const response = await fetch('/api/appointments/book', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json', 
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
                },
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
                this.setState({ isBooking: false });
            }
        } catch (err) {
            notifications.error('A network error occurred.');
            this.setState({ isBooking: false });
        }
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
        const { selectedSlot, reason, notes, isBooking } = this.state;

        return html`
            <div class="row g-5">
                <!-- Left Column: Appointment Form -->
                <div class="col-lg-4">
                    <div class="border-brutal shadow-brutal bg-white p-4 sticky-top" style="top: 2rem; z-index: 10;">
                        <h2 class="font-display mb-4 fs-3">Appointment Details</h2>
                        
                        <div class="mb-4">
                            <label for="appointment-reason">Reason for Visit</label>
                            <select 
                                id="appointment-reason" 
                                class="form-control form-control-brutal w-100" 
                                value=${reason}
                                onInput=${(e) => this.setState({ reason: e.target.value })}
                                required
                            >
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
                            <textarea 
                                id="appointment-notes" 
                                class="form-control form-control-brutal w-100" 
                                rows="3" 
                                placeholder="Briefly describe your symptoms or concerns..."
                                value=${notes}
                                onInput=${(e) => this.setState({ notes: e.target.value })}
                            ></textarea>
                        </div>

                        ${selectedSlot ? html`
                            <div id="selection-info" class="border-top-brutal pt-4">
                                <h3 class="font-display fs-4">Selected Slot</h3>
                                <p class="font-body fs-5 text-accent fw-bold">${this.formatSelectedTime(selectedSlot)}</p>
                                <div class="mt-4 d-grid gap-2">
                                    <button 
                                        id="confirm-booking-btn" 
                                        class="btn-brutal btn-brutal-primary fs-5"
                                        onClick=${this.handleConfirm}
                                        disabled=${isBooking}
                                    >
                                        ${isBooking ? 'Booking...' : 'Confirm Booking'}
                                    </button>
                                    <button 
                                        id="clear-selection-btn" 
                                        class="btn-brutal"
                                        onClick=${this.handleClear}
                                        disabled=${isBooking}
                                    >
                                        Clear Selection
                                    </button>
                                </div>
                            </div>
                        ` : html`
                            <div id="no-selection-msg" class="font-body text-muted mt-4">
                                <p>Please select an available 30-minute slot from the calendar on the right to proceed.</p>
                            </div>
                        `}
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
