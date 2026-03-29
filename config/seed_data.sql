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
SELECT u.id, 'O+', 'Penicillin', 'None'
FROM users u
LEFT JOIN medical_records mr ON mr.patient_id = u.id
WHERE u.email = 'john@example.com' AND mr.id IS NULL;

-- Seed some initial blogs
INSERT INTO blogs (doctor_id, title, content)
SELECT d.id, s.title, s.content
FROM (
    SELECT 'zhang@scottjones.med' AS email, 'Understanding Heart Health' AS title, '<p>Maintaining a healthy heart requires a combination of balanced diet, regular exercise, and regular check-ups. In this post, we discuss the key indicators of cardiovascular health.</p>' AS content
    UNION ALL SELECT 'nalam@scottjones.med', 'Advances in Neurology', '<p>The brain is an incredibly complex organ. Recent studies have shed new light on how sleep impacts neurological long-term health and memory retention.</p>'
    UNION ALL SELECT 'lin@scottjones.med', 'Pediatric Care Essentials', '<p>Ensuring your child receives the right nutrition early on sets the foundation for a lifetime of wellness. Here are our top tips for parents.</p>'
) s
JOIN users u ON u.email = s.email
JOIN doctors d ON d.user_id = u.id
LEFT JOIN blogs b ON b.title = s.title AND b.doctor_id = d.id
WHERE b.id IS NULL;
