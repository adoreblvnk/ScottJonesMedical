# Product Requirements Document (PRD)

**Project Name:** Scott Jones Medical  
**Platform:** Responsive Web Application (Desktop + Mobile)  
**Module:** INF1005 - Web Systems and Technologies  
**Document Scope:** Current implemented behavior, based on source code in this repository.

## 1. Project Overview

Scott Jones Medical is a multi-clinic specialist booking portal built with vanilla PHP + MySQL and a buildless Preact frontend (CDN + import maps). The current implementation focuses on:

1. Specialist discovery and booking for patients.
2. Doctor schedule management with leave marking.
3. AI-assisted specialty recommendation using Gemini API.

The UI follows a Neo-Swiss editorial/brutalist aesthetic with strong typography, WCAG-aware contrast choices, keyboard-visible focus styles, and semantic page structure.

---

## 2. Current User Roles

1. **Patient**
   - Can register and log in.
   - Can browse specialists and clinics.
   - Can manage their medical profile (blood type, allergies, past history).
   - Can export their medical profile and appointment history as a PDF.
   - Can book 30-minute appointment slots.
   - Can cancel and reschedule appointments.
   - Can view upcoming and past/cancelled appointments in dashboard tables.

2. **Doctor**
   - Can log in and access doctor dashboard.
   - Can view schedule in FullCalendar.
   - Can view appointment details (patient name, reason, notes) in modal dialogs.
   - Can cancel patient appointments.
   - Can mark leave periods (only if no conflicting appointments exist) and cancel existing leave periods.
   - Can view appointment-reason analytics chart.

---

## 3. Implemented User Journeys

### A. Patient Journey
1. Lands on home page and navigates to specialist directory or AI matcher.
2. If unauthenticated and clicks booking, is directed to login flow.
3. Registers as patient (role hardcoded to `patient`) with password complexity validation.
4. Selects doctor and books exactly one 30-minute slot via FullCalendar.
5. Booking is validated server-side for:
   - authenticated patient role,
   - CSRF token,
   - non-past date/time,
   - non-Sunday booking,
   - clinic operating hours,
   - no patient double-booking overlap,
   - no doctor overlap or doctor leave conflicts (atomic check inside transaction).
6. Views appointments on patient dashboard and can cancel or reschedule appointments.
7. Manages medical profile (blood type, allergies, past medical history) and downloads PDF reports from the dashboard.

### B. Doctor Journey
1. Logs in as doctor and opens dashboard.
2. Views combined event feed (appointments + leave blocks) in the "Medical Operations Center".
3. Clicks appointment events to view patient and reason/notes details, and can cancel the appointment if needed.
4. Selects all-day date ranges to mark away/leave periods. System prevents leave if active appointments exist.
5. Cancels leave by clicking leave events.
6. Views doughnut chart analytics grouped by appointment reason.

### C. AI Symptom Matcher Journey
1. User submits free-text symptoms.
2. Backend validates POST + CSRF and calls Gemini endpoint.
3. If API key is unavailable or the provider returns malformed JSON, system returns fallback deterministic recommendation.
4. UI displays one recommended specialty and explanation, then directs user to specialist directory pre-filtered by the recommendation.

---

## 4. Technical Specification

### 4.1 Stack
- **Backend:** PHP 8.2 (vanilla, no framework), PSR-4 autoloading.
- **Database:** MySQL 8.0 via PDO prepared statements.
- **Frontend:** Buildless Preact + HTM (ES modules from CDN).
- **UI Library:** Bootstrap 5 (layout/helpers), custom CSS for visual identity.
- **Infrastructure:** Docker Compose with `php:8.2-apache` and `mysql:8.0`.

### 4.2 Libraries In Use
- **stefangabos/zebra_session:** DB-backed session handling (`session_data` table).
- **FullCalendar:** Booking and schedule UIs.
- **Chart.js:** Doctor dashboard analytics chart.
- **Preact + HTM:** Interactive components.
- **google-gemini-php/client:** Installed dependency.
  - Current implementation uses direct HTTP call (cURL) to Gemini endpoint. Includes robust error handling and response parsing with a deterministic fallback.
- **Dompdf:** Used for medical record and appointment history PDF export flow.

### 4.3 Security Controls Implemented
- Password hashing via `password_hash()` and verification via `password_verify()`.
- CSRF token generation/validation for form and JSON API actions.
- Role-based route/controller checks (`patient` and `doctor`).
- Input sanitization for relevant user-provided text fields.
- Server-side validation as source of truth for booking constraints.

---

## 5. UI and Design System (Implemented)

**Visual Direction:** Neo-Swiss editorial + industrial brutalism.

**Color Tokens:**
- `Alabaster` `#F4F4F0`
- `Obsidian` `#121212`
- `Deep Forest` `#0B3B24`
- `Safety Vermilion` `#E63946`

**Typography:**
- Display: Cabinet Grotesk
- Body: Instrument Serif

**Core Styling Patterns:**
- Sharp corners (`border-radius: 0`).
- 2px/3px high-contrast borders.
- Flat offset shadows.
- SVG noise overlay (base64-encoded data URI).
- FullCalendar and component-level brutalist overrides.

**Accessibility-Oriented Details:**
- Explicit `<label>` usage in forms.
- Strong `:focus-visible` treatment.
- Contrast-aware calendar and UI overrides.

---

## 6. Asset Directory

Static assets are stored under `/public/images/`.

### 6.1 Doctor Portraits
- `Zhengchen_Zhang.jpg`
- `Abhishek_Nalam.jpg`
- `Shang-Wei_Lin.jpg`
- `Yuan_Li.jpg`
- `Kent_Lam.jpg`
- `Ryan_Kirwan.jpg`
- `Michael_Thorsten_Gastner.jpg`

### 6.2 Clinic Images
- `small_clinic_1.jpg`
- `small_clinic_2.jpg`
- `large_clinic.jpg`

### 6.3 Hero / Feature Banners
- `background.jpg`
- `AI_symptom_matcher.jpg`

---

## 7. Database Schema (Current)

**Table: `users`**
- `id` (PK)
- `role` (ENUM: `patient`, `doctor`)
- `full_name`, `email` (UNIQUE), `password_hash`, `created_at`

**Table: `clinics`**
- `id` (PK), `name`, `address`, `opening_time`, `closing_time`, `image_url`

**Table: `doctors`**
- `id` (PK), `user_id` (FK), `clinic_id` (FK), `specialty`, `bio`, `portrait_url`

**Table: `medical_records`**
- `id` (PK), `patient_id` (FK), `blood_type`, `allergies`, `past_medical_history`

**Table: `appointments`**
- `id` (PK), `patient_id` (FK), `doctor_id` (FK), `start_time`, `end_time`, `status`, `reason`, `notes`

**Table: `doctor_leaves`**
- `id` (PK), `doctor_id` (FK), `leave_start_date`, `leave_end_date`

**Table: `session_data`**
- `session_id` (PK), `hash`, `session_data`, `session_expire`

---

## 8. Skills

- `docker-expert`
- `industrial-brutalist-ui`
- `php-best-practices`
- `preact-buildless-frontend`

global skills
- `web-design-guidelines`
- `playwright`
- `a11y-accessibility`
- `context7`
- `pdf-reader`


---

tasks:

read the task & do not implement first. If the task has already been implemented, skip it

at the end of all tasks, `use a11y-accessibility` MCP to review the accessibility of the site. and `use playwright` MCP to further test and interact with the website

credentials:
gastner@scottjones.med doctor123
john@example.com patient123

logged in users should be able to see the ai matcher screen, but cannot click on analyze (ie they need to login to analyze)
however now i get an error (Invalid CSRF token). This works well in Chrome, but on firefox it fails
fix this