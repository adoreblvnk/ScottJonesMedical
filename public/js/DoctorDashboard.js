import { h, Component, createRef } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';

const html = htm.bind(h);

export default class DoctorDashboard extends Component {
    constructor(props) {
        super(props);
        this.calendarRef = createRef();
        this.chartRef = createRef();
        this.viewportProbeRef = createRef();
        this.resizeDebounceTimer = null;
        this.calendar = null;
        this.chart = null;
        this.state = {
            selectedEvent: null,
            loading: false,
            isMobileScheduler: null
        };
    }

    componentDidMount() {
        this.initChart();
        this.syncSchedulerMode();
        window.addEventListener('resize', this.handleResize);
    }

    componentWillUnmount() {
        window.removeEventListener('resize', this.handleResize);
        if (this.resizeDebounceTimer) {
            clearTimeout(this.resizeDebounceTimer);
        }
    }

    handleResize = () => {
        if (this.resizeDebounceTimer) {
            clearTimeout(this.resizeDebounceTimer);
        }
        this.resizeDebounceTimer = setTimeout(() => {
            this.syncSchedulerMode();
        }, 150);
    }

    detectBootstrapMobileViewport() {
        const probe = this.viewportProbeRef.current;
        if (probe) {
            return window.getComputedStyle(probe).display === 'none';
        }

        const fallbackProbe = document.createElement('div');
        fallbackProbe.className = 'd-none d-lg-block';
        document.body.appendChild(fallbackProbe);
        const isHidden = window.getComputedStyle(fallbackProbe).display === 'none';
        document.body.removeChild(fallbackProbe);
        return isHidden;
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
            this.setState({ isMobileScheduler: true, selectedEvent: null });
            return;
        }

        this.setState({ isMobileScheduler: false, selectedEvent: null }, () => {
            this.initCalendar();
        });
    }

    initChart() {
        const { analytics } = this.props;
        if (!analytics || analytics.length === 0) return;

        const ctx = this.chartRef.current.getContext('2d');
        this.chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: analytics.map(item => item.reason),
                datasets: [{
                    data: analytics.map(item => item.count),
                    backgroundColor: [
                        '#121212', '#0B3B24', '#E63946', '#F4F4F0', '#7A7A7A'
                    ],
                    borderWidth: 3,
                    borderColor: '#121212'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: { family: "'Cabinet Grotesk', sans-serif", weight: 'bold', size: 14 },
                            color: '#121212',
                            padding: 20
                        }
                    }
                }
            }
        });
    }

    initCalendar() {
        const { doctor } = this.props;
        const calendarEl = this.calendarRef.current;

        this.calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            slotDuration: '00:30:00',
            allDaySlot: true,
            selectable: true,
            selectMirror: true,
            height: '600px',
            displayEventEnd: true,
            slotMinTime: doctor.opening_time,
            slotMaxTime: doctor.closing_time,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            buttonHints: {
                prev: 'Previous',
                next: 'Next'
            },
            businessHours: {
                daysOfWeek: [ 1, 2, 3, 4, 5, 6 ],
                startTime: doctor.opening_time,
                endTime: doctor.closing_time,
            },
            events: '/api/doctor/schedule',
            
            select: (info) => {
                if (info.allDay) {
                    this.handleMarkLeave(info);
                } else {
                    notifications.info("To mark leave, please select dates in the 'all-day' row at the top.");
                }
                this.calendar.unselect();
            },

            eventClick: (info) => {
                this.setState({ selectedEvent: info.event });
            }
        });

        this.calendar.render();
    }

    handleMarkLeave = (info) => {
        const todayStr = new Date().toISOString().split('T')[0];
        if (info.startStr < todayStr) {
            notifications.error("Cannot mark leave for past dates.");
            return;
        }

        const endDate = new Date(info.endStr + 'T00:00:00');
        endDate.setDate(endDate.getDate() - 1);
        const endDisplay = `${endDate.getFullYear()}-${String(endDate.getMonth() + 1).padStart(2, '0')}-${String(endDate.getDate()).padStart(2, '0')}`;
        
        const promptMsg = info.startStr === endDisplay 
            ? `Mark yourself as "Away" on ${info.startStr}?`
            : `Mark yourself as "Away" from ${info.startStr} to ${endDisplay}?`;

        modals.confirm(promptMsg, async () => {
            try {
                const response = await fetch('/api/doctor/leave', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
                    },
                    body: JSON.stringify({
                        start_date: info.startStr,
                        end_date: info.endStr
                    }),
                    credentials: 'same-origin'
                });
                
                const result = await response.json();
                if (result.success) {
                    notifications.success("Leave marked successfully.");
                    this.calendar.refetchEvents();
                } else {
                    notifications.error(result.message);
                }
            } catch(err) {
                notifications.error("Network error.");
            }
        });
    }

    cancelAppointment = async (id) => {
        modals.confirm("Are you sure you want to cancel this appointment? The patient will be notified.", async () => {
            this.setState({ loading: true });
            try {
                const response = await fetch('/api/doctor/appointments/cancel', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '' 
                    },
                    body: JSON.stringify({ appointment_id: id.replace('app_', '') }),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (result.success) {
                    notifications.success("Appointment cancelled.");
                    this.setState({ selectedEvent: null });
                    this.calendar.refetchEvents();
                } else {
                    notifications.error(result.message);
                }
            } catch(err) {
                notifications.error("Network error.");
            } finally {
                this.setState({ loading: false });
            }
        });
    }

    cancelLeave = async (id) => {
        const { selectedEvent } = this.state;
        if (selectedEvent && selectedEvent.end < new Date()) {
            notifications.error("Cannot cancel past leave periods.");
            return;
        }

        modals.confirm("Do you want to cancel this leave period?", async () => {
            this.setState({ loading: true });
            try {
                const response = await fetch('/api/doctor/leave/cancel', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
                    },
                    body: JSON.stringify({ leave_id: id.replace('leave_', '') }),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (result.success) {
                    notifications.success("Leave cancelled.");
                    this.setState({ selectedEvent: null });
                    this.calendar.refetchEvents();
                } else {
                    notifications.error(result.message);
                }
            } catch(err) {
                notifications.error("Network error.");
            } finally {
                this.setState({ loading: false });
            }
        });
    }

    render() {
        const { doctor, userName, analytics, stats } = this.props;
        const { selectedEvent, loading, isMobileScheduler } = this.state;

        let eventTimeDisplay = '';
        if (selectedEvent) {
            if (selectedEvent.allDay) {
                const endAdj = new Date(selectedEvent.end);
                endAdj.setDate(endAdj.getDate() - 1);
                const startFmt = FullCalendar.formatDate(selectedEvent.start, { month: 'long', day: 'numeric', year: 'numeric' });
                const endFmt = FullCalendar.formatDate(endAdj, { month: 'long', day: 'numeric', year: 'numeric' });
                eventTimeDisplay = startFmt === endFmt ? startFmt : `${startFmt} — ${endFmt}`;
            } else {
                eventTimeDisplay = `${FullCalendar.formatDate(selectedEvent.start, { hour: 'numeric', minute: '2-digit', meridian: 'short' })} - ${FullCalendar.formatDate(selectedEvent.end, { hour: 'numeric', minute: '2-digit', meridian: 'short' })}`;
            }
        }

        return html`
            <div class="doctor-flow-container">
                <div 
                    ref=${this.viewportProbeRef}
                    class="d-none d-lg-block"
                    aria-hidden="true"
                    style="position: absolute; width: 0; height: 0; overflow: hidden; pointer-events: none;"
                ></div>

                <!-- COMMAND CENTER (STATS) -->
                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <div class="stat-card shadow-brutal border-brutal bg-accent p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <span class="text-uppercase fw-bold small text-white opacity-75">Today's Appointments</span>
                                <h2 class="font-display mb-0 fs-3 text-white">${stats.todayCount} Appointments</h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card shadow-brutal border-brutal bg-dark p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <span class="text-uppercase fw-bold small text-white opacity-75">Total Patients</span>
                                <h2 class="font-display mb-0 fs-3 text-white">${stats.patientCount} Total Patients</h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MAIN OPERATIONS GRID -->
                <div class="row g-5">
                    <!-- STRATEGIC OVERVIEW (CALENDAR) -->
                    <div class="col-xl-8">
                        ${isMobileScheduler ? html`
                            <div class="border-brutal shadow-brutal bg-white p-4 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <div class="mb-4 opacity-25">
                                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                </div>
                                <h2 class="font-display mb-3 fs-4">Desktop Required</h2>
                                <p class="font-body text-muted fw-bold max-w-md">Schedule management and operations overview require a larger display. Please access this dashboard from a desktop or tablet device.</p>
                            </div>
                        ` : html`
                            <div class="ops-section border-brutal shadow-brutal bg-white p-4 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom-brutal pb-3">
                                    <h2 class="font-display mb-0 fs-4">Schedule</h2>
                                    <span class="font-body fw-bold text-uppercase small">Dr. ${userName} | ${doctor.clinic_name}</span>
                                </div>
                                <div ref=${this.calendarRef}></div>
                            </div>
                        `}
                    </div>

                    <!-- TACTICAL INTEL (SIDEBAR) -->
                    <div class="col-xl-4">
                        <div class="intel-section border-brutal shadow-brutal bg-white p-4 h-100 d-flex flex-column">
                            <h2 class="font-display mb-4 fs-4 border-bottom-brutal pb-2">Details</h2>
                            
                            <div class="flex-grow-1 overflow-auto">
                                ${!selectedEvent 
                                    ? html`
                                        <div class="text-center py-5">
                                            <div class="mb-3 opacity-25">
                                                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                                </svg>
                                            </div>
                                            <p class="font-body text-muted fw-bold">Select an event from the calendar to view details.</p>
                                        </div>
                                    `
                                    : html`
                                        <div class="event-intel animate-fade-in">
                                            <div class="mb-4">
                                                <span class="badge ${selectedEvent.extendedProps.type === 'appointment' ? 'bg-success' : 'bg-danger'} rounded-0 border-brutal text-uppercase mb-2">
                                                    ${selectedEvent.extendedProps.type}
                                                </span>
                                                <h3 class="font-display fs-3 mb-1">${selectedEvent.title}</h3>
                                                <p class="font-body text-muted mb-0">
                                                    ${eventTimeDisplay}
                                                </p>
                                            </div>

                                            ${selectedEvent.extendedProps.type === 'appointment' ? html`
                                                <div class="intel-details border-top-brutal pt-4">
                                                    <div class="mb-4">
                                                        <label class="text-uppercase fw-bold small d-block mb-1">Reason for Visit</label>
                                                        <p class="font-body bg-light p-3 border-brutal mb-0">${selectedEvent.extendedProps.reason}</p>
                                                    </div>
                                                    <div class="mb-4">
                                                        <label class="text-uppercase fw-bold small d-block mb-1">Notes</label>
                                                        <p class="font-body bg-light p-3 border-brutal mb-0">${selectedEvent.extendedProps.notes || 'None provided.'}</p>
                                                    </div>
                                                    <div class="actions mt-5 pt-3 border-top-brutal">
                                                        <button 
                                                            class="btn-brutal btn-brutal-danger w-100 py-3 text-uppercase fw-bold"
                                                            onClick=${() => this.cancelAppointment(selectedEvent.id)}
                                                            disabled=${loading}
                                                        >
                                                            Cancel Appointment
                                                        </button>
                                                    </div>
                                                </div>
                                            ` : html`
                                                <div class="intel-details border-top-brutal pt-4">
                                                    <p class="font-body">This period is marked as away/leave.</p>
                                                    <div class="actions mt-5 pt-3 border-top-brutal">
                                                        <button 
                                                            class="btn-brutal btn-brutal-dark w-100 py-3 text-uppercase fw-bold"
                                                            onClick=${() => this.cancelLeave(selectedEvent.id)}
                                                            disabled=${loading}
                                                        >
                                                            Cancel Leave
                                                        </button>
                                                    </div>
                                                </div>
                                            `}
                                        </div>
                                    `
                                }
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DIAGNOSTICS LOG -->
                <div class="row g-5 mt-5">
                    <div class="col-lg-8 mx-auto">
                        <div class="diagnostics-chart border-brutal shadow-brutal bg-white p-5">
                            <h2 class="font-display mb-4 fs-4 border-bottom-brutal pb-2 text-center">Appointment Analytics</h2>
                            ${!analytics || analytics.length === 0 
                                ? html`<p class="font-body text-muted text-center py-5">No analytics data available.</p>`
                                : html`
                                    <div style="height: 300px;">
                                        <canvas ref=${this.chartRef}></canvas>
                                    </div>
                                `
                            }
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
}
