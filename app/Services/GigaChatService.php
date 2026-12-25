<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GigaChatService
{
    private string $apiToken;
    private string $baseUrl = 'https://router.huggingface.co/v1';
    private string $model = 'mistralai/Mistral-7B-Instruct-v0.3';

    public function __construct()
    {
        $this->apiToken = config('services.huggingface.api_token');
    }

    public function processNews(string $title, string $description, string $source): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
                'Content-Type' => 'application/json',
            ])
            ->timeout(60)
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Ты AI-аналитик новостей об искусственном интеллекте. Определи, относится ли новость к ИИ/ML/нейросетям/LLM/компьютерному зрению/NLP/робототехнике. Если НЕТ — верни {"is_ai": false, "summary": ""}. Если ДА — верни {"is_ai": true, "summary": "краткое саммари на русском, 2-3 предложения, до 200 символов"}. Отвечай ТОЛЬКО валидным JSON без markdown.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Источник: {$source}\nЗаголовок: {$title}\nОписание: {$description}\n\nВерни JSON:"
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 300,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                if (preg_match('/\{.*?\}/s', $content, $m)) {
                    $result = json_decode($m[0], true);
                    if ($result && isset($result['is_ai'])) {
                        return [
                            'is_ai' => (bool) $result['is_ai'],
                            'summary' => $result['summary'] ?? '',
                        ];
                    }
                }

                Log::warning('HF parse failed', ['content' => $content, 'title' => $title]);
                return ['is_ai' => true, 'summary' => substr(strip_tags($description), 0, 150)];
            }

            Log::error('HF API error', [
                'status' => $response->status(),
                'body' => $response->body(),
                'title' => $title,
            ]);
            return ['is_ai' => false, 'summary' => ''];

        } catch (\Exception $e) {
            Log::error('HF exception', ['message' => $e->getMessage(), 'title' => $title]);
            return ['is_ai' => false, 'summary' => ''];
        }
    }
}
