import { h, Component, createRef } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';

const html = htm.bind(h);
const SLOT_DURATION_MS = 30 * 60 * 1000;

export default class BookingApp extends Component {
    constructor(props) {
        super(props);
        this.calendarRef = createRef();
        this.viewportProbeRef = createRef();
        this.calendar = null;
        this.resizeDebounceTimer = null;
        this.state = {
            selectedSlot: null,
            reason: '',
            notes: '',
            isBooking: false,
            isMobileScheduler: null,
            selectedDate: this.getInitialDate(),
            availabilityEvents: [],
            isLoadingAvailability: false,
            availabilityError: false
        };
    }

    componentDidMount() {
        window.addEventListener('resize', this.handleViewportResize);
        this.syncSchedulerMode();
    }

    componentWillUnmount() {
        window.removeEventListener('resize', this.handleViewportResize);
        if (this.resizeDebounceTimer) {
            clearTimeout(this.resizeDebounceTimer);
        }
        if (this.calendar) {
            this.calendar.destroy();
            this.calendar = null;
        }
    }

    handleViewportResize = () => {
        if (this.resizeDebounceTimer) {
            clearTimeout(this.resizeDebounceTimer);
        }
        this.resizeDebounceTimer = setTimeout(() => {
            this.syncSchedulerMode();
        }, 120);
    }

    detectBootstrapMobileViewport() {
        const probe = this.viewportProbeRef.current;
        if (probe) {
            return window.getComputedStyle(probe).display === 'none';
        }

        const fallbackProbe = document.createElement('div');
        fallbackProbe.className = 'd-none d-lg-block';
        fallbackProbe.setAttribute('aria-hidden', 'true');
        document.body.appendChild(fallbackProbe);
        const isMobile = window.getComputedStyle(fallbackProbe).display === 'none';
        fallbackProbe.remove();
        return isMobile;
    }

    syncSchedulerMode() {
        const nextMobileState = this.detectBootstrapMobileViewport();
        if (nextMobileState === this.state.isMobileScheduler) {
            return;
        }

        if (nextMobileState) {
            if (this.calendar) {
                this.calendar.destroy();
                this.calendar = null;
            }
            this.setState({ isMobileScheduler: true, selectedSlot: null }, () => {
                this.loadAvailabilityEvents();
            });
            return;
        }

        this.setState({ isMobileScheduler: false, selectedSlot: null }, () => {
            this.initCalendar();
        });
    }

    getInitialDate() {
        const date = new Date();
        while (date.getDay() === 0) {
            date.setDate(date.getDate() + 1);
        }
        return this.toDateValue(date);
    }

    toDateValue(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    toApiDateTime(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        const offsetMinutes = -date.getTimezoneOffset();
        const sign = offsetMinutes >= 0 ? '+' : '-';
        const absOffset = Math.abs(offsetMinutes);
        const offsetHours = String(Math.floor(absOffset / 60)).padStart(2, '0');
        const offsetMins = String(absOffset % 60).padStart(2, '0');
        return `${year}-${month}-${day}T${hours}:${minutes}:00${sign}${offsetHours}:${offsetMins}`;
    }

    parseEventDateTime(value) {
        if (!value || typeof value !== 'string') return null;
        const normalized = /^\d{4}-\d{2}-\d{2}$/.test(value)
            ? `${value}T00:00:00`
            : value.replace(' ', 'T');
        const date = new Date(normalized);
        if (Number.isNaN(date.getTime())) return null;
        return date;
    }

    combineDateAndTime(dateValue, timeValue) {
        const safeTime = (timeValue || '').slice(0, 8);
        const date = new Date(`${dateValue}T${safeTime}`);
        if (Number.isNaN(date.getTime())) return null;
        return date;
    }

    formatSlotRange(startDate, endDate) {
        const fmt = { hour: '2-digit', minute: '2-digit' };
        const start = startDate.toLocaleTimeString('en-SG', fmt);
        const end = endDate.toLocaleTimeString('en-SG', fmt);
        return `${start} - ${end}`;
    }

    async loadAvailabilityEvents() {
        const { doctorId } = this.props;
        this.setState({ isLoadingAvailability: true, availabilityError: false });

        try {
            const response = await fetch('/api/appointments?doctor_id=' + doctorId);
            const result = await response.json();
            if (!Array.isArray(result)) {
                throw new Error('Invalid schedule response');
            }
            this.setState({
                availabilityEvents: result,
                isLoadingAvailability: false,
                availabilityError: false
            });
        } catch (err) {
            notifications.error('Unable to load available slots. Please refresh and try again.');
            this.setState({
                availabilityEvents: [],
                isLoadingAvailability: false,
                availabilityError: true
            });
        }
    }

    isSlotBlocked(slotStart, slotEnd) {
        const { availabilityEvents } = this.state;

        return availabilityEvents.some((event) => {
            const eventStart = this.parseEventDateTime(event.start);
            const eventEnd = this.parseEventDateTime(event.end);
            if (!eventStart || !eventEnd) return false;
            return slotStart < eventEnd && slotEnd > eventStart;
        });
    }

    getAvailableSlots(dateValue) {
        if (!dateValue) return [];
        const { clinicHours } = this.props;
        const { availabilityError } = this.state;
        if (availabilityError) return [];

        const selectedDay = new Date(`${dateValue}T00:00:00`);
        if (selectedDay.getDay() === 0) return [];

        const dayStart = this.combineDateAndTime(dateValue, clinicHours.opening_time);
        const dayEnd = this.combineDateAndTime(dateValue, clinicHours.closing_time);
        if (!dayStart || !dayEnd || dayStart >= dayEnd) return [];

        const now = new Date();
        const slots = [];

        for (let cursor = new Date(dayStart); cursor < dayEnd; cursor = new Date(cursor.getTime() + SLOT_DURATION_MS)) {
            const slotStart = new Date(cursor);
            const slotEnd = new Date(slotStart.getTime() + SLOT_DURATION_MS);

            if (slotEnd > dayEnd) {
                break;
            }

            if (slotStart < now) {
                continue;
            }

            if (this.isSlotBlocked(slotStart, slotEnd)) {
                continue;
            }

            slots.push({
                value: this.toApiDateTime(slotStart),
                label: this.formatSlotRange(slotStart, slotEnd)
            });
        }

        return slots;
    }

    handleDateChange = (e) => {
        this.setState({
            selectedDate: e.target.value,
            selectedSlot: null
        });
    }

    handleMobileSlotSelect = (slotValue) => {
        this.setState({ selectedSlot: slotValue });
    }

    initCalendar() {
        const { doctorId, clinicHours } = this.props;
        const calendarEl = this.calendarRef.current;

        if (!calendarEl) {
            return;
        }

        if (this.calendar) {
            this.calendar.destroy();
            this.calendar = null;
        }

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
        if (this.calendar) {
            this.calendar.unselect();
        }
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
                    'Content-Type': 'application/json' 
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
        const {
            selectedSlot,
            reason,
            notes,
            isBooking,
            isMobileScheduler,
            selectedDate,
            isLoadingAvailability,
            availabilityError
        } = this.state;

        const availableSlots = isMobileScheduler ? this.getAvailableSlots(selectedDate) : [];
        const noSelectionMessage = isMobileScheduler
            ? 'Please choose a date and then select one available 30-minute slot from the list to proceed.'
            : 'Please select an available 30-minute slot from the calendar on the right to proceed.';

        return html`
            <div>
                <div
                    ref=${this.viewportProbeRef}
                    class="d-none d-lg-block"
                    aria-hidden="true"
                    style="position: absolute; width: 0; height: 0; overflow: hidden; pointer-events: none;"
                ></div>
                <div class="row g-5">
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
                                    <p class="font-body fs-5 text-accent fw-bold text-break">${this.formatSelectedTime(selectedSlot)}</p>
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
                                    <p>${noSelectionMessage}</p>
                                </div>
                            `}
                        </div>
                    </div>

                    <div class="col-lg-8">
                        ${isMobileScheduler ? html`
                            <div class="border-brutal shadow-brutal bg-white p-4 h-100">
                                <h2 class="font-display mb-3 fs-4">Mobile Slot Picker</h2>
                                <p class="font-body mb-4">Choose a date first, then select one available 30-minute slot.</p>

                                <div class="mb-4">
                                    <label for="booking-date">Appointment Date</label>
                                    <input
                                        id="booking-date"
                                        type="date"
                                        class="form-control form-control-brutal"
                                        min=${this.toDateValue(new Date())}
                                        value=${selectedDate}
                                        onInput=${this.handleDateChange}
                                    />
                                </div>

                                ${selectedDate && new Date(`${selectedDate}T00:00:00`).getDay() === 0 ? html`
                                    <div class="alert alert-danger border-brutal font-body mb-0">
                                        Clinic is closed on Sundays. Please select Monday to Saturday.
                                    </div>
                                ` : isLoadingAvailability ? html`
                                    <p class="font-body mb-0">Loading available slots...</p>
                                ` : availabilityError ? html`
                                    <div class="alert alert-danger border-brutal font-body mb-0">
                                        Unable to load schedule data right now. Please refresh the page.
                                    </div>
                                ` : availableSlots.length === 0 ? html`
                                    <div class="alert alert-info border-brutal font-body mb-0">
                                        No available slots on this date. Please choose another day.
                                    </div>
                                ` : html`
                                    <div class="mobile-slot-grid" role="list" aria-label="Available appointment slots">
                                        ${availableSlots.map((slot) => html`
                                            <button
                                                type="button"
                                                class=${`btn-brutal mobile-slot-btn ${selectedSlot === slot.value ? 'btn-brutal-primary is-selected' : ''}`}
                                                aria-pressed=${selectedSlot === slot.value}
                                                onClick=${() => this.handleMobileSlotSelect(slot.value)}
                                            >
                                                ${slot.label}
                                            </button>
                                        `)}
                                    </div>
                                `}
                            </div>
                        ` : html`
                            <div class="border-brutal shadow-brutal bg-white p-4">
                                <div ref=${this.calendarRef}></div>
                            </div>
                        `}
                    </div>
                </div>
            </div>
        `;
    }
}
