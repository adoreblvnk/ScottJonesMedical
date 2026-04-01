import { h, Component, createRef } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';

const html = htm.bind(h);
const SLOT_DURATION_MS = 30 * 60 * 1000;

export default class RescheduleApp extends Component {
    constructor(props) {
        super(props);
        console.log('RescheduleApp mounted with props:', props);
        this.calendarRef = createRef();
        this.viewportProbeRef = createRef();
        this.calendar = null;
        this.resizeDebounceTimer = null;
        this.state = {
            selectedSlot: null,
            isRescheduling: false,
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
        date.setDate(date.getDate() + 1);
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

            const hoursAway = (slotStart.getTime() - now.getTime()) / (1000 * 60 * 60);
            if (hoursAway < 24) {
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
        const { doctorId, clinicHours, appointmentId } = this.props;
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
            buttonHints: {
                prev: 'Previous',
                next: 'Next'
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
        if (this.calendar) {
            this.calendar.unselect();
        }
    }

    handleConfirm = async () => {
        document.body.insertAdjacentHTML('beforeend', '<div>Confirm clicked!</div>');
        const { selectedSlot } = this.state;
        const { appointmentId } = this.props;

        if (!selectedSlot) return;

        modals.confirm('Are you sure you want to reschedule this appointment to ' + this.formatSelectedTime(selectedSlot) + '?', async () => {
            this.setState({ isRescheduling: true });

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            console.error('CSRF token:', token);
            if (!token) {
                notifications.error('Missing CSRF token in page.');
                this.setState({ isRescheduling: false });
                return;
            }

            try {
                const response = await fetch('/api/appointments/reschedule', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': token
                    },
                    body: JSON.stringify({
                        appointment_id: appointmentId,
                        new_start_time: selectedSlot
                    }),
                    credentials: 'same-origin'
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
        const {
            selectedSlot,
            isRescheduling,
            isMobileScheduler,
            selectedDate,
            isLoadingAvailability,
            availabilityError
        } = this.state;
        const { doctorName, clinicName, currentStartTime, reason } = this.props;

        const availableSlots = isMobileScheduler ? this.getAvailableSlots(selectedDate) : [];
        const noSelectionMessage = isMobileScheduler
            ? 'Choose a date and select one available 30-minute slot from the list to reschedule your appointment.'
            : 'Please select an available 30-minute slot from the calendar on the right to reschedule your appointment.';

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
                                    <p class="font-body fs-5 text-accent fw-bold text-break">${this.formatSelectedTime(selectedSlot)}</p>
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
                                    <p>${noSelectionMessage}</p>
                                </div>
                            `}

                            <div class="mt-4 pt-4 border-top-brutal text-center">
                                 <a href="/index.php?route=patient/dashboard" class="text-dark font-display text-uppercase small">Back to Dashboard</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        ${isMobileScheduler ? html`
                            <div class="border-brutal shadow-brutal bg-white p-4 h-100">
                                <h2 class="font-display mb-3 fs-4">Mobile Slot Picker</h2>
                                <p class="font-body mb-4">Appointments must be at least 24 hours away and fall within clinic hours.</p>

                                <div class="mb-4">
                                    <label for="reschedule-date">New Appointment Date</label>
                                    <input
                                        id="reschedule-date"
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
                                        No eligible slots on this date. Pick another day to continue.
                                    </div>
                                ` : html`
                                    <div class="mobile-slot-grid" role="list" aria-label="Available reschedule slots">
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
