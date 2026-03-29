<?php
// /public/index.php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

use Sjm\Controllers\AuthController;
use Sjm\Controllers\PatientController;
use Sjm\Controllers\DoctorController;
use Sjm\Controllers\DoctorDashboardController;
use Sjm\Controllers\AppointmentController;
use Sjm\Controllers\AIService;

// Initialize Database
$database = new Database();
$db = $database->getConnection();

// Initialize Zebra Session
// We pass the PDO connection so Zebra_Session can store sessions in the DB
// Assuming the session table is named 'session_data'
try {
    $session = new \Zebra_Session($db, 'session_data');
} catch (Exception $e) {
    die("Session initialization failed.");
}

// Simple Router
$route = isset($_GET['route']) ? rtrim($_GET['route'], '/') : 'home';

// Handle routing
switch ($route) {
    case 'home':
    case '':
        require __DIR__ . '/../views/home.php';
        break;
    case 'directory':
        $controller = new DoctorController($db);
        $controller->index();
        break;
    case 'ai-matcher':
        require __DIR__ . '/../views/ai-matcher.php';
        break;
    case 'login':
        $controller = new AuthController($db);
        $controller->login();
        break;
    case 'register':
        $controller = new AuthController($db);
        $controller->register();
        break;
    case 'logout':
        $controller = new AuthController($db);
        $controller->logout();
        break;
    case 'patient/dashboard':
        $controller = new PatientController($db);
        $controller->dashboard();
        break;
    case 'patient/book':
        $controller = new PatientController($db);
        $controller->book();
        break;
    case 'doctor/dashboard':
        $controller = new DoctorDashboardController($db);
        $controller->dashboard();
        break;
    case 'api/match-symptoms':
        $ai = new AIService($db);
        $ai->matchSymptoms();
        break;
    case 'api/appointments':
        $controller = new AppointmentController($db);
        $controller->getBookedSlots();
        break;
    case 'api/appointments/book':
        $controller = new AppointmentController($db);
        $controller->create();
        break;
    case 'api/appointments/cancel':
        $controller = new AppointmentController($db);
        $controller->cancel();
        break;
    case 'api/doctor/schedule':
        $controller = new DoctorDashboardController($db);
        $controller->getSchedule();
        break;
    case 'api/doctor/leave':
        $controller = new DoctorDashboardController($db);
        $controller->setLeave();
        break;
    case 'api/doctor/leave/cancel':
        $controller = new DoctorDashboardController($db);
        $controller->cancelLeave();
        break;
    default:
        http_response_code(404);
        echo "404 Not Found";
        break;
}
