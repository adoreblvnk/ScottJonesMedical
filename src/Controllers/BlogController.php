<?php
namespace Sjm\Controllers;

use PDO;

class BlogController extends BaseController {

    public function index(): void {
        $stmt = $this->db->query("
            SELECT b.*, u.full_name as doctor_name 
            FROM blogs b JOIN doctors d ON b.doctor_id = d.id 
            JOIN users u ON d.user_id = u.id ORDER BY b.created_at DESC
        ");
        $this->render('blog', ['blogs' => $stmt->fetchAll()]);
    }

    public function doctorIndex(): void {
        $this->requireRole('doctor');
        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();
        if (!$doctor) die("Doctor profile not found.");

        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE doctor_id = ? ORDER BY created_at DESC");
        $stmt->execute([$doctor['id']]);
        $this->render('doctor-blogs', ['blogs' => $stmt->fetchAll()]);
    }

    public function add(): void {
        $this->requireRole('doctor');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctor = $stmt->fetch();
            if ($doctor && $title && $content) {
                $stmt = $this->db->prepare("INSERT INTO blogs (doctor_id, title, content) VALUES (?, ?, ?)");
                $stmt->execute([$doctor['id'], $title, $content]);
                header('Location: /doctor/blogs');
                exit;
            }
        }
        $this->render('doctor-blog-form');
    }

    public function edit(): void {
        $this->requireRole('doctor');
        $blog_id = $GLOBALS['routeParam'];
        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();
        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$blog_id, $doctor['id']]);
        $blog = $stmt->fetch();
        if (!$blog) die("Blog not found or unauthorized.");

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
        $this->render('doctor-blog-form', compact('blog'));
    }
    
    public function delete(): void {
        $this->requireRole('doctor', true);
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
        if ($id) {
            $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $doctor = $stmt->fetch();
            if ($doctor) {
                $stmt = $this->db->prepare("DELETE FROM blogs WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$id, $doctor['id']]);
                $this->json(['success' => true]);
            }
        }
        $this->json(['success' => false], 400);
    }
}
