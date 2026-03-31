import { h, Component } from 'preact';
import htm from 'htm';
import { notifications } from '@components/Notifications.js';
import { modals } from '@components/Modals.js';
import { api } from '@components/utils.js';
import AppointmentTable from '@components/AppointmentTable.js';

const html = htm.bind(h);

export default class PatientDashboard extends Component {
    constructor(props) {
        super(props);
        this.state = {
            upcoming: props.upcoming || [],
            past: props.past || []
        };
    }

    cancelAppointment = (id) => {
        modals.confirm('Are you sure you want to cancel this appointment?', async () => {
            try {
                const result = await api('/api/appointments/cancel', 'POST', { appointment_id: id });
                if (result.success) {
                    notifications.success('Appointment cancelled successfully.');
                    this.setState({
                        upcoming: this.state.upcoming.filter(app => app.id !== id),
                    });
                    setTimeout(() => window.location.reload(), 1500); // Reload to see it in past appointments
                } else {
                    notifications.error(result.message);
                }
            } catch (err) {
                notifications.error(err.message);
            }
        });
    }

    render() {
        const { upcoming, past } = this.state;

        return html`
            <div class="row g-5">
                <div class="col-lg-12">
                    <section class="border-brutal shadow-brutal bg-white p-4">
                        <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Upcoming Appointments</h2>
                        <${AppointmentTable} 
                            appointments=${upcoming}
                            onCancel=${this.cancelAppointment}
                        />
                    </section>
                </div>

                <div class="col-lg-12 mt-5">
                    <section class="border-brutal shadow-brutal bg-white p-4">
                        <h2 class="font-display mb-4 fs-3 border-bottom-brutal pb-3">Past & Cancelled</h2>
                        <${AppointmentTable} 
                            appointments=${past}
                            isPast=${true}
                        />
                    </section>
                </div>
            </div>
        `;
    }
}

