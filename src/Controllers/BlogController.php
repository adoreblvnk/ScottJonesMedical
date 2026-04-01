<?php
namespace Sjm\Controllers;

use PDO;

use Sjm\Services\SanitizerService;

class BlogController extends BaseController {

    private function getDoctorId(): ?int {
        $stmt = $this->db->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $doctor = $stmt->fetch();
        return $doctor ? (int)$doctor['id'] : null;
    }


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
        $doctorId = $this->getDoctorId();
        if (!$doctorId) die("Doctor profile not found.");

        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE doctor_id = ? ORDER BY created_at DESC");
        $stmt->execute([$doctorId]);
        $this->render('doctor-blogs', ['blogs' => $stmt->fetchAll()]);
    }

    public function add(): void {
        $this->requireRole('doctor');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrfToken();
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $doctorId = $this->getDoctorId();
            
            if ($doctorId && $title && $content) {
                // Sanitize content (allow some HTML)
                $sanitizedContent = SanitizerService::sanitizeHtml($content);
                
                $stmt = $this->db->prepare("INSERT INTO blogs (doctor_id, title, content) VALUES (?, ?, ?)");
                $stmt->execute([$doctorId, $title, $sanitizedContent]);
                header('Location: /doctor/blogs');
                exit;
            }
        }
        $this->render('doctor-blog-form');
    }

    public function edit(): void {
        $this->requireRole('doctor');
        $blog_id = $GLOBALS['routeParam'];
        $doctorId = $this->getDoctorId();
        $stmt = $this->db->prepare("SELECT * FROM blogs WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$blog_id, $doctorId]);
        $blog = $stmt->fetch();
        if (!$blog) die("Blog not found or unauthorized.");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyCsrfToken();
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            if ($title && $content) {
                // Sanitize content (allow some HTML)
                $sanitizedContent = SanitizerService::sanitizeHtml($content);

                $stmt = $this->db->prepare("UPDATE blogs SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$title, $sanitizedContent, $blog_id]);
                header('Location: /doctor/blogs');
                exit;
            }
        }
        $this->render('doctor-blog-form', compact('blog'));
    }
    
    public function delete(): void {
        $this->requirePost();
        $this->requireRole('doctor');
        
        $id = $_POST['id'] ?? null;
        if ($id) {
            $doctorId = $this->getDoctorId();
            if ($doctorId) {
                // Fetch title for notification
                $stmt = $this->db->prepare("SELECT title FROM blogs WHERE id = ? AND doctor_id = ?");
                $stmt->execute([$id, $doctorId]);
                $blog = $stmt->fetch();

                if ($blog) {
                    $stmt = $this->db->prepare("DELETE FROM blogs WHERE id = ? AND doctor_id = ?");
                    $stmt->execute([$id, $doctorId]);
                    $_SESSION['success_message'] = "Blog post \"{$blog['title']}\" has been deleted.";
                }
            }
        }
        
        header('Location: /doctor/blogs');
        exit;
    }
}
