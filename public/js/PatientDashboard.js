import { h, Component } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';

const html = htm.bind(h);

export default class PatientDashboard extends Component {
    constructor(props) {
        super(props);
        this.state = {
            upcoming: props.upcoming || [],
            past: props.past || []
        };
    }

    async cancelAppointment(id) {
        modals.confirm('Are you sure you want to cancel this appointment?', async () => {
            try {
                const response = await fetch('/api/appointments/cancel', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json' 
                    },
                    body: JSON.stringify({ appointment_id: id })
                });

                const result = await response.json();
                if (result.success) {
                    notifications.success('Appointment cancelled successfully.');
                    // Refresh data or update state
                    this.setState({
                        upcoming: this.state.upcoming.filter(app => app.id !== id),
                        // Usually we would refetch to get the cancelled appointment in 'past'
                        // but for now let's just reload to be safe or update state if we have the full object
                    });
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    notifications.error(result.message);
                }
            } catch (err) {
                notifications.error('A network error occurred.');
            }
        });
    }

    formatDate(dateString) {
        const options = { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' };
        return new Date(dateString).toLocaleDateString('en-GB', options);
    }

    renderUpcoming() {
        const { upcoming } = this.state;
        if (upcoming.length === 0) {
            return html`<p class="font-body text-muted py-4 text-center">No upcoming appointments scheduled.</p>`;
        }

        return html`
            <div class="d-lg-none">
                <div class="d-grid gap-3">
                    ${upcoming.map((app) => html`
                        <article key=${app.id} class="border-brutal p-3 bg-light">
                            <p class="font-display small text-uppercase mb-2">${this.formatDate(app.start_time)}</p>
                            <p class="font-body mb-1"><strong>Doctor:</strong> Dr. ${app.doctor_name}</p>
                            <p class="font-body mb-1"><strong>Clinic:</strong> ${app.clinic_name}</p>
                            <p class="font-body mb-3"><strong>Reason:</strong> ${app.reason}</p>
                            <div class="d-grid gap-2">
                                <a href=${`/index.php?route=patient/reschedule/${app.id}`} class="btn-brutal text-center text-decoration-none">Reschedule</a>
                                <button type="button" class="btn-brutal btn-brutal-primary" onClick=${() => this.cancelAppointment(app.id)}>Cancel Appointment</button>
                            </div>
                        </article>
                    `)}
                </div>
            </div>

            <div class="table-responsive d-none d-lg-block">
                <table class="table align-middle">
                    <thead class="font-display text-uppercase small">
                        <tr>
                            <th>Date & Time</th>
                            <th>Doctor</th>
                            <th>Clinic</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody class="font-body">
                        ${upcoming.map(app => html`
                            <tr key=${app.id}>
                                <td class="fw-bold">${this.formatDate(app.start_time)}</td>
                                <td>Dr. ${app.doctor_name}</td>
                                <td>${app.clinic_name}</td>
                                <td><span class="badge border-brutal text-dark fw-bold">${app.reason}</span></td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn-brutal px-3 py-1 small dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Manage
                                        </button>
                                        <ul class="dropdown-menu border-brutal shadow-brutal rounded-0">
                                            <li>
                                                <a class="dropdown-item font-display text-uppercase small py-2" href=${`/index.php?route=patient/reschedule/${app.id}`}>
                                                    Reschedule Appointment
                                                </a>
                                            </li>
                                            <li><a class="dropdown-item font-display text-uppercase small py-2" href="#" onClick=${() => this.cancelAppointment(app.id)}>Cancel Appointment</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        `)}
                    </tbody>
                </table>
            </div>
        `;
    }

    renderPast() {
        const { past } = this.state;
        if (past.length === 0) {
            return html`<p class="font-body text-muted py-4 text-center">No history found.</p>`;
        }

        return html`
            <div class="d-lg-none">
                <div class="d-grid gap-3">
                    ${past.map((app) => html`
                        <article key=${app.id} class="border-brutal p-3 bg-light">
                            <p class="font-display small text-uppercase mb-2">${this.formatDate(app.start_time)}</p>
                            <p class="font-body mb-1"><strong>Doctor:</strong> Dr. ${app.doctor_name}</p>
                            <p class="font-body mb-1"><strong>Reason:</strong> ${app.reason}</p>
                            <p class="font-body mb-0">
                                <strong>Status:</strong>
                                <span class="text-uppercase small fw-bold ms-1 ${app.status === 'cancelled' ? 'text-danger' : ''}">${app.status}</span>
                            </p>
                        </article>
                    `)}
                </div>
            </div>

            <div class="table-responsive d-none d-lg-block">
                <table class="table align-middle">
                    <thead class="font-display text-uppercase small text-muted">
                        <tr>
                            <th>Date & Time</th>
                            <th>Doctor</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="font-body text-muted">
                        ${past.map(app => html`
                            <tr key=${app.id}>
                                <td>${this.formatDate(app.start_time)}</td>
                                <td>Dr. ${app.doctor_name}</td>
                                <td>${app.reason}</td>
                                <td>
                                    <span class="text-uppercase small fw-bold ${app.status === 'cancelled' ? 'text-danger' : ''}">
                                        ${app.status}
                                    </span>
                                </td>
                            </tr>
                        `)}
                    </tbody>
                </table>
            </div>
        `;
    }

    render() {
        return html`
            <div class="row g-5">
                <!-- Upcoming Appointments -->
                <div class="col-lg-12">
                    <section class="border-brutal shadow-brutal bg-white p-4">
                        <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Upcoming Appointments</h2>
                        ${this.renderUpcoming()}
                    </section>
                </div>

                <!-- Past Appointments -->
                <div class="col-lg-12 mt-5">
                    <section class="border-brutal shadow-brutal bg-white p-4">
                        <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Past & Cancelled</h2>
                        ${this.renderPast()}
                    </section>
                </div>
            </div>
        `;
    }
}
