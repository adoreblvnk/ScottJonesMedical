import { h } from 'https://unpkg.com/preact?module';
import htm from 'https://unpkg.com/htm?module';

const html = htm.bind(h);

export const DoctorCard = ({ doctor, isPatient }) => html`
    <div class="col-md-6 col-lg-4">
        <article class="doctor-card shadow-brutal">
            <div class="doctor-img-wrapper">
                <img src="/images/${doctor.portrait_url}" alt="Portrait of ${doctor.full_name}" class="doctor-img" />
            </div>
            <div class="doctor-info">
                <h2 class="font-display mb-1 fs-3">${doctor.full_name}</h2>
                <p class="text-accent fw-bold text-uppercase mb-2">${doctor.specialty}</p>
                <p class="font-body small mb-3 flex-grow-1">${doctor.bio}</p>
                <div class="mt-auto border-top-brutal pt-3 d-flex justify-content-between align-items-center">
                    <span class="small fw-bold text-uppercase">${doctor.clinic_name}</span>
                    ${isPatient 
                        ? html`<a href="/patient/book?doctor_id=${doctor.id}" class="btn-brutal btn-brutal-primary px-3 py-1">Book</a>`
                        : html`<a href="/login" class="btn-brutal btn-brutal-primary px-3 py-1">Book</a>`
                    }
                </div>
            </div>
        </article>
    </div>
`;

export const DoctorDirectory = ({ doctors, isPatient }) => html`
    <div class="row g-4">
        ${doctors.map(doc => html`<${DoctorCard} doctor=${doc} isPatient=${isPatient} />`)}
    </div>
`;
