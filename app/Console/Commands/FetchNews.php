<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Item;
use App\Services\HuggingFaceService;
use Illuminate\Support\Str;

class FetchNews extends Command
{
    protected $signature = 'aggregate:fetch';
    protected $description = 'Сбор ИИ-новостей: текст + оригинальные картинки';

    private HuggingFaceService $ai;

    public function __construct(HuggingFaceService $ai)
    {
        parent::__construct();
        $this->ai = $ai;
    }

    public function handle()
    {
        $this->info('🚀 Сбор ИИ-новостей (текст + картинки)...');
        
        $stats = ['total' => 0, 'added' => 0, 'skipped' => 0, 'not_ai' => 0, 'errors' => 0];

        $this->info('📰 Habr...');
        $this->fetchHabr($stats);

        $this->info('📦 GitHub AI...');
        $this->fetchGitHub($stats);

        $this->newLine();
        $this->info('📊 Статистика:');
        $this->table(
            ['Метрика', 'Значение'],
            [
                ['Всего обработано', $stats['total']],
                ['Добавлено', $stats['added']],
                ['Пропущено (дубликаты)', $stats['skipped']],
                ['Отфильтровано (не ИИ)', $stats['not_ai']],
                ['Ошибки', $stats['errors']],
            ]
        );
        $this->info('✅ Готово.');
    }

    private function fetchHabr(array &$stats)
    {
        $r = Http::timeout(10)->get('https://habr.com/ru/rss/hub/artificial_intelligence/?fl=ru');
        if (!$r->successful()) {
            $this->error("  ❌ Ошибка: {$r->status()}");
            $stats['errors']++;
            return;
        }

        $xml = @simplexml_load_string($r->body());
        if (!$xml) {
            $this->error('  ❌ Ошибка парсинга XML');
            $stats['errors']++;
            return;
        }

        $count = 0;
        foreach ($xml->channel->item as $it) {
            if ($count >= 5) break;

            $link = (string) $it->link;
            if (Item::where('original_link', $link)->exists()) {
                $stats['skipped']++;
                continue;
            }

            $title = (string) $it->title;
            $desc = strip_tags((string) ($it->description ?? ''));

            $this->info("  → " . Str::limit($title, 60));

            // 1. AI-анализ текста
            $result = $this->ai->processNews($title, $desc, 'Habr');
            $stats['total']++;

            if (!$result['is_ai']) {
                $this->warn("  ✗ Не ИИ");
                $stats['not_ai']++;
                $count++;
                continue;
            }

            // 2. Ищем картинку: сначала в RSS, потом на странице
            $imageUrl = $this->ai->extractImageFromRss($it);
            if (!$imageUrl) {
                $this->info("    🔍 Ищем og:image на странице...");
                $imageUrl = $this->ai->extractOgImage($link);
            }

            Item::create([
                'source' => 'Habr',
                'title' => $title,
                'original_link' => $link,
                'ai_summary' => $result['summary'],
                'image_url' => $imageUrl,
                'is_trending' => rand(0, 10) > 7,
            ]);

            $this->info("  ✓ " . Str::limit($result['summary'], 80));
            $this->info("    🖼 " . ($imageUrl ?? 'нет картинки'));
            $stats['added']++;
            $count++;
            sleep(2);
        }
    }

    private function fetchGitHub(array &$stats)
    {
        $repos = ['ollama/ollama', 'langchain-ai/langchain', 'huggingface/transformers'];

        foreach ($repos as $repo) {
            $r = Http::timeout(10)->get("https://api.github.com/repos/{$repo}/releases?per_page=2");
            if (!$r->successful()) continue;

            foreach ($r->json() as $rel) {
                $link = $rel['html_url'] ?? '';
                if (!$link || Item::where('original_link', $link)->exists()) {
                    $stats['skipped']++;
                    continue;
                }

                $name = $rel['name'] ?? $rel['tag_name'] ?? 'релиз';
                $body = strip_tags($rel['body'] ?? '');

                $this->info("  → {$repo}: {$name}");

                $result = $this->ai->processNews("{$repo}: {$name}", $body, 'GitHub');
                $stats['total']++;

                if (!$result['is_ai']) {
                    $stats['not_ai']++;
                    continue;
                }

                // GitHub: берём картинку из тела релиза или og:image
                $imageUrl = null;
                if (preg_match('/!\[.*?\]\((https?:\/\/[^)]+\.(jpg|jpeg|png|webp))\)/i', $rel['body'] ?? '', $m)) {
                    $imageUrl = $m[1];
                }
                if (!$imageUrl) {
                    $imageUrl = $this->ai->extractOgImage($link);
                }

                Item::create([
                    'source' => 'GitHub',
                    'title' => "{$repo}: {$name}",
                    'original_link' => $link,
                    'ai_summary' => $result['summary'],
                    'image_url' => $imageUrl,
                    'is_trending' => rand(0, 10) > 7,
                ]);

                $this->info("  ✓ " . Str::limit($result['summary'], 80));
                $this->info("    🖼 " . ($imageUrl ?? 'нет картинки'));
                $stats['added']++;
                sleep(2);
            }
        }
    }
}
