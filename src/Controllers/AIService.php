<?php
declare(strict_types=1);

namespace Sjm\Controllers;

use PDO;
use Gemini;
use Gemini\Data\GenerationConfig;
use Gemini\Enums\ResponseMimeType;
use Gemini\Exceptions\ErrorException;

class AIService extends BaseController {

    public function matchSymptoms(): void {
        $this->requirePost(true);
        $input = $this->getJsonInput();
        $symptoms = $input['symptoms'] ?? '';
        if (empty($symptoms)) $this->json(['error' => 'Please describe symptoms.']);

        $apiKey = getenv('GEMINI_API_KEY');
        if (!$apiKey) {
            $this->json(['specialty' => 'General Practice', 'explanation' => 'Recommend consulting a GP first.']);
            return;
        }

        try {
            $client = Gemini::client($apiKey);
            $model = 'gemini-3-flash-preview';
            
            $prompt = "Analyze symptoms: '$symptoms'. Recommend ONE specialty from: Cardiology, Neurology, Pediatrics, Dermatology, Orthopedics, General Practice, Oncology. JSON format: {\"specialty\": \"Name\", \"explanation\": \"Reason\"}";

            $generationConfig = new GenerationConfig(
                responseMimeType: ResponseMimeType::APPLICATION_JSON
            );
            
            $response = $client->generativeModel(model: $model)
                ->withGenerationConfig($generationConfig)
                ->generateContent($prompt);

            $parsed = $response->json();
            
            if ($parsed && isset($parsed->specialty)) {
                $usage = $response->usageMetadata;
                $this->json([
                    'specialty' => $parsed->specialty,
                    'explanation' => $parsed->explanation,
                    'stats' => [
                        'prompt_tokens' => $usage->promptTokenCount,
                        'candidates_tokens' => $usage->candidatesTokenCount,
                        'total_tokens' => $usage->totalTokenCount
                    ]
                ]);
                return;
            }
        } catch (\Throwable $e) { 
            error_log("AI Service Error: " . $e->getMessage());
            $this->json(['error' => 'The AI symptom analysis failed. Please try again later.'], 500);
            return;
        }

        $this->json(['error' => 'Could not determine a specialty from the provided symptoms.'], 422);
    }
}
