// /public/js/AppointmentTable.js
import { h } from 'preact';
import htm from 'htm';
import { formatDate } from '@components/utils.js';

const html = htm.bind(h);

const AppointmentTable = ({ appointments, onCancel, onReschedule, isPast = false }) => {
    if (appointments.length === 0) {
        return html`<p class="font-body text-muted py-4 text-center">${isPast ? 'No history found.' : 'No upcoming appointments scheduled.'}</p>`;
    }

    // Mobile Card View
    const mobileView = html`
        <div class="d-lg-none d-grid gap-3">
            ${appointments.map((app) => html`
                <article key=${app.id} class="border-brutal p-3 bg-light">
                    <h3 class="font-display small text-uppercase mb-2">${formatDate(app.start_time)}</h3>
                    <p class="font-body mb-1"><strong>Doctor:</strong> Dr. ${app.doctor_name}</p>
                    <p class="font-body mb-1"><strong>Clinic:</strong> ${app.clinic_name}</p>
                    <p class="font-body mb-3"><strong>Reason:</strong> ${app.reason}</p>
                    ${!isPast && html`
                        <div class="d-grid gap-2">
                            <a href=${`/patient/reschedule/${app.id}`} class="btn-brutal text-center text-decoration-none">Reschedule</a>
                            <button type="button" class="btn-brutal btn-brutal-primary" onClick=${() => onCancel(app.id)}>Cancel</button>
                        </div>
                    `}
                    ${isPast && html`
                        <p class="font-body mb-0">
                            <strong>Status:</strong>
                            <span class="text-uppercase small fw-bold ms-1 ${app.status === 'cancelled' ? 'text-danger' : ''}">${app.status}</span>
                        </p>
                    `}
                </article>
            `)}
        </div>
    `;

    // Desktop Table View
    const desktopView = html`
        <div class="table-responsive d-none d-lg-block">
            <table class="table align-middle">
                <thead class="font-display text-uppercase small ${isPast ? 'text-muted' : ''}">
                    <tr>
                        <th>Date & Time</th>
                        <th>Doctor</th>
                        <th>Clinic</th>
                        <th>Reason</th>
                        <th>${isPast ? 'Status' : 'Action'}</th>
                    </tr>
                </thead>
                <tbody class="font-body ${isPast ? 'text-muted' : ''}">
                    ${appointments.map(app => html`
                        <tr key=${app.id}>
                            <td class="fw-bold">${formatDate(app.start_time)}</td>
                            <td>Dr. ${app.doctor_name}</td>
                            <td>${app.clinic_name}</td>
                            <td><span class="badge border-brutal text-dark fw-bold">${app.reason}</span></td>
                            <td>
                                ${isPast ? html`
                                    <span class="text-uppercase small fw-bold ${app.status === 'cancelled' ? 'text-danger' : ''}">${app.status}</span>
                                ` : html`
                                    <div class="dropdown">
                                        <button class="btn-brutal px-3 py-1 small dropdown-toggle" type="button" data-bs-toggle="dropdown">Manage</button>
                                        <ul class="dropdown-menu border-brutal shadow-brutal rounded-0">
                                            <li><a class="dropdown-item font-display text-uppercase small py-2" href=${`/patient/reschedule/${app.id}`}>Reschedule</a></li>
                                            <li><a class="dropdown-item font-display text-uppercase small py-2" href="#" onClick=${() => onCancel(app.id)}>Cancel</a></li>
                                        </ul>
                                    </div>
                                `}
                            </td>
                        </tr>
                    `)}
                </tbody>
            </table>
        </div>
    `;

    return html`${mobileView}${desktopView}`;
};

export default AppointmentTable;
