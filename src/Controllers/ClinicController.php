<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class ClinicController extends BaseController {

    public function index(): void {
        try {
            $clinics = array_map(fn($row) => [
                'id' => $row['id'], 'name' => $row['name'], 'address' => $row['address'],
                'hours' => substr($row['opening_time'], 0, 5) . ' - ' . substr($row['closing_time'], 0, 5),
                'specialties' => $row['specialties'] ?? 'General Practice', 'lat' => $row['lat'], 'lng' => $row['lng'], 'image' => $row['image_url']
            ], $this->db->query("SELECT * FROM clinics ORDER BY id")->fetchAll());
            $this->render('clinic-search', compact('clinics'));
        } catch(PDOException $e) {
            die("Error loading clinics: " . $e->getMessage());
        }
    }
}
