<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HuggingFaceService
{
    private string $textUrl = 'https://text.pollinations.ai/openai';

    /**
     * Только анализ текста новости
     */
    public function processNews(string $title, string $description, string $source): array
    {
        try {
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

            Log::error('AI error', ['status' => $response->status(), 'title' => $title]);
            return ['is_ai' => false, 'summary' => ''];

        } catch (\Exception $e) {
            Log::error('AI exception', ['message' => $e->getMessage(), 'title' => $title]);
            return ['is_ai' => false, 'summary' => ''];
        }
    }

    /**
     * Извлекает URL картинки из RSS item
     */
    public function extractImageFromRss(\SimpleXMLElement $item): ?string
    {
        // 1. enclosure (стандарт RSS)
        if (isset($item->enclosure['url'])) {
            $url = (string) $item->enclosure['url'];
            if ($this->isImage($url)) return $url;
        }

        // 2. media:content (RSS расширения)
        $media = $item->children('media', true);
        if (isset($media->content['url'])) {
            $url = (string) $media->content['url'];
            if ($this->isImage($url)) return $url;
        }

        // 3. media:thumbnail
        if (isset($media->thumbnail['url'])) {
            $url = (string) $media->thumbnail['url'];
            if ($this->isImage($url)) return $url;
        }

        // 4. Картинка внутри description (HTML img tag)
        $desc = (string) ($item->description ?? '');
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $desc, $m)) {
            if ($this->isImage($m[1])) return $m[1];
        }

        return null;
    }

    /**
     * Парсит HTML страницы и берёт og:image (главная картинка статьи)
     */
    public function extractOgImage(string $url): ?string
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; AI-News-Bot/1.0)'])
                ->get($url);

            if (!$response->successful()) return null;

            $html = $response->body();

            // og:image (самый надёжный источник)
            if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
                return $this->makeAbsolute($m[1], $url);
            }
            if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $m)) {
                return $this->makeAbsolute($m[1], $url);
            }

            // Первая большая картинка в статье
            if (preg_match('/<img[^>]+src=["\']([^"\']+\.(?:jpg|jpeg|png|webp))["\']/i', $html, $m)) {
                return $this->makeAbsolute($m[1], $url);
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function isImage(string $url): bool
    {
        return (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)(\?|$)/i', $url);
    }

    private function makeAbsolute(string $url, string $base): string
    {
        if (str_starts_with($url, 'http')) return $url;
        $parsed = parse_url($base);
        return $parsed['scheme'] . '://' . $parsed['host'] . $url;
    }
}
