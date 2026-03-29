<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use PDOException;

class ClinicController {
    public function __construct(private readonly PDO $db) {}

    public function index(): void {
        try {
            $stmt = $this->db->query("SELECT * FROM clinics ORDER BY id");
            $clinicsDb = $stmt->fetchAll();

            $clinics = [];
            foreach ($clinicsDb as $row) {
                $clinics[] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'address' => $row['address'],
                    'hours' => substr($row['opening_time'], 0, 5) . ' - ' . substr($row['closing_time'], 0, 5),
                    'specialties' => $row['specialties'] ?? 'General Practice',
                    'lat' => $row['lat'],
                    'lng' => $row['lng'],
                    'image' => $row['image_url']
                ];
            }

            require __DIR__ . '/../../views/clinic-search.php';
        } catch(PDOException $e) {
            echo "Error loading clinics: " . $e->getMessage();
        }
    }
}
