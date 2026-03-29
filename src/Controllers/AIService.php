<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use Sjm\Security\Csrf;
use PDO;

class AIService {
    public function __construct(private readonly PDO $db) {}

    public function matchSymptoms(): void {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }

        if (!Csrf::validateToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            echo json_encode(['error' => 'Invalid CSRF token.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $symptoms = $input['symptoms'] ?? '';

        if (empty($symptoms)) {
            echo json_encode(['error' => 'Please describe your symptoms.']);
            exit;
        }

        $apiKey = getenv('GEMINI_API_KEY');
        if (!$apiKey) {
            // Mock response if no valid key is provided
            $mockResponse = [
                'specialty' => 'General Practice',
                'explanation' => 'Based on your symptoms, we recommend consulting a General Practitioner first for a comprehensive evaluation.',
                'doctors' => [6] // Ryan Kirwan's ID from seed_db.sh sample data
            ];
            echo json_encode($mockResponse);
            exit;
        }

        // Call Gemini API (using curl for reliability without specific library documentation)
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => "You are a medical triage assistant. Analyze these symptoms: '$symptoms'. Recommend exactly ONE medical specialty from this list: Cardiology, Neurology, Pediatrics, Dermatology, Orthopedics, General Practice, Oncology. Respond ONLY in JSON format like this: {\"specialty\": \"Specialty Name\", \"explanation\": \"Short 1 sentence reason\"}"]
                    ]
                ]
            ],
            "generationConfig" => [
                "responseMimeType" => "application/json",
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $result = json_decode($response, true);
            $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($text, true);
            
            if ($parsed && isset($parsed['specialty'])) {
                // Return the parsed JSON directly
                echo json_encode([
                    'specialty' => $parsed['specialty'],
                    'explanation' => $parsed['explanation'],
                    'doctors' => [] // The frontend will filter the directory based on the specialty
                ]);
                exit;
            }
        }

        echo json_encode(['error' => 'Failed to analyze symptoms.']);
    }
}
