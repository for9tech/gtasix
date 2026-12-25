<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Item;
use Illuminate\Support\Str;

class FetchNews extends Command {
    protected $signature = 'aggregate:fetch';
    protected $description = 'Сбор ИИ-новостей (Habr, DTF, VC, GitHub, Arxiv)';

    // Чистим HTML и режем по границе предложения, а не на полуслове
    private function clean(string $html, int $max = 280): string {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)));
        if ($text === '') return '';
        if (mb_strlen($text) <= $max) return $text;
        $cut = mb_substr($text, 0, $max);
        $pos = max(strrpos($cut, '.'), strrpos($cut, '!'), strrpos($cut, '?'));
        return $pos !== false ? mb_substr($cut, 0, $pos + 1) : rtrim($cut) . '…';
    }

    public function handle() {
        $this->info('🚀 Сбор ИИ-инфоповодов...');
        $this->fetchHabr();
        $this->fetchDtf();
        $this->fetchVc();
        $this->fetchGitHubAI();
        $this->fetchArxiv();
        $this->info('✅ Готово.');
    }

    private function fetchHabr() {
        $this->info('📰 Habr...');
        $r = Http::get('https://habr.com/ru/rss/hub/artificial_intelligence/?fl=ru');
        if (!$r->successful()) return;
        $xml = simplexml_load_string($r->body());
        foreach ($xml->channel->item as $it) {
            $link = (string)$it->link;
            if (Item::where('original_link',$link)->exists()) continue;
            $title = (string)$it->title;
            $desc = $this->clean((string)$it->description);
            Item::create([
                'source'=>'Habr','title'=>$title,'original_link'=>$link,
                'ai_summary'=> $desc ?: 'Практическая статья об ИИ с примерами и кодом.',
                'is_trending'=>rand(0,10)>7,
            ]);
        }
    }

    private function fetchDtf() {
        $this->info('🎮 DTF...');
        $r = Http::get('https://dtf.ru/rss');
        if (!$r->successful()) return;
        $xml = simplexml_load_string($r->body());
        $kw = ['нейросет','ии ','gpt','ai ','искусственн','machine learning','deep learning','llm','диффуз'];
        foreach ($xml->channel->item as $it) {
            $link=(string)$it->link; $title=(string)$it->title; $desc=$this->clean((string)$it->description);
            $hay = mb_strtolower($title.' '.$desc);
            $hit=false; foreach($kw as $k){ if(str_contains($hay,$k)){$hit=true;break;} }
            if(!$hit) continue; // жёсткий фильтр: только про ИИ
            if(Item::where('original_link',$link)->exists()) continue;
            Item::create([
                'source'=>'DTF','title'=>$title,'original_link'=>$link,
                'ai_summary'=> $desc ?: 'Обсуждение ИИ на DTF.', 'is_trending'=>rand(0,10)>6,
            ]);
        }
    }

    private function fetchVc() {
        $this->info('💼 VC.ru...');
        $r = Http::get('https://vc.ru/rss');
        if (!$r->successful()) return;
        $xml = simplexml_load_string($r->body());
        $kw = ['нейросет','ии ','gpt','ai ','искусственн','machine learning','llm','ии-'];
        foreach ($xml->channel->item as $it) {
            $link=(string)$it->link; $title=(string)$it->title; $desc=$this->clean((string)$it->description);
            $hay=mb_strtolower($title.' '.$desc); $hit=false;
            foreach($kw as $k){ if(str_contains($hay,$k)){$hit=true;break;} }
            if(!$hit) continue;
            if(Item::where('original_link',$link)->exists()) continue;
            Item::create([
                'source'=>'VC.ru','title'=>$title,'original_link'=>$link,
                'ai_summary'=> $desc ?: 'Бизнес-новость про ИИ.', 'is_trending'=>rand(0,10)>7,
            ]);
        }
    }

    private function fetchGitHubAI() {
        $this->info('📦 GitHub AI...');
        $repos = ['ollama/ollama','langchain-ai/langchain','huggingface/transformers','openai/whisper','Stability-AI/stablediffusion','microsoft/DeepSpeed','pytorch/pytorch','tensorflow/tensorflow'];
        foreach ($repos as $repo) {
            $r = Http::get("https://api.github.com/repos/{$repo}/releases?per_page=3");
            if (!$r->successful()) continue;
            foreach ($r->json() as $rel) {
                $link=$rel['html_url'] ?? ''; if(!$link) continue;
                if(Item::where('original_link',$link)->exists()) continue;
                // РЕАЛЬНЫЙ changelog из тела релиза, а не шаблон
                $body = $this->clean($rel['body'] ?? '');
                $name = $rel['name'] ?? $rel['tag_name'] ?? 'релиз';
                $summary = $body
                    ? "🔧 {$repo} → {$name}. Из changelog: " . $body
                    : "🔧 {$repo} выпустил {$name}.";
                Item::create([
                    'source'=>'GitHub','title'=>"{$repo}: {$name}",'original_link'=>$link,
                    'ai_summary'=>$summary,'is_trending'=>rand(0,10)>7,
                ]);
            }
        }
    }

    private function fetchArxiv() {
        $this->info('🔬 Arxiv...');
        $r = Http::get('http://export.arxiv.org/api/query?search_query=cat:cs.AI&sortBy=submittedDate&sortOrder=descending&max_results=12');
        if (!$r->successful()) return;
        $xml = simplexml_load_string($r->body());
        foreach ($xml->entry as $e) {
            $link=(string)$e->id; if(Item::where('original_link',$link)->exists()) continue;
            $title=trim(preg_replace('/\s+/u',' ',(string)$e->title));
            $abs=$this->clean((string)$e->summary, 260);
            Item::create([
                'source'=>'Arxiv','title'=>$title,'original_link'=>$link,
                'ai_summary'=> $abs ?: 'Свежая научная работа по ИИ.', 'is_trending'=>rand(0,10)>8,
            ]);
        }
    }
}
