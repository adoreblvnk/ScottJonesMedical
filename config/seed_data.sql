-- /config/seed_data.sql

INSERT INTO clinics (name, address, opening_time, closing_time, image_url)
SELECT s.name, s.address, s.opening_time, s.closing_time, s.image_url
FROM (
    SELECT 'Central Clinic' AS name, '123 Main St, Central District' AS address, '08:00:00' AS opening_time, '18:00:00' AS closing_time, 'large_clinic.jpg' AS image_url
    UNION ALL SELECT 'Northside Branch', '456 North Ave', '09:00:00', '17:00:00', 'small_clinic_1.jpg'
    UNION ALL SELECT 'Southside Branch', '789 South Blvd', '09:00:00', '17:00:00', 'small_clinic_2.jpg'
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
