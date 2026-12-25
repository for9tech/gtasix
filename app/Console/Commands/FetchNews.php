<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Item;
use App\Services\HuggingFaceService;
use Illuminate\Support\Str;

class FetchNews extends Command
{
    protected $signature = 'aggregate:fetch {--limit=30}';
    protected $description = 'Сбор ИИ-новостей (картинки опциональны)';

    private HuggingFaceService $ai;
    private array $aiWords = ['ai','ии','нейросет','gpt','llm','machine learning','deep learning','chatgpt','openai','anthropic','gemini','claude','transformer','diffusion','agent','агент','обучени','робот','vision','зрение','nlp','язык'];

    public function __construct(HuggingFaceService $ai){parent::__construct();$this->ai=$ai;}

    public function handle()
    {
        $limit=(int)$this->option('limit');
        $this->info("🚀 Сбор (цель: {$limit} новых)...");
        $st=['total'=>0,'added'=>0,'skipped'=>0,'not_ai'=>0,'errors'=>0];

        foreach([
            'Habr AI'=>'https://habr.com/ru/rss/hub/artificial_intelligence/?fl=ru',
            'Habr ML'=>'https://habr.com/ru/rss/hub/machine_learning/?fl=ru',
            'Habr NLP'=>'https://habr.com/ru/rss/hub/natural_language_processing/?fl=ru',
            'Habr CV'=>'https://habr.com/ru/rss/hub/computer_vision/?fl=ru',
        ] as $name=>$url){
            $this->info("📰 {$name}...");
            $this->rss($name,$url,$st,$limit,true);
        }
        $this->info('🎮 DTF...'); $this->rss('DTF','https://dtf.ru/rss',$st,$limit,false);
        $this->info('💼 VC...'); $this->rss('VC.ru','https://vc.ru/rss',$st,$limit,false);
        $this->info('🔬 Arxiv...'); $this->arxiv($st,$limit);
        $this->info('📦 GitHub...'); $this->github($st,$limit);

        $this->table(['Метрика','Значение'],[
            ['Всего проверено',$st['total']],
            ['Добавлено',$st['added']],
            ['Дубликаты',$st['skipped']],
            ['Не ИИ',$st['not_ai']],
            ['Ошибки',$st['errors']],
        ]);
        $this->info('✅ Готово.');
    }

    private function rss(string $src,string $url,array &$st,int $limit,bool $alwaysAi)
    {
        if($st['added']>=$limit) return;
        $r=Http::timeout(10)->get($url);
        if(!$r->successful()){$st['errors']++;return;}
        $x=@simplexml_load_string($r->body());
        if(!$x){$st['errors']++;return;}
        foreach($x->channel->item as $it){
            if($st['added']>=$limit) break;
            $link=(string)$it->link;
            if(!$link||Item::where('original_link',$link)->exists()){$st['skipped']++;continue;}
            $title=(string)$it->title;
            $desc=strip_tags((string)($it->description??''));
            $txt=strtolower($title.' '.$desc);
            if(!$alwaysAi){$hit=false;foreach($this->aiWords as $w){if(str_contains($txt,$w)){$hit=true;break;}}if(!$hit){$st['skipped']++;continue;}}
            $img=$this->imgFromRss($it,$desc);
            $res=$this->ai->processNews($title,$desc,$src);
            $st['total']++;
            if(!$res['is_ai']){$st['not_ai']++;continue;}
            Item::create(['source'=>$src,'title'=>$title,'original_link'=>$link,'ai_summary'=>$res['summary'],'image_url'=>$img,'is_trending'=>rand(0,10)>7]);
            $this->line("  ✓ ".Str::limit($title,55).($img?' 🖼':''));
            $st['added']++; sleep(1);
        }
    }

    private function imgFromRss($it,string $desc):?string
    {
        if(isset($it->enclosure['url'])&&preg_match('/\.(jpe?g|png|webp|gif)/i',(string)$it->enclosure['url'])) return (string)$it->enclosure['url'];
        $m=$it->children('media',true);
        foreach(['content','thumbnail'] as $t){if(isset($m->$t['url'])) return (string)$m->$t['url'];}
        if(preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i',$desc,$g)) return $g[1];
        return null;
    }

    private function arxiv(array &$st,int $limit)
    {
        if($st['added']>=$limit) return;
        $r=Http::timeout(12)->get('http://export.arxiv.org/api/query?search_query=cat:cs.AI+OR+cat:cs.LG+OR+cat:cs.CL&sortBy=submittedDate&sortOrder=descending&max_results=25');
        if(!$r->successful()){$st['errors']++;return;}
        $x=@simplexml_load_string($r->body()); if(!$x){$st['errors']++;return;}
        foreach($x->entry as $e){
            if($st['added']>=$limit) break;
            $link='';foreach($e->link as $l){if((string)$l['type']==='text/html'){$link=(string)$l['href'];break;}}
            if(!$link||Item::where('original_link',$link)->exists()){$st['skipped']++;continue;}
            $title=trim((string)$e->title); $desc=trim((string)$e->summary);
            $res=$this->ai->processNews($title,$desc,'Arxiv'); $st['total']++;
            if(!$res['is_ai']){$st['not_ai']++;continue;}
            Item::create(['source'=>'Arxiv','title'=>$title,'original_link'=>$link,'ai_summary'=>$res['summary'],'image_url'=>null,'is_trending'=>rand(0,10)>7]);
            $this->line("  ✓ ".Str::limit($title,55)); $st['added']++; sleep(1);
        }
    }

    private function github(array &$st,int $limit)
    {
        if($st['added']>=$limit) return;
        foreach(['ollama/ollama','langchain-ai/langchain','huggingface/transformers','microsoft/autogen','openai/openai-python'] as $repo){
            $r=Http::timeout(10)->get("https://api.github.com/repos/{$repo}/releases?per_page=3");
            if(!$r->successful()) continue;
            foreach($r->json() as $rel){
                if($st['added']>=$limit) return;
                $link=$rel['html_url']??''; if(!$link||Item::where('original_link',$link)->exists()){$st['skipped']++;continue;}
                $name=$rel['name']??$rel['tag_name']??'релиз'; $body=strip_tags($rel['body']??'');
                $img=null; if(preg_match('/!\[.*?\]\((https?:\/\/[^)]+\.(?:jpg|jpeg|png|webp))\)/i',$rel['body']??'',$g)) $img=$g[1];
                $res=$this->ai->processNews("{$repo}: {$name}",$body,'GitHub'); $st['total']++;
                if(!$res['is_ai']){$st['not_ai']++;continue;}
                Item::create(['source'=>'GitHub','title'=>"{$repo}: {$name}",'original_link'=>$link,'ai_summary'=>$res['summary'],'image_url'=>$img,'is_trending'=>rand(0,10)>7]);
                $this->line("  ✓ ".Str::limit("{$repo}: {$name}",55)); $st['added']++; sleep(1);
            }
        }
    }
}
