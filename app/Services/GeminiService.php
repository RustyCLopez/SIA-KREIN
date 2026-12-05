<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    public function assistAssessment(array $data): string
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model');

        if (empty($apiKey) || empty($model)) {
            throw new RuntimeException(
                'Gemini API configuration is missing.'
            );
        }

        $appliances = $data['appliances'] ?? [];

        $prompt = "
You are a solar assessment assistant.

Review the following solar assessment information:

Request type: " . ($data['request_type'] ?? 'Not provided') . "
System type: " . ($data['system_type'] ?? 'Not provided') . "
Monthly electricity bill: " . ($data['monthly_bill'] ?? 'Not provided') . "
Monthly electricity consumption (kWh): " . ($data['bill_kwh'] ?? 'Not provided') . "

Appliances:
" . json_encode($appliances, JSON_PRETTY_PRINT) . "

Your tasks:
1. Identify missing appliance wattage information.
2. Suggest typical wattage ranges when appropriate.
3. Clearly label suggested values as estimates, not verified specifications.
4. Identify missing information needed for solar assessment.
5. Explain what the HR/Admin should verify.

Important:
- Do not invent customer information.
- Do not claim estimated values are actual measurements.
- Do not calculate or invent a final solar panel quantity.
- The system's calculation service will calculate the panel quantity.
- Keep the response simple and organized.
";

        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])->acceptJson()->connectTimeout(8)->timeout(45)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent',
            [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
            ]
        );

        if ($response->failed()) {
            throw new RuntimeException('Gemini API request failed (HTTP '.$response->status().').');
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (empty($text)) {
            throw new RuntimeException(
                'Gemini returned an empty response.'
            );
        }

        return $text;
    }
}
