<?php
// /public/index.php
require_once __DIR__ . '/../vendor/autoload.php';

use Sjm\Config\Database;
use Sjm\Controllers\AuthController;
use Sjm\Controllers\PatientController;
use Sjm\Controllers\DoctorController;
use Sjm\Controllers\DoctorDashboardController;
use Sjm\Controllers\AppointmentController;
use Sjm\Controllers\AIService;
use Sjm\Controllers\BlogController;
use Sjm\Controllers\ClinicController;
use Sjm\Controllers\HomeController;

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

//Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Simple Router
$route = isset($_GET['route']) ? rtrim($_GET['route'], '/') : 'home';

// Lazy-update past appointments to 'completed'
try {
    $db->exec("UPDATE appointments SET status = 'completed' WHERE end_time <= NOW() AND status IN ('booked', 'rescheduled')");
} catch (Exception $e) {
    // Silently ignore DB errors here to not break the page load
}

// Extract dynamic segment for routes like patient/reschedule/{id}
// e.g. route = "patient/reschedule/42" → base = "patient/reschedule", param = "42"
$routeParts = explode('/', $route);
$GLOBALS['routeParam'] = null;
 
// Check if last segment is numeric (a dynamic ID)
if (count($routeParts) > 1 && ctype_digit(end($routeParts))) {
    $GLOBALS['routeParam'] = array_pop($routeParts);
    $route = implode('/', $routeParts); // "patient/reschedule"
}

// Handle routing
switch ($route) {
    case 'home':
    case '':
        $controller = new HomeController($db);
        $controller->home();
        break;
    case 'about':
        $controller = new HomeController($db);
        $controller->about();
        break;
    case 'blog':
        $controller = new BlogController($db);
        $controller->index();
        break;
    case 'doctor/blogs':
        $controller = new BlogController($db);
        $controller->doctorIndex();
        break;
    case 'doctor/blogs/add':
        $controller = new BlogController($db);
        $controller->add();
        break;
    case 'doctor/blogs/edit':
        $controller = new BlogController($db);
        $controller->edit();
        break;
    case 'api/doctor/blogs/delete':
        $controller = new BlogController($db);
        $controller->delete();
        break;
    case 'clinics':
        $controller = new ClinicController($db);
        $controller->index();
        break;
    case 'directory':
        $controller = new DoctorController($db);
        $controller->index();
        break;
    case 'ai-matcher':
        $controller = new HomeController($db);
        $controller->aiMatcher();
        break;
    case 'login':
        $controller = new AuthController($db);
        $controller->login();
        break;
    case 'forgot-pwd':
        $controller = new AuthController($db);
        $controller->forgotPwd();
        break;
    case 'reset-pwd':
        $controller = new AuthController($db);
        $controller->resetPwd();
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
    case 'patient/reschedule':
        $controller = new PatientController($db);
        $controller->reschedule();
        break;
    case 'patient/profile':
        $controller = new PatientController($db);
        $controller->profile();
        break;
    case 'patient/profile/update':
        $controller = new PatientController($db);
        $controller->updateProfile();
        break;
    case 'patient/profile/delete':
        $controller = new PatientController($db);
        $controller->deleteAccount();
        break;
    case 'patient/profile/export-pdf':
        $controller = new PatientController($db);
        $controller->exportPdf();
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
    case 'api/appointments/reschedule':
        $controller = new AppointmentController($db);
        $controller->reschedule();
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
    case 'api/doctor/appointments/cancel':
        $controller = new DoctorDashboardController($db);
        $controller->cancelAppointment();
        break;
    default:
        http_response_code(404);
        echo "404 Not Found";
        break;
}
