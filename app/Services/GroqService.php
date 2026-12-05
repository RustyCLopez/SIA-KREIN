<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqService
{
    public function assistAssessment(array $data): string
    {
        $key = config('services.groq.key');
        $model = config('services.groq.model');
        if (! $key || ! $model) {
            throw new RuntimeException('Groq configuration is missing.');
        }

        $instructions = 'You are a solar assessment assistant. Identify missing appliance wattage, suggest typical wattage ranges as estimates, and explain what the administrator should verify. Do not invent customer data or claim estimates are measured values. Do not calculate a final panel quantity; the application handles the calculation. Keep the response concise.';
        $response = Http::withToken($key)->acceptJson()->connectTimeout(8)->timeout(45)
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $instructions],
                    ['role' => 'user', 'content' => 'Review this preliminary solar assessment: '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
                ],
            ]);

        if ($response->failed()) {
            throw new GroqApiException('Groq request failed.', $response->status());
        }
        $text = $response->json('choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Groq returned no text.');
        }

        return trim($text);
    }
}
