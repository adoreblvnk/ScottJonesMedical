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
   - Can write, edit, and delete blog posts.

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

### C. Doctor Blogging Journey
1. Navigates to the blog management section in the dashboard.
2. Creates a new blog post with a title and content.
3. Edits an existing blog post.
4. Deletes a blog post.

### D. AI Symptom Matcher Journey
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
- **Deployment Target (Production):** Google Cloud Compute Engine VM (Ubuntu 22.04 LTS).
- **Infrastructure (Required Runtime):** Docker Compose on the VM using a single base file (`compose.yaml`). Includes `mailpit` for local email testing.
- **Container Registry:** Google Artifact Registry (Docker images).
- **CI/CD:** GitHub Actions builds image on `main`, pushes to Artifact Registry, then deploys to Compute Engine over SSH using Compose.

### 4.2 Libraries In Use
- **stefangabos/zebra_session:** DB-backed session handling (`session_data` table).
- **phpmailer/phpmailer:** Used for sending emails (e.g., password resets).
- **dompdf/dompdf:** Used for medical record and appointment history PDF export flow.
- **google-gemini-php/client:** Installed dependency for the AI Symptom Matcher.
- **FullCalendar:** Booking and schedule UIs.
- **Chart.js:** Doctor dashboard analytics chart.
- **Preact + HTM:** Interactive components.

### 4.3 Security Controls Implemented
- Password hashing via `password_hash()` and verification via `password_verify()`.
- CSRF token generation/validation for form and JSON API actions.
- Role-based route/controller checks (`patient` and `doctor`).
- Input sanitization for relevant user-provided text fields.
- Server-side validation as source of truth for booking constraints.
- Secure password reset functionality with expiring tokens.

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

## 7. Database Schema (Technical)

The system utilizes a relational MySQL 8.0 schema with strict foreign key constraints (`ON DELETE CASCADE`) to ensure referential integrity.

**Table: `users`**
- `id` (INT, PK, AI)
- `role` (ENUM: 'patient', 'doctor')
- `full_name` (VARCHAR 255)
- `email` (VARCHAR 255, UNIQUE)
- `password_hash` (VARCHAR 255)
- `created_at` (TIMESTAMP)

**Table: `clinics`**
- `id` (INT, PK, AI)
- `name` (VARCHAR 255), `address` (TEXT)
- `opening_time`, `closing_time` (TIME)
- `image_url` (VARCHAR 255)
- `lat` (DECIMAL 10,8), `lng` (DECIMAL 11,8)
- `specialties` (VARCHAR 255)

**Table: `doctors`**
- `id` (INT, PK, AI), `user_id` (FK to users), `clinic_id` (FK to clinics)
- `specialty` (VARCHAR 255), `bio` (TEXT), `portrait_url` (VARCHAR 255)

**Table: `medical_records`**
- `id` (INT, PK, AI), `patient_id` (FK to users)
- `blood_type` (VARCHAR 10), `allergies` (TEXT), `past_medical_history` (TEXT)

**Table: `appointments`**
- `id` (INT, PK, AI), `patient_id` (FK to users), `doctor_id` (FK to doctors)
- `start_time`, `end_time` (DATETIME)
- `status` (ENUM: 'booked', 'cancelled', 'rescheduled', 'completed')
- `reason` (ENUM: 'General Consultation', 'Follow-up Visit', 'Acute Illness', 'Specialist Referral', 'Medical Report', 'Other')
- `notes` (TEXT)

**Table: `doctor_leaves`**
- `id` (INT, PK, AI), `doctor_id` (FK to doctors)
- `leave_start_date`, `leave_end_date` (DATE)

**Table: `session_data`**
- `session_id` (VARCHAR 128, PK), `hash` (VARCHAR 128), `session_data` (BLOB), `session_expire` (INT)

**Table: `password_resets`**
- `id` (INT, PK, AI), `user_id` (FK to users), `token` (VARCHAR 64, UNIQUE), `expires_at` (DATETIME)

**Table: `blogs`**
- `id` (INT, PK, AI), `doctor_id` (FK to doctors), `title` (VARCHAR 255), `content` (TEXT)
- `created_at`, `updated_at` (TIMESTAMP)

---

## 8. Features & Implementation (Demo Guide)

This guide is designed for a 30-minute comprehensive demonstration. It covers basic requirements, advanced functionality, and innovative architectural decisions.

### 8.1 Basic Features (Core Requirements & CRUD)

**1. Patient Registration, Login, and Role-Based Auth**
- **Implementation & Value:** Authentication uses vanilla PHP `password_hash()` and `password_verify()`. It utilizes `Zebra_Session` for database-backed session management (`session_data` table). The `AuthController` enforces password complexity server-side (uppercase, number, symbol, 8+ chars).
- **Demo Steps (UI):**
  1. Navigate to `/register`.
  2. Enter a weak password (e.g., `pass123`) and submit; observe the error.
  3. Enter `Pat@Secure2026!` and submit; observe successful redirect.
  4. Login as `gastner@scottjones.med` / `Doc@Secure2026!` to see the Doctor-specific dashboard.
- **Bypassing Client-Side Validation:**
  ```bash
  # Attempt to register with a weak password via cURL, bypassing JS checks
  curl -X POST http://localhost/register \
       -d "full_name=Hacker" \
       -d "email=hacker@test.com" \
       -d "password=weak"
  # Observe the HTML response containing: "Password must be at least 8 characters long..."
  ```

**2. Specialist & Clinic Discovery (Read)**
- **Implementation & Value:** `ClinicController` and `DoctorController` fetch data using PDO. The specialist directory includes real-time filtering by specialty and name via a search bar.
- **Demo Steps (UI):**
  1. Go to `/directory`.
  2. Filter by "Cardiology".
  3. Search for "Gastner" in the text box.
  4. Observe the brutalist hover effects on doctor cards.

**3. Patient Dashboard & Responsive Design**
- **Implementation & Value:** `PatientController::dashboard` fetches appointments. The UI uses Bootstrap utility classes (`d-md-table` vs `d-md-none`) to switch between a table view on desktop and a "Card Stack" view on mobile.
- **Demo Steps (UI):**
  1. Login as `john@example.com`.
  2. Open browser DevTools (F12) and toggle "Device Toolbar" (Mobile view).
  3. Observe the appointment table transform into stacked, touch-friendly cards.

**4. Booking an Appointment (Create)**
- **Implementation & Value:** `AppointmentController::create` handles the logic. It validates exactly 30-minute slots, checks clinic hours, and prevents Sunday bookings.
- **Demo Steps (UI):**
  1. Go to a doctor's booking page.
  2. Choose a reason (e.g., "General Consultation").
  3. Click a 30-minute slot on the calendar.
  4. Observe the "Confirm Booking" button becomes active.
- **Bypassing Client-Side Validation:**
  ```bash
  # Attempt to book a slot on a Sunday (2026-04-05 is a Sunday)
  # Requires a valid PHPSESSID from a logged-in patient
  curl -X POST http://localhost/api/appointments/book \
       -H "Content-Type: application/json" \
       -H "Cookie: PHPSESSID=your_session_id" \
       -d '{"doctor_id":1, "start_time":"2026-04-05T10:00:00", "reason":"Checkup"}'
  # Observe: {"success":false,"message":"Closed on Sundays."}
  ```

**5. Medical Profile Management (Update)**
- **Implementation & Value:** `PatientController::updateProfile` manages the `medical_records` table. It uses a database transaction to ensure `users` and `medical_records` are updated atomically.
- **Demo Steps (UI):**
  1. Navigate to "My Profile".
  2. Update "Allergies" to "Peanuts".
  3. Save and refresh; observe data persistence.

**6. Account Deletion (Soft Delete/Anonymization)**
- **Implementation & Value:** `PatientController::deleteAccount` anonymizes the user's email, clears the password hash, and sets the name to "Deleted Patient". It also cancels all upcoming appointments.
- **Demo Steps (Terminal):**
  1. Delete an account via the UI.
  2. Run: `docker compose exec db mysql -u root -p$DB_PASS scott_jones_medical -e "SELECT full_name, email, password_hash FROM users WHERE full_name='Deleted Patient';"`
  3. Observe the randomized email and empty password hash.

---

### 8.2 Advanced Features

**1. Concurrency-Safe Booking (FOR UPDATE)**
- **Implementation & Value:** Prevents "Double Booking" using SQL row-level locks. In `AppointmentController::create`, the system selects existing slots `FOR UPDATE` inside a transaction.
- **Demo Steps (Code):**
  1. Show `src/Controllers/AppointmentController.php` line ~68: `$stmt = $this->db->prepare("... FOR UPDATE");`.
  2. Explain that if two patients click "Confirm" at the same time, the DB queues the second request until the first one commits.

**2. Rescheduling with 24h Policy**
- **Implementation & Value:** `AppointmentController::reschedule` calculates the time difference. If the appointment is less than 24 hours away, rescheduling is blocked.
- **Demo Steps (UI):**
  1. Try to reschedule an appointment that starts in 2 hours.
  2. Observe the error: "Cannot reschedule within 24h."

**3. Doctor Leave Management with Conflict Detection**
- **Implementation & Value:** Doctors can mark leave in their dashboard. The system checks if any appointments exist during the requested leave period before allowing it.
- **Demo Steps (UI):**
  1. Login as a Doctor.
  2. On the calendar, drag to select a day for leave where an appointment already exists.
  3. Observe the error notification.

**4. PDF Medical Record Export (dompdf)**
- **Implementation & Value:** `PatientController::exportPdf` uses `dompdf` to render `views/pdf/medical-report.php`. This provides a professional, clinic-branded document for patients.
- **Demo Steps (UI):**
  1. Go to "My Profile".
  2. Click "Download Medical Report".
  3. Open the PDF to see the structured data.

**5. Secure Password Reset (Mailpit Integration)**
- **Implementation & Value:** Uses `PHPMailer` and expiring tokens. In development, emails are captured by Mailpit.
- **Demo Steps (Terminal/UI):**
  1. Go to `/forgot-password` and enter an email.
  2. Navigate to `http://localhost:8025` (Mailpit).
  3. Open the email and click the link to reset.

**6. Google Maps with Two-Way Synchronization**
- **Implementation & Value:** `ClinicController` integrates JS maps. Hovering over a clinic list item bounces the map marker; clicking a marker scrolls the list to the card.
- **Demo Steps (UI):**
  1. Go to `/clinics`.
  2. Hover over a clinic card; watch the marker bounce.
  3. Click a map marker; watch the sidebar scroll and flash the card.

**7. Doctor Blog CRUD & Sanitization**
- **Implementation & Value:** `BlogController` uses `SanitizerService` to allow `<b>`, `<i>`, and `<ul>` tags while stripping `<script>` or `onclick` attributes.
- **Demo Steps (UI):**
  1. As a doctor, create a blog post with `<b>Hello</b><script>alert(1)</script>`.
  2. View the post; observe "Hello" is bold, but no alert appears.
- **Bypassing Client-Side Validation:**
  ```bash
  # Post a blog with malicious HTML via cURL
  curl -X POST http://localhost/doctor/blogs/add \
       -H "Cookie: PHPSESSID=your_doctor_session" \
       -d "title=Malicious Post" \
       -d "content=<b>Bold</b><iframe src='javascript:alert(1)'></iframe>"
  # Verify in DB/UI that the <iframe> was stripped.
  ```

**8. Dashboard Analytics (Chart.js)**
- **Implementation & Value:** Aggregates appointment reasons using `GROUP BY` in SQL and renders a doughnut chart.
- **Demo Steps (UI):**
  1. As a doctor, hover over the chart on the dashboard.
  2. Click a legend item to hide/show data segments.

---

### 8.3 Innovative Processes

**1. AI-Powered Symptom Matcher (Gemini)**
- **Implementation & Value:** `AIService` sends patient symptoms to Gemini 3 Flash. It forces a JSON response schema for reliability.
- **Demo Steps (UI):**
  1. Go to `/ai-matcher`.
  2. Input: "I have a sharp chest pain and my left arm is numb."
  3. Observe the recommendation (Cardiology) and the AI explanation.
  4. Note the "Token Usage" stats in the results.

**2. Buildless Preact Frontend Architecture**
- **Implementation & Value:** Uses Native ES Modules and Import Maps. No `npm install` or `npm run build` is required for the frontend.
- **Demo Steps (Code):**
  1. Open `includes/header.php` to show the `<script type="importmap">`.
  2. Open `public/js/BookingApp.js` to show raw, unbundled Preact code running directly in the browser.

**3. Neo-Swiss Brutalist Design System**
- **Implementation & Value:** Rejecting "safe" medical blues for high-contrast, accessible, and authoritative design. Uses 0px border-radius and heavy offset shadows.
- **Demo Steps (UI):**
  1. Toggle "Reduce Motion" in your OS.
  2. Observe the map disappears and is replaced by text (Accessibility feature).
  3. Tab through the page to see the high-visibility "Safety Vermilion" focus rings.

**4. Custom MVC Framework & PSR-4**
- **Implementation & Value:** Lightweight routing in `index.php` with zero framework overhead.
- **Demo Steps (Code):**
  1. Show `composer.json` for the `Sjm\\` namespace mapping.
  2. Show `public/index.php` handling the request lifecycle.

**5. Containerized Development (Docker Compose)**
- **Implementation & Value:** A single `compose.yaml` spins up PHP 8.2, MySQL 8.0, and Mailpit.
- **Demo Steps (Terminal):**
  1. `docker compose ps` to show the three-tier architecture.
  2. Explain the use of `.env` for secret management.

**6. Automated CI/CD to GCP Compute Engine**
- **Implementation & Value:** GitHub Actions (`deploy-gce.yml`) automates deployment on push to `main`.
- **Demo Steps (UI):**
  1. Open the project repository on GitHub.
  2. Navigate to the "Actions" tab.
  3. Open the latest successful deployment workflow run.
  4. Expand the "Deploy to GCE" step to show the automated SSH commands executing `docker compose pull` and `docker compose up -d`.
- **Tradeoff Justification:** We chose VM-based Docker over Serverless (Cloud Run) to maintain persistent session state via `Zebra_Session` in the same network without high latency.

**7. Accessibility & WCAG 2.1 AA Compliance**
- **Implementation & Value:** The system implements semantic HTML5, explicit `<label>` associations, and `aria-live` regions for dynamic content. We utilize a custom "Safety Vermilion" focus-visible ring for keyboard navigation.
- **Tradeoff Justification:** Brutalist design often sacrifices usability for aesthetic. We balanced this by strictly following WCAG contrast guidelines and adding "Reduce Motion" media query support, which replaces the interactive Google Map with a static list for users with vestibular disorders.
- **Demo Steps (UI):**
  1. Use the `Tab` key to navigate the home page; observe the high-visibility focus indicator.
  2. Use a screen reader (e.g., VoiceOver/NVDA) on the Specialist Directory; observe that filtering results are announced via `aria-live="polite"`.
  3. Show the code in `header.php` where `og:image` and `alt` tags are defined for SEO and accessibility.

**8. Conflict-Free Modular Architecture**
- **Implementation & Value:** By strictly separating business logic into `src/Controllers`, data access into the `Database` singleton, and presentation into `views/`, multiple team members can work on different features (e.g., one on Blogs, one on Bookings) without ever touching the same files.
- **Tradeoff Justification:** While a single-file "spaghetti" script is faster to prototype, this modular approach prevents 90% of git merge conflicts during collaborative development, which was a critical requirement for our team's velocity.
- **Demo Steps (Terminal):**
  1. `ls src/Controllers` to show the distinct files for each feature.
  2. `ls views/` to show the corresponding presentation files.
  3. Explain how this "one-feature-one-file" policy kept our git history clean.

## 9. Skills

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

task:


credentials:
- john@example.com Pat@Secure2026!
- gastner@scottjones.med Doc@Secure2026!

docker server has been started with `docker compose up -d`

`use a11y-accessibility` MCP for accessibility testing, and `use playwright` MCP to test the website and flow

we are B+ students trying get an A+. our assignment is in @assignments/Project\ Guide.md & @assignments/Project\ FAQ.md

we have done our presentation in @DEMO_SCRIPT.md . NOTE: the split is done for demo purposes between 5 people, but in reality Joseph done the most work, followed by Jay Ki. Joseph is an expert in web architecture & backend & CICD.

read the codebase

now we are doing our report. First read @Final_Report_SJM.md Are we missing anything? Delegate subagents as necessary for each point

read the codebase as necessary

my friend has feedback is it valid

```
I think the intro we can talk more about what scott jones does as a company like example after first sentence: Scott Jones Medical operates five multi-specialty clinics across Singapore, serving both patients and a team of 7+ doctors across departments including Cardiology, Dermatology, and General Practice.

Some are the tone seems a bit unprofessional like a Buildless Preact approach for the frontend to avoid the mess of modern build tools like Vite or Webpack. unless this is to avoid ai detection then i understand

also, "Way too much time was spent debating the 'Brutalist' look"

maybe we can add a section for our testing of the website even though they didnt ask
```

I strongly feel we need a Testing Methodology section

next, We want to humanize the report `use humanizer` skill

if any task requires bullet points format all bullet points like this:
- `<point with description>`

points can be bolded, but this is banned:

* **point:** description

NOTE: No bolded headings at the start of bullets.
