<?php
namespace Sjm\Controllers;

use PDO;

class BlogController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function index() {
        $stmt = $this->db->query("
            SELECT b.*, u.full_name as doctor_name 
            FROM blogs b 
            JOIN doctors d ON b.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id 
            ORDER BY b.created_at DESC
        ");
        $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require __DIR__ . '/../../views/blog.php';
    }

    public function doctorIndex() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            header('Location: /login');
            exit;
        }

        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$doctor) {
            die("Doctor profile not found.");
        }
        $doctor_id = $doctor['id'];

        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE doctor_id = ? ORDER BY created_at DESC");
        $stmt->execute([$doctor_id]);
        $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/../../views/doctor-blogs.php';
    }

    public function add() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            header('Location: /login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');

            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($doctor && $title && $content) {
                $stmt = $this->db->prepare("INSERT INTO blogs (doctor_id, title, content) VALUES (?, ?, ?)");
                $stmt->execute([$doctor['id'], $title, $content]);
                header('Location: /doctor/blogs');
                exit;
            }
        }
        require __DIR__ . '/../../views/doctor-blog-form.php';
    }

    public function edit() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            header('Location: /login');
            exit;
        }

        $blog_id = $GLOBALS['routeParam'];

        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$blog_id, $doctor['id']]);
        $blog = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$blog) {
            die("Blog not found or unauthorized.");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if ($title && $content) {
                $stmt = $this->db->prepare("UPDATE blogs SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$title, $content, $blog_id]);
                header('Location: /doctor/blogs');
                exit;
            }
        }

        require __DIR__ . '/../../views/doctor-blog-form.php';
    }
    
    public function delete() {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
            header('Location: /login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $blog_id = $_POST['id'] ?? null;
            if ($blog_id) {
                $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($doctor) {
                    $stmt = $this->db->prepare("DELETE FROM blogs WHERE id = ? AND doctor_id = ?");
                    $stmt->execute([$blog_id, $doctor['id']]);
                }
            }
            header('Location: /doctor/blogs');
            exit;
        }
    }
}
