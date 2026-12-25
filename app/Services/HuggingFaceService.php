<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class HuggingFaceService
{
    private string $textUrl = 'https://text.pollinations.ai/openai';
    private string $imageUrl = 'https://image.pollinations.ai/prompt';

    /**
     * Полный цикл: анализ + саммари + генерация картинки
     */
    public function processNews(string $title, string $description, string $source): array
    {
        try {
            // 1. Анализируем текст
            $analysis = $this->analyzeNews($title, $description, $source);
            
            if (!$analysis['is_ai']) {
                return ['is_ai' => false, 'summary' => '', 'image_url' => null];
            }

            // 2. Генерируем промпт для картинки
            $imagePrompt = $this->generateImagePrompt($title, $analysis['summary']);
            
            // 3. Генерируем картинку
            $imageUrl = $this->generateImage($imagePrompt, $title);

            return [
                'is_ai' => true,
                'summary' => $analysis['summary'],
                'image_url' => $imageUrl,
                'image_prompt' => $imagePrompt,
            ];

        } catch (\Exception $e) {
            Log::error('Service exception', ['message' => $e->getMessage(), 'title' => $title]);
            return ['is_ai' => false, 'summary' => '', 'image_url' => null];
        }
    }

    /**
     * Анализ новости через AI
     */
    private function analyzeNews(string $title, string $description, string $source): array
    {
        $response = Http::withHeaders(['Content-Type' => 'application/json'])
        ->timeout(30)
        ->post($this->textUrl, [
            'model' => 'openai',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Ты AI-аналитик новостей об искусственном интеллекте. Определи, относится ли новость к ИИ/ML/нейросетям/LLM/компьютерному зрению/NLP/робототехнике/автоматизации. Если НЕТ — ответь строго: NOT_AI. Если ДА — ответь в формате: AI|краткое саммари на русском языке (2-3 предложения, до 200 символов, интересно и понятно). Только текст, без markdown, без кавычек.'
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
            $content = trim($response->json('choices.0.message.content'));

            if (str_starts_with($content, 'NOT_AI')) {
                return ['is_ai' => false, 'summary' => ''];
            }

            if (str_starts_with($content, 'AI|')) {
                return ['is_ai' => true, 'summary' => substr($content, 3)];
            }

            return ['is_ai' => true, 'summary' => substr($content, 0, 200)];
        }

        return ['is_ai' => false, 'summary' => ''];
    }

    /**
     * Генерация промпта для картинки на английском
     */
    private function generateImagePrompt(string $title, string $summary): string
    {
        $response = Http::withHeaders(['Content-Type' => 'application/json'])
        ->timeout(20)
        ->post($this->textUrl, [
            'model' => 'openai',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Create a short image generation prompt in English (max 50 words) for this AI news. Make it visual, futuristic, cyberpunk style. Return ONLY the prompt, nothing else.'
                ],
                [
                    'role' => 'user',
                    'content' => "Title: {$title}\nSummary: {$summary}"
                ]
            ],
            'max_tokens' => 100,
        ]);

        if ($response->successful()) {
            return trim($response->json('choices.0.message.content'));
        }

        return 'futuristic AI technology, cyberpunk style, neon lights';
    }

    /**
     * Генерация картинки через Pollinations
     */
    private function generateImage(string $prompt, string $title): string
    {
        // Кодируем промпт для URL
        $encodedPrompt = urlencode($prompt . ', cyberpunk, neon, futuristic, high quality');
        $seed = crc32($title); // Одинаковый seed = одинаковая картинка для одного заголовка
        
        return "{$this->imageUrl}/{$encodedPrompt}?width=1200&height=800&seed={$seed}&nologo=true";
    }
}
