<?php
// /config/init_db.php

require_once __DIR__ . '/database.php';

echo "Starting database initialization...\n";

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die("Failed to connect to the database.\n");
}

// 1. Load Schema
$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
try {
    $db->exec($schemaSql);
    echo "Schema created successfully.\n";
} catch (PDOException $e) {
    die("Error creating schema: " . $e->getMessage() . "\n");
}

// 2. Check if already seeded
$stmt = $db->query("SELECT COUNT(*) FROM users");
$count = $stmt->fetchColumn();
if ($count > 0) {
    echo "Database already seeded.\n";
    exit;
}

// 3. Insert Clinics
$clinics = [
    ['Central Clinic', '123 Main St, Central District', '08:00:00', '18:00:00', 'large_clinic.jpg'],
    ['Northside Branch', '456 North Ave', '09:00:00', '17:00:00', 'small_clinic_1.jpg'],
    ['Southside Branch', '789 South Blvd', '09:00:00', '17:00:00', 'small_clinic_2.jpg']
];
$stmt = $db->prepare("INSERT INTO clinics (name, address, opening_time, closing_time, image_url) VALUES (?, ?, ?, ?, ?)");
foreach ($clinics as $clinic) {
    $stmt->execute($clinic);
}

// 5. Insert Doctors & corresponding Users
$doctorData = [
    ['Zhengchen Zhang', 'zhang@scottjones.med', 1, 'Cardiology', 'Expert in heart conditions.', 'Zhengchen_Zhang.jpg'],
    ['Abhishek Nalam', 'nalam@scottjones.med', 1, 'Neurology', 'Specialist in brain and nervous system.', 'Abhishek_Nalam.jpg'],
    ['Shang-Wei Lin', 'lin@scottjones.med', 2, 'Pediatrics', 'Dedicated to children\'s health.', 'Shang-Wei_Lin.jpg'],
    ['Yuan Li', 'li@scottjones.med', 2, 'Dermatology', 'Skin specialist.', 'Yuan_Li.jpg'],
    ['Kent Lam', 'lam@scottjones.med', 3, 'Orthopedics', 'Bone and joint expert.', 'Kent_Lam.jpg'],
    ['Ryan Kirwan', 'kirwan@scottjones.med', 3, 'General Practice', 'Family medicine.', 'Ryan_Kirwan.jpg'],
    ['Michael Thorsten Gastner', 'gastner@scottjones.med', 1, 'Oncology', 'Cancer specialist.', 'Michael_Thorsten_Gastner.jpg']
];

$userStmt = $db->prepare("INSERT INTO users (role, full_name, email, password_hash) VALUES ('doctor', ?, ?, ?)");
$docStmt = $db->prepare("INSERT INTO doctors (user_id, clinic_id, specialty, bio, portrait_url) VALUES (?, ?, ?, ?, ?)");
$defaultDocPassword = password_hash('doctor123', PASSWORD_DEFAULT);

foreach ($doctorData as $doc) {
    $userStmt->execute([$doc[0], $doc[1], $defaultDocPassword]);
    $userId = $db->lastInsertId();
    $docStmt->execute([$userId, $doc[2], $doc[3], $doc[4], $doc[5]]);
}

// 6. Insert a Test Patient
$patientPassword = password_hash('patient123', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO users (role, full_name, email, password_hash) VALUES ('patient', 'John Doe', 'john@example.com', ?)");
$stmt->execute([$patientPassword]);
$patientId = $db->lastInsertId();

$stmt = $db->prepare("INSERT INTO medical_records (patient_id, blood_type, allergies, past_medical_history) VALUES (?, 'O+', 'Penicillin', 'None')");
$stmt->execute([$patientId]);

echo "Database seeded successfully.\n";
