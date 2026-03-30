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


-- doctor password: doctor123
-- patient password: patient123
INSERT INTO users (role, full_name, email, password_hash)
SELECT s.role, s.full_name, s.email, s.password_hash
FROM (
    SELECT 'doctor' AS role, 'Zhengchen Zhang' AS full_name, 'zhang@scottjones.med' AS email, '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.' AS password_hash
    UNION ALL SELECT 'doctor', 'Abhishek Nalam', 'nalam@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'doctor', 'Shang-Wei Lin', 'lin@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'doctor', 'Yuan Li', 'li@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'doctor', 'Kent Lam', 'lam@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'doctor', 'Ryan Kirwan', 'kirwan@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'doctor', 'Michael Thorsten Gastner', 'gastner@scottjones.med', '$2y$10$keAtJ1s1Z4qHpZcM8duYDuHRLQ/5rN5zOQ/90gFuHhD7J7KiC7ed.'
    UNION ALL SELECT 'patient', 'John Doe', 'john@example.com', '$2y$10$fX87Lz/uw9eXprC2tHT9pe895ClbbDZRyU.hDtk8iijG.05FqG8aG'
    UNION ALL SELECT 'patient', 'Jane Edge', 'jane.edge@example.com', '$2y$10$fX87Lz/uw9eXprC2tHT9pe895ClbbDZRyU.hDtk8iijG.05FqG8aG'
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
SELECT u.id,
       'O+',
       'Penicillin; Dust mite sensitivity',
       'Childhood asthma (resolved), appendectomy in 2018, family history of hypertension'
FROM users u
LEFT JOIN medical_records mr ON mr.patient_id = u.id
WHERE u.email = 'john@example.com' AND mr.id IS NULL;

-- Backfill richer demo profile details for existing John account records
UPDATE medical_records mr
JOIN users u ON u.id = mr.patient_id
SET mr.blood_type = 'O+',
    mr.allergies = 'Penicillin; Dust mite sensitivity',
    mr.past_medical_history = 'Childhood asthma (resolved), appendectomy in 2018, family history of hypertension'
WHERE u.email = 'john@example.com'
  AND (mr.past_medical_history IS NULL OR mr.past_medical_history IN ('', 'None'));

-- Seed contrasting profile data for edge-case patient account
INSERT INTO medical_records (patient_id, blood_type, allergies, past_medical_history)
SELECT u.id,
       'AB-',
       'No known drug allergies (NKDA)',
       'Type 2 diabetes (controlled with metformin), mild hypertension'
FROM users u
LEFT JOIN medical_records mr ON mr.patient_id = u.id
WHERE u.email = 'jane.edge@example.com' AND mr.id IS NULL;

-- Backfill richer demo profile details for existing Jane account records
UPDATE medical_records mr
JOIN users u ON u.id = mr.patient_id
SET mr.blood_type = 'AB-',
    mr.allergies = 'No known drug allergies (NKDA)',
    mr.past_medical_history = 'Type 2 diabetes (controlled with metformin), mild hypertension'
WHERE u.email = 'jane.edge@example.com'
  AND (mr.past_medical_history IS NULL OR mr.past_medical_history IN ('', 'None'));

-- Seed additional appointments between demo patient and doctor
INSERT INTO appointments (patient_id, doctor_id, start_time, end_time, status, reason, notes)
SELECT p.id, d.id, s.start_time, s.end_time, s.status, s.reason, s.notes
FROM (
    SELECT TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00') AS start_time,
           TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:30:00') AS end_time,
           'booked' AS status,
           'Follow-up Visit' AS reason,
           'Review blood work and ongoing symptoms.' AS notes
    UNION ALL
    SELECT TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:00:00'),
           TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:45:00'),
           'rescheduled',
           'Medical Report',
           'Rescheduled by patient due to work commitments.'
    UNION ALL
    SELECT TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 8 DAY), '09:00:00'),
           TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 8 DAY), '09:30:00'),
           'completed',
           'Specialist Referral',
           'Routine progress review completed successfully.'
    UNION ALL
    SELECT TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '16:00:00'),
           TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '16:30:00'),
           'cancelled',
           'Follow-up Visit',
           'Cancelled due to patient travel.'
) s
JOIN users p ON p.email = 'john@example.com'
JOIN users du ON du.email = 'gastner@scottjones.med'
JOIN doctors d ON d.user_id = du.id
LEFT JOIN appointments a ON a.patient_id = p.id AND a.doctor_id = d.id AND a.start_time = s.start_time
WHERE a.id IS NULL;

-- Seed appointments for contrasting edge-case patient account
INSERT INTO appointments (patient_id, doctor_id, start_time, end_time, status, reason, notes)
SELECT p.id, d.id, s.start_time, s.end_time, s.status, s.reason, s.notes
FROM (
    SELECT TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '11:00:00') AS start_time,
           TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '11:30:00') AS end_time,
           'booked' AS status,
           'MEDICATION REVIEW' AS reason,
           NULL AS notes
    UNION ALL
    SELECT TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 12 DAY), '13:30:00'),
           TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 12 DAY), '14:00:00'),
           'completed',
           'GENERAL CONSULTATION',
           'Discussed blood pressure trend and glucose monitoring plan.'
) s
JOIN users p ON p.email = 'jane.edge@example.com'
JOIN users du ON du.email = 'gastner@scottjones.med'
JOIN doctors d ON d.user_id = du.id
LEFT JOIN appointments a ON a.patient_id = p.id AND a.doctor_id = d.id AND a.start_time = s.start_time
WHERE a.id IS NULL;

-- Seed leave periods for demo doctor account
INSERT INTO doctor_leaves (doctor_id, leave_start_date, leave_end_date)
SELECT d.id, s.leave_start_date, s.leave_end_date
FROM (
    SELECT DATE_ADD(CURDATE(), INTERVAL 14 DAY) AS leave_start_date,
           DATE_ADD(CURDATE(), INTERVAL 15 DAY) AS leave_end_date
    UNION ALL
    SELECT DATE_ADD(CURDATE(), INTERVAL 28 DAY),
           DATE_ADD(CURDATE(), INTERVAL 29 DAY)
) s
JOIN users u ON u.email = 'gastner@scottjones.med'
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
