-- /config/seed_data.sql

INSERT INTO clinics (name, address, opening_time, closing_time, image_url, lat, lng, specialties)
SELECT s.name, s.address, s.opening_time, s.closing_time, s.image_url, s.lat, s.lng, s.specialties
FROM (
    SELECT 'Central Clinic' AS name, '71 Irrawaddy Rd, Singapore 329562' AS address, '08:00:00' AS opening_time, '18:00:00' AS closing_time, 'large_clinic.jpg' AS image_url, 1.3225396 AS lat, 103.8458881 AS lng, 'General Practice, Orthopedics' AS specialties
    UNION ALL SELECT 'Northside Branch', '553 Woodlands Drive 44, Singapore 730553', '09:00:00', '17:00:00', 'small_clinic_1.jpg', 1.431541, 103.795039, 'Cardiology, Neurology'
    UNION ALL SELECT 'Southside Branch', '301 Jln. Bukit Ho Swee, Singapore 169568', '09:00:00', '17:00:00', 'small_clinic_2.jpg', 1.2874063, 103.8275396, 'Pediatrics, General Practice'
) s
LEFT JOIN clinics c ON c.name = s.name
WHERE c.id IS NULL;


-- doctor password: Doc@Secure2026!
-- patient password: Pat@Secure2026!
INSERT INTO users (role, full_name, email, password_hash)
SELECT s.role, s.full_name, s.email, s.password_hash
FROM (
    SELECT 'doctor' AS role, 'Zhengchen Zhang' AS full_name, 'zhang@scottjones.med' AS email, '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq' AS password_hash
    UNION ALL SELECT 'doctor', 'Abhishek Nalam', 'nalam@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'doctor', 'Shang-Wei Lin', 'lin@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'doctor', 'Yuan Li', 'li@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'doctor', 'Kent Lam', 'lam@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'doctor', 'Ryan Kirwan', 'kirwan@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'doctor', 'Michael Thorsten Gastner', 'gastner@scottjones.med', '$2y$10$XY0zfZ3680n6JLaNnVz1H.rFC5.805XT.VP/Yy2R.VxT4/KqDUrQq'
    UNION ALL SELECT 'patient', 'John Doe', 'john@example.com', '$2y$10$dSens8dFl5BeB5pZbIWK8eksFXygLQeGmavtl4PyXdnu8i9JvEz46'
    UNION ALL SELECT 'patient', 'Jane Edge', 'jane.edge@example.com', '$2y$10$dSens8dFl5BeB5pZbIWK8eksFXygLQeGmavtl4PyXdnu8i9JvEz46'
) s 
LEFT JOIN users u ON u.email = s.email
WHERE u.id IS NULL;

INSERT INTO doctors (user_id, clinic_id, specialty, bio, portrait_url)
SELECT u.id, s.clinic_id, s.specialty, s.bio, s.portrait_url
FROM (
    SELECT 'zhang@scottjones.med' AS email, 1 AS clinic_id, 'Cardiology' AS specialty, 'Expert in heart conditions.' AS bio, 'Zhengchen_Zhang.jpg' AS portrait_url
    UNION ALL SELECT 'nalam@scottjones.med', 1, 'Neurology', 'Specialist in brain and nervous system.', 'Abhishek_Nalam.jpg'
    UNION ALL SELECT 'lin@scottjones.med', 2, 'Pediatrics', 'Dedicated to children''s health.', 'Shang-Wei_Lin.jpg'
    UNION ALL SELECT 'li@scottjones.med', 2, 'Dermatology', 'Skin specialist.', 'Yuan_Li.jpg'
    UNION ALL SELECT 'lam@scottjones.med', 3, 'Orthopedics', 'Bone and joint expert.', 'Kent_Lam.jpg'
    UNION ALL SELECT 'kirwan@scottjones.med', 3, 'General Practice', 'Family medicine.', 'Ryan_Kirwan.jpg'
    UNION ALL SELECT 'gastner@scottjones.med', 1, 'Oncology', 'Cancer specialist.', 'Michael_Thorsten_Gastner.jpg'
) s
JOIN users u ON u.email = s.email
LEFT JOIN doctors d ON d.user_id = u.id
WHERE d.id IS NULL;

INSERT INTO medical_records (patient_id, blood_type, allergies, past_medical_history)
SELECT u.id, s.blood_type, s.allergies, s.past_medical_history
FROM (
    SELECT 'john@example.com' AS email, 'O+' AS blood_type, 'Penicillin; Dust mite sensitivity' AS allergies, 'Childhood asthma (resolved), appendectomy in 2018, family history of hypertension' AS past_medical_history
    UNION ALL SELECT 'jane.edge@example.com', 'AB-', 'No known drug allergies (NKDA)', 'Type 2 diabetes (controlled with metformin), mild hypertension'
) s
JOIN users u ON u.email = s.email
LEFT JOIN medical_records mr ON mr.patient_id = u.id
WHERE mr.id IS NULL;

-- Seed appointments
INSERT INTO appointments (patient_id, doctor_id, start_time, end_time, status, reason, notes)
SELECT p.id, d.id, s.start_time, s.end_time, s.status, s.reason, s.notes
FROM (
    -- March 2026 (Will trigger lazy-update to 'completed' on March 31st)
    SELECT 'john@example.com' AS patient_email, 'zhang@scottjones.med' AS doctor_email, '2026-03-15 09:30:00' AS start_time, '2026-03-15 10:00:00' AS end_time, 'booked' AS status, 'Specialist Referral' AS reason, 'Initial consultation before April visits.' AS notes
    UNION ALL SELECT 'jane.edge@example.com', 'nalam@scottjones.med', '2026-03-20 14:00:00', '2026-03-20 14:30:00', 'booked', 'General Consultation', 'Blood pressure review.'

    -- April 2026 John Doe
    UNION ALL SELECT 'john@example.com', 'zhang@scottjones.med', '2026-04-02 09:30:00', '2026-04-02 10:00:00', 'booked', 'General Consultation', 'Routine checkup.'
    UNION ALL SELECT 'john@example.com', 'zhang@scottjones.med', '2026-04-09 10:00:00', '2026-04-09 10:30:00', 'booked', 'Follow-up Visit', 'Checking ECG results.'
    UNION ALL SELECT 'john@example.com', 'lin@scottjones.med', '2026-04-14 11:00:00', '2026-04-14 11:30:00', 'booked', 'Specialist Referral', 'Referred for minor issues.'
    UNION ALL SELECT 'john@example.com', 'kirwan@scottjones.med', '2026-04-21 14:00:00', '2026-04-21 14:30:00', 'booked', 'Acute Illness', 'Patient reported fever and chills.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-01 09:30:00', '2026-04-01 10:00:00', 'booked', 'General Consultation', 'Patient feels weak.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-06 10:00:00', '2026-04-06 10:30:00', 'rescheduled', 'Medical Report', 'Rescheduled to next day.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-07 10:00:00', '2026-04-07 10:30:00', 'booked', 'Medical Report', 'Completed report for insurance.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-13 11:00:00', '2026-04-13 11:30:00', 'cancelled', 'Follow-up Visit', 'Patient did not show up.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-16 09:30:00', '2026-04-16 10:00:00', 'booked', 'Follow-up Visit', 'Check progress on medication.'
    UNION ALL SELECT 'john@example.com', 'gastner@scottjones.med', '2026-04-24 16:00:00', '2026-04-24 16:30:00', 'booked', 'Other', 'Wants to discuss diet plan.'

    -- April 2026 Jane Edge
    UNION ALL SELECT 'jane.edge@example.com', 'nalam@scottjones.med', '2026-04-03 13:00:00', '2026-04-03 13:30:00', 'booked', 'General Consultation', 'Initial consultation.'
    UNION ALL SELECT 'jane.edge@example.com', 'nalam@scottjones.med', '2026-04-10 13:30:00', '2026-04-10 14:00:00', 'rescheduled', 'Medical Report', 'Needs documentation. Rescheduled by patient.'
    UNION ALL SELECT 'jane.edge@example.com', 'nalam@scottjones.med', '2026-04-11 13:30:00', '2026-04-11 14:00:00', 'booked', 'Medical Report', 'Rescheduled from yesterday.'
    UNION ALL SELECT 'jane.edge@example.com', 'lin@scottjones.med', '2026-04-17 09:00:00', '2026-04-17 09:30:00', 'cancelled', 'Follow-up Visit', 'Patient cancelled due to feeling better.'
    UNION ALL SELECT 'jane.edge@example.com', 'gastner@scottjones.med', '2026-04-23 15:00:00', '2026-04-23 15:30:00', 'booked', 'Other', 'General discussion about risk factors.'
    UNION ALL SELECT 'jane.edge@example.com', 'gastner@scottjones.med', '2026-04-01 14:00:00', '2026-04-01 14:30:00', 'booked', 'Follow-up Visit', 'Checked white blood cell count.'
    UNION ALL SELECT 'jane.edge@example.com', 'gastner@scottjones.med', '2026-04-08 15:00:00', '2026-04-08 15:30:00', 'booked', 'Specialist Referral', 'Referred to general surgeon.'
    UNION ALL SELECT 'jane.edge@example.com', 'gastner@scottjones.med', '2026-04-14 13:00:00', '2026-04-14 13:30:00', 'booked', 'General Consultation', 'Routine checkup.'
    UNION ALL SELECT 'jane.edge@example.com', 'gastner@scottjones.med', '2026-04-17 14:30:00', '2026-04-17 15:00:00', 'booked', 'Acute Illness', 'Sudden pain in abdomen.'
) s
JOIN users p ON p.email = s.patient_email
JOIN users du ON du.email = s.doctor_email
JOIN doctors d ON d.user_id = du.id
LEFT JOIN appointments a ON a.patient_id = p.id AND a.doctor_id = d.id AND a.start_time = s.start_time
WHERE a.id IS NULL;

-- Seed leave periods
INSERT INTO doctor_leaves (doctor_id, leave_start_date, leave_end_date)
SELECT d.id, s.leave_start_date, s.leave_end_date
FROM (
    -- April 2026 Mock Leaves
    SELECT 'zhang@scottjones.med' AS email, '2026-04-06' AS leave_start_date, '2026-04-08' AS leave_end_date
    UNION ALL SELECT 'lin@scottjones.med', '2026-04-15', '2026-04-16'
    UNION ALL SELECT 'gastner@scottjones.med', '2026-04-10', '2026-04-11'
    UNION ALL SELECT 'gastner@scottjones.med', '2026-04-20', '2026-04-22'
) s
JOIN users u ON u.email = s.email
JOIN doctors d ON d.user_id = u.id
LEFT JOIN doctor_leaves dl
    ON dl.doctor_id = d.id
    AND dl.leave_start_date = s.leave_start_date
    AND dl.leave_end_date = s.leave_end_date
WHERE dl.id IS NULL;

-- Seed some initial blogs
INSERT INTO blogs (doctor_id, title, content)
SELECT d.id, s.title, s.content
FROM (
    SELECT 'zhang@scottjones.med' AS email, 'Understanding Heart Health' AS title, '<p>Maintaining a healthy heart requires a combination of balanced diet, regular exercise, and regular check-ups. In this post, we discuss the key indicators of cardiovascular health.</p>' AS content
    UNION ALL SELECT 'nalam@scottjones.med', 'Advances in Neurology', '<p>The brain is an incredibly complex organ. Recent studies have shed new light on how sleep impacts neurological long-term health and memory retention.</p>'
    UNION ALL SELECT 'lin@scottjones.med', 'Pediatric Care Essentials', '<p>Ensuring your child receives the right nutrition early on sets the foundation for a lifetime of wellness. Here are our top tips for parents.</p>'
    UNION ALL SELECT 'gastner@scottjones.med', 'When to Seek an Oncology Screening', '<p>Early screening improves treatment outcomes. In this article, I explain common warning signs, family history risk factors, and what to expect during your first oncology consultation.</p>'
    UNION ALL SELECT 'gastner@scottjones.med', 'Managing Side Effects During Treatment', '<p>Cancer treatment can affect appetite, sleep, and energy levels. These practical tips can help patients and caregivers manage day-to-day side effects safely between visits.</p>'
) s
JOIN users u ON u.email = s.email
JOIN doctors d ON d.user_id = u.id
LEFT JOIN blogs b ON b.title = s.title AND b.doctor_id = d.id
WHERE b.id IS NULL;

-- Seed expired password reset link
INSERT INTO password_resets (user_id, token, expires_at)
SELECT u.id, s.token, s.expires_at
FROM (
    SELECT 'john@example.com' AS email, 'demo_expired_token_12345' AS token, '2026-03-30 12:00:00' AS expires_at
) s
JOIN users u ON u.email = s.email
LEFT JOIN password_resets pr ON pr.token = s.token
WHERE pr.id IS NULL;


-- Seed expired password reset link for Demo
INSERT INTO password_resets (user_id, token, expires_at)
SELECT u.id, s.token, s.expires_at
FROM (
    SELECT 'john@example.com' AS email, 'demo_expired_token_12345' AS token, '2026-03-30 12:00:00' AS expires_at
) s
JOIN users u ON u.email = s.email
LEFT JOIN password_resets pr ON pr.token = s.token
WHERE pr.id IS NULL;

