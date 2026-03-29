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
        this.calendar = null;
        this.chart = null;
    }

    componentDidMount() {
        this.initChart();
        this.initCalendar();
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
            height: 'auto',
            displayEventEnd: false,
            slotMinTime: doctor.opening_time,
            slotMaxTime: doctor.closing_time,
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            businessHours: {
                daysOfWeek: [ 1, 2, 3, 4, 5, 6 ],
                startTime: doctor.opening_time,
                endTime: doctor.closing_time,
            },
            events: '/api/doctor/schedule',
            
            select: (info) => {
                const events = this.calendar.getEvents();
                const overlapsLeave = events.some(event => {
                    return event.extendedProps.type === 'leave' && 
                           (info.start < event.end && info.end > event.start);
                });

                if (overlapsLeave) {
                    notifications.error("You have already marked yourself as away during this period.");
                    this.calendar.unselect();
                    return;
                }

                if (info.allDay) {
                    modals.confirm(`Mark yourself as "Away" from ${info.startStr} to ${info.endStr}?`, async () => {
                        try {
                            const response = await fetch('/api/doctor/leave', {
                                method: 'POST',
                                headers: { 
                                    'Content-Type': 'application/json', 
                                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
                                },
                                body: JSON.stringify({
                                    start_date: info.startStr,
                                    end_date: info.endStr
                                })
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
                this.calendar.unselect();
            },

            eventClick: (info) => {
                if (info.event.extendedProps.type === 'appointment') {
                    const props = info.event.extendedProps;
                    modals.info('Appointment Details', `<strong>Patient:</strong> ${props.patient_name}<br><br><strong>Reason:</strong> ${props.reason}<br><br><strong>Notes:</strong><br>${props.notes || 'None provided.'}`);
                } else if (info.event.extendedProps.type === 'leave') {
                    modals.confirm("Do you want to cancel this leave?", async () => {
                        try {
                            const response = await fetch('/api/doctor/leave/cancel', {
                                method: 'POST',
                                headers: { 
                                    'Content-Type': 'application/json', 
                                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
                                },
                                body: JSON.stringify({
                                    leave_id: info.event.id.replace('leave_', '')
                                })
                            });
                            
                            const result = await response.json();
                            if (result.success) {
                                notifications.success("Leave cancelled.");
                                this.calendar.refetchEvents();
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

        this.calendar.render();
    }

    render() {
        const { doctor, userName, analytics } = this.props;

        return html`
            <div class="row mb-5 g-5">
                <!-- Calendar Section (Full Width) -->
                <div class="col-lg-12">
                    <div class="border-brutal shadow-brutal bg-white p-5 h-100">
                        <h2 class="font-display mb-3">Welcome Dr. ${userName}</h2>
                        <p class="font-body fs-4">Manage your daily schedule and view patient records. Click and drag across dates in the all-day slot to mark yourself as Away/On Leave.</p>
                        
                        <div id="calendar-mount" class="mt-5 border-top-brutal pt-5">
                            <div ref=${this.calendarRef}></div>
                        </div>
                    </div>
                </div>

                <!-- Analytics Section (Below Calendar) -->
                <div class="col-lg-6 mx-auto">
                    <div class="border-brutal shadow-brutal bg-white p-5">
                        <h2 class="font-display mb-4 fs-4 border-bottom-brutal pb-2 text-center">Appointment Analytics</h2>
                        ${!analytics || analytics.length === 0 
                            ? html`<p class="font-body text-muted text-center py-5">No data available yet.</p>`
                            : html`<canvas ref=${this.chartRef}></canvas>`
                        }
                    </div>
                </div>
            </div>
        `;
    }
}
