<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HuggingFaceService
{
    private string $baseUrl = 'https://text.pollinations.ai/openai';
    private string $model = 'openai';

    public function processNews(string $title, string $description, string $source): array
    {
        try {
            $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->timeout(30)
            ->post($this->baseUrl, [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Ты AI-аналитик новостей об ИИ. Определи, относится ли новость к ИИ/ML/нейросетям/LLM/компьютерному зрению/NLP/робототехнике. Если НЕТ — ответь: NOT_AI. Если ДА — ответь: AI|краткое саммари на русском (2-3 предложения, до 200 символов). Только текст, без markdown.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Источник: {$source}\nЗаголовок: {$title}\nОписание: {$description}"
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 300,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                $content = trim($content);

                if (str_starts_with($content, 'NOT_AI')) {
                    return ['is_ai' => false, 'summary' => ''];
                }

                if (str_starts_with($content, 'AI|')) {
                    return ['is_ai' => true, 'summary' => substr($content, 3)];
                }

                return ['is_ai' => true, 'summary' => substr($content, 0, 200)];
            }

            Log::error('Pollinations API error', [
                'status' => $response->status(),
                'body' => $response->body(),
                'title' => $title,
            ]);
            return ['is_ai' => false, 'summary' => ''];

        } catch (\Exception $e) {
            Log::error('Pollinations exception', ['message' => $e->getMessage(), 'title' => $title]);
            return ['is_ai' => false, 'summary' => ''];
        }
    }
}
