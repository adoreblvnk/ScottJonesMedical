# Scott Jones Medical - TODO

## Priority 0 (Confirm Existing)

- [x] Verify reschedule flow end-to-end (patient dashboard -> booking page -> API -> old appointment set to `rescheduled`)
- [x] Add test checklist for reschedule edge cases (invalid `reschedule_id`, double booking, past slot, doctor on leave) - See `reschedule-test-checklist.md`

## Priority 1 (Must Fix)

- [x] Prevent doctor leave in the past (backend validation in leave API)
- [x] Prevent selecting past leave dates in calendar UI (frontend guard)
- [x] Add clear user-facing error for past leave attempts
- [x] Mobile usability: do not render FullCalendar on small devices
- [x] Mobile fallback (patient booking): show available slots as a list/cards instead of calendar
- [x] Mobile fallback (doctor dashboard): show today's schedule + leave controls as list-based UI
- [x] Add viewport breakpoint rule and feature flag logic for calendar vs mobile UI

## Priority 2 (High Impact)

- [x] Implement password reset for all users (patient + doctor)
- [x] Add forgot password page
- [x] Add reset password page (token-based)
- [x] Add reset token persistence (table + expiry + one-time use)
- [x] Send reset link by email
- [x] Reuse password complexity rules during reset

## Priority 3 (Feature Expansion)

- [ ] Add clinic search page (search by clinic name/address)
- [ ] Add clinic filters (opening hours, specialty availability)
- [ ] Add clinic route and navigation link
- [ ] Add clinic cards with details and CTA to view doctors
- [ ] Ensure responsive and accessible clinic search layout
- [ ] Add blog page (health education/news)
- [ ] Add blog route and navigation link
- [ ] Add at least 3 content posts with semantic structure (`article`, headings, alt text)
- [ ] Ensure responsive and accessible blog layout

## Priority 4 (A+ Scope Enhancements)

- [ ] Email notifications for booking created
- [ ] Email notifications for booking cancelled
- [ ] Email notifications for booking rescheduled
- [ ] Optional reminder email (24h before appointment)

## Priority 5 (Assessment Evidence)

- [ ] Accessibility validation pass (keyboard flow, focus visibility, contrast)
- [ ] Security validation pass (CSRF, SQL injection checks, XSS checks)
- [ ] Functional test checklist for major patient and doctor journeys
- [ ] Prepare demo credentials and demo script for presentation
- [ ] Add report evidence notes for individual contribution mapping

## 3-Month Execution Plan

### Month 1

- [ ] Leave past-date enforcement (frontend + backend)
- [x] Password reset full flow
- [ ] Regression checks for appointment booking/reschedule/cancel
- [ ] Mobile-first fallback for booking/schedule (no calendar on small screens)

### Month 2

- [ ] Notification system (booking lifecycle emails)
- [ ] Clinic search page and filtering workflow
- [ ] Blog feature and content workflow
- [ ] UX polish for doctor/patient dashboards

### Month 3

- [ ] Accessibility and validation hardening
- [ ] End-to-end testing and bug bash
- [ ] Presentation rehearsal and report finalization
