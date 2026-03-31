import { h } from 'preact';
import { useState, useMemo } from 'preact/hooks';
import htm from 'htm';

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

export const DoctorDirectory = ({ doctors, isPatient, selectedSpecialty: initialSpecialty, allSpecialties }) => {
    const [searchQuery, setSearchQuery] = useState('');

    const handleSpecialtyChange = (e) => {
        const newSpecialty = e.target.value;
        if (newSpecialty) {
            window.location.href = `/directory?specialty=${encodeURIComponent(newSpecialty)}`;
        } else {
            window.location.href = '/directory';
        }
    };

    const filteredDoctors = useMemo(() => {
        // The `doctors` prop is now pre-filtered by specialty on the server.
        // We only need to apply the client-side name search on the result.
        return doctors.filter(doc => {
            const matchesName = doc.full_name.toLowerCase().includes(searchQuery.toLowerCase());
            return matchesName;
        });
    }, [doctors, searchQuery]);

    return html`
        <div>
            <div class="mb-5 p-4 border shadow-brutal" style="background: #F4F4F0; border: 2px solid #121212 !important;">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="doctorSearch" class="form-label fw-bold">Search (Name)</label>
                        <input
                            type="text"
                            class="form-control"
                            id="doctorSearch"
                            placeholder="e.g., Dr. Smith"
                            value=${searchQuery}
                            onInput=${e => setSearchQuery(e.target.value)}
                            style="border: 2px solid #121212; border-radius: 0;"
                        />
                    </div>
                    <div class="col-md-6">
                        <label for="doctorSpecialty" class="form-label fw-bold">Specialty</label>
                        <select
                            class="form-select"
                            id="doctorSpecialty"
                            value=${initialSpecialty}
                            onChange=${handleSpecialtyChange}
                            style="border: 2px solid #121212; border-radius: 0;"
                        >
                            <option value="">Any Specialty</option>
                            ${allSpecialties.map(spec => html`<option value="${spec}">${spec}</option>`)}
                        </select>
                    </div>
                </div>
            </div>

            <div class="row g-4" aria-live="polite">
                ${filteredDoctors.length > 0
                    ? filteredDoctors.map(doc => html`<${DoctorCard} doctor=${doc} isPatient=${isPatient} />`)
                    : html`<div class="col-12"><p class="text-center fw-bold mt-4" style="font-family: 'Instrument Serif', serif; font-size: 1.5rem;">No specialists found matching your criteria.</p></div>`
                }
            </div>
        </div>
    `;
};
