@php
    $from = ['#ff6b9d', '#f7b267', '#ff9a9e', '#a18cd1', '#667eea'];
    $to   = ['#355c7d', '#f27059', '#fecfef', '#fad0c4', '#f093fb'];
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Умный агрегатор ИИ-новостей: Habr, DTF, VC.ru, GitHub, Arxiv. Лента в стиле GTA 6 с ИИ-анализом.">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%23ff6b9d'/%3E%3Ctext x='50' y='70' font-size='58' text-anchor='middle'%3E%F0%9F%A7%A0%3C/text%3E%3C/svg%3E">
    <title>AI News Feed — GTA 6 Style</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;600;700&family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{font-family:'Inter',sans-serif;background:#000;overflow:hidden;color:#fff}
        .gta{font-family:'Bebas Neue','Oswald',sans-serif;letter-spacing:2px}

        /* ПЛАВНАЯ ПРОКРУТКА КАК НА IPHONE */
        .feed-container{
            height:100vh;height:100svh;
            overflow-y:scroll;
            scroll-snap-type:y mandatory;
            scroll-behavior:smooth;
            -webkit-overflow-scrolling:touch; /* инерция на iOS */
            overscroll-behavior-y:contain; /* предотвращает pull-to-refresh */
        }
        .feed-container::-webkit-scrollbar{display:none}

        .card{
            height:100vh;height:100svh;
            scroll-snap-align:start;
            position:relative;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:3rem;
            overflow:hidden;
            content-visibility:auto;
            contain-intrinsic-size:auto 100vh;
            /* Плавный переход при скролле */
            transition:transform .4s cubic-bezier(.25,.46,.45,.94);
        }

        .gta-gradient-1{background:linear-gradient(160deg,#ff6b9d 0%,#c06c84 45%,#355c7d 100%)}
        .gta-gradient-2{background:linear-gradient(160deg,#f7b267 0%,#f79d65 45%,#f27059 100%)}
        .gta-gradient-3{background:linear-gradient(160deg,#ff9a9e 0%,#fecfef 50%,#f6d5f7 100%)}
        .gta-gradient-4{background:linear-gradient(160deg,#a18cd1 0%,#fbc2eb 50%,#fad0c4 100%)}
        .gta-gradient-5{background:linear-gradient(160deg,#667eea 0%,#764ba2 50%,#f093fb 100%)}

        .top-waves{position:absolute;left:0;right:0;top:-1px;height:200px;z-index:6;pointer-events:none}
        .top-waves svg{position:absolute;top:0;left:0;width:200%;height:100%;display:block}
        .waves{position:absolute;left:0;right:0;bottom:-1px;height:450px;z-index:6;pointer-events:none}
        .waves svg{position:absolute;bottom:0;left:0;width:200%;height:100%;display:block}
        .wave-layer{animation:waveFlow linear infinite}
        .wave-1{animation-duration:18s;opacity:.9}
        .wave-2{animation-duration:12s;opacity:.7;filter:blur(3px)}
        .wave-3{animation-duration:25s;opacity:.5;filter:blur(8px)}
        .wave-4{animation-duration:15s;opacity:.4;filter:blur(12px)}
        .wave-5{animation-duration:20s;opacity:.3;filter:blur(16px)}
        .wave-6{animation-duration:28s;opacity:.2;filter:blur(20px)}
        @keyframes waveFlow{0%{transform:translateX(0)}100%{transform:translateX(-50%)}}
        .foam{animation:waveFlow linear infinite;opacity:.6}
        .card:not(.in-view) .wave-layer,.card:not(.in-view) .foam{animation-play-state:paused}

        /* АНИМАЦИЯ ПОЯВЛЕНИЯ КОНТЕНТА */
        .card-content{
            max-width:900px;width:100%;z-index:10;
            opacity:0;
            transform:translateY(80px) scale(.92);
            transition:opacity .8s cubic-bezier(.25,.46,.45,.94),transform .8s cubic-bezier(.25,.46,.45,.94);
        }
        .card.in-view .card-content{
            opacity:1;
            transform:translateY(0) scale(1);
        }

        .source-badge{background:rgba(15,10,30,.55);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);
            border:2px solid rgba(255,255,255,.6);font-family:'Bebas Neue','Oswald',sans-serif;letter-spacing:2px;
            text-transform:uppercase;color:#fff;text-shadow:0 2px 6px rgba(0,0,0,.5);box-shadow:0 4px 12px rgba(0,0,0,.2)}
        .trending-badge{background:rgba(255,0,110,.5);backdrop-filter:blur(12px);border:2px solid rgba(255,255,255,.7);
            font-family:'Bebas Neue','Oswald',sans-serif;letter-spacing:2px;color:#fff;text-shadow:0 2px 6px rgba(0,0,0,.5);
            box-shadow:0 0 20px rgba(255,0,110,.5);animation:pulse 2.2s infinite}
        @keyframes pulse{0%,100%{box-shadow:0 0 20px rgba(255,0,110,.5)}50%{box-shadow:0 0 40px rgba(255,0,110,.9)}}

        .title-text{font-family:'Bebas Neue','Oswald',sans-serif;font-size:clamp(1.8rem,4.5vw,3.2rem);line-height:1.1;
            color:#fff;text-shadow:0 2px 10px rgba(0,0,0,.55);letter-spacing:2px;display:-webkit-box;-webkit-line-clamp:7;
            -webkit-box-orient:vertical;overflow:hidden;text-overflow:ellipsis;max-height:9em;margin-bottom:2rem;
            word-break:break-word;overflow-wrap:break-word}

        .ai-summary-box{background:rgba(15,10,30,.65);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
            border:2px solid rgba(255,255,255,.45);box-shadow:0 8px 32px rgba(0,0,0,.25)}
        .ai-summary-label{font-family:'Bebas Neue','Oswald',sans-serif;color:rgba(255,255,255,.95);
            text-shadow:0 1px 4px rgba(0,0,0,.5);letter-spacing:2px}
        .ai-summary-text{font-family:'Inter',sans-serif;color:#fff;text-shadow:0 1px 5px rgba(0,0,0,.55);
            font-size:1.125rem;line-height:1.7}

        .action-button{background:rgba(15,10,30,.6);backdrop-filter:blur(14px);border:2px solid rgba(255,255,255,.7);
            font-family:'Bebas Neue','Oswald',sans-serif;letter-spacing:4px;transition:all .3s ease;
            box-shadow:0 4px 20px rgba(0,0,0,.25);color:#fff;text-shadow:0 2px 6px rgba(0,0,0,.5)}
        .action-button:hover{background:rgba(255,255,255,.5);border-color:#fff;transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.35)}

        .act{font-size:.72rem;padding:.4rem .8rem;border-radius:999px;cursor:pointer;color:#fff;
            background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.4);backdrop-filter:blur(8px);
            text-shadow:0 1px 3px rgba(0,0,0,.5);transition:.2s}
        .act:hover{background:rgba(255,255,255,.32)}
        .act.done{background:#06ffa5;color:#06281c;border-color:#06ffa5;font-weight:700;text-shadow:none}
/* Закладка — розовая */
.act[data-act="bm"]{color:#fff;border-color:rgba(255,107,157,.6);background:rgba(255,107,157,.35);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
.act[data-act="bm"]:hover{background:rgba(255,107,157,.55);border-color:#fff;transform:translateY(-1px)}
.act[data-act="bm"].done{background:rgba(255,107,157,.75);color:#fff;border-color:#fff;box-shadow:0 0 15px rgba(255,107,157,.5)}

/* Ссылка — голубая */
.act[data-act="copy"]{color:#fff;border-color:rgba(0,212,255,.6);background:rgba(0,212,255,.35);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
.act[data-act="copy"]:hover{background:rgba(0,212,255,.55);border-color:#fff;transform:translateY(-1px)}


        .timestamp-text{font-family:'Inter',sans-serif;color:rgba(255,255,255,.9);text-shadow:0 1px 4px rgba(0,0,0,.55)}

        .scroll-indicator{position:fixed;bottom:2rem;left:50%;transform:translateX(-50%);animation:bounce 2.2s infinite;
            pointer-events:none;opacity:.6;z-index:50;color:#fff;text-shadow:0 2px 8px rgba(0,0,0,.5)}
        @keyframes bounce{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(-10px)}}

        header.top{position:fixed;top:0;left:0;right:0;z-index:200;padding:.7rem 1rem;display:flex;align-items:center;gap:.6rem}
        .brand{font-size:1.1rem;background:rgba(15,10,30,.65);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.35);
            padding:.5rem 1rem;border-radius:999px;text-shadow:0 1px 4px rgba(0,0,0,.5)}
        .brand b{color:#ff6b9d}
        .counter{font-size:.72rem;background:rgba(15,10,30,.65);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.35);
            padding:.5rem .9rem;border-radius:999px;text-shadow:0 1px 4px rgba(0,0,0,.5)}
        .spacer{flex:1}
        .iconbtn{width:38px;height:38px;border-radius:999px;display:grid;place-items:center;font-size:1rem;cursor:pointer;
            background:rgba(10,8,20,.5);border:1px solid rgba(255,255,255,.35);color:#fff;backdrop-filter:blur(10px);text-shadow:0 1px 4px rgba(0,0,0,.5);
            transition:all .3s ease}
        .iconbtn:hover{background:rgba(255,255,255,.2);transform:scale(1.1)}
        .spin{width:14px;height:14px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:sp .7s linear infinite;display:inline-block}
        @keyframes sp{to{transform:rotate(360deg)}}

        /* ВИРТУАЛЬНЫЕ ТОЧКИ С ПЛАВНОЙ АНИМАЦИЕЙ */
        .mini-map{position:fixed;right:20px;top:50%;transform:translateY(-50%);z-index:200;display:flex;flex-direction:column;gap:10px;align-items:center}

.mini-dot{
    width:10px;height:10px;border-radius:50%;
    background:rgba(255,255,255,.3);
    border:1px solid rgba(255,255,255,.4);
    transition:all .8s cubic-bezier(.34,1.56,.64,1);
    cursor:pointer;
    position:relative;
}

.mini-dot::before{
    content:'';
    position:absolute;
    top:50%;left:50%;
    transform:translate(-50%,-50%);
    width:100%;height:100%;
    border-radius:50%;
    background:inherit;
    opacity:0;
    animation:dotRipple 2s ease-out infinite;
}

@keyframes dotRipple{
    0%{transform:translate(-50%,-50%) scale(1);opacity:.6}
    100%{transform:translate(-50%,-50%) scale(2.5);opacity:0}
}

.mini-dot.active{
    background:#fff;
    transform:scale(1.8);
    box-shadow:0 0 20px rgba(255,255,255,1),0 0 40px rgba(255,255,255,.6);
    border-color:#fff;
    animation:activeGlow 2s ease-in-out infinite;
}

.mini-dot.active::before{
    animation:activeRipple 1.5s ease-out infinite;
}

@keyframes activeGlow{
    0%,100%{box-shadow:0 0 20px rgba(255,255,255,1),0 0 40px rgba(255,255,255,.6)}
    50%{box-shadow:0 0 30px rgba(255,255,255,1),0 0 60px rgba(255,255,255,.8)}
}

@keyframes activeRipple{
    0%{transform:translate(-50%,-50%) scale(1);opacity:.8}
    100%{transform:translate(-50%,-50%) scale(3);opacity:0}
}

.mini-dot.near{
    background:rgba(255,255,255,.7);
    transform:scale(1.3);
    animation:nearPulse 2s ease-in-out infinite;
}

.mini-dot.near::before{
    animation:nearRipple 2.5s ease-out infinite;
}

@keyframes nearPulse{
    0%,100%{transform:scale(1.3);opacity:.8}
    50%{transform:scale(1.4);opacity:1}
}

@keyframes nearRipple{
    0%{transform:translate(-50%,-50%) scale(1);opacity:.5}
    100%{transform:translate(-50%,-50%) scale(2);opacity:0}
}

.mini-dot.far{
    background:rgba(255,255,255,.25);
    width:7px;height:7px;
    animation:farPulse 3s ease-in-out infinite;
}

.mini-dot.far::before{
    animation:farRipple 3.5s ease-out infinite;
}

@keyframes farPulse{
    0%,100%{transform:scale(1);opacity:.5}
    50%{transform:scale(1.1);opacity:.7}
}

@keyframes farRipple{
    0%{transform:translate(-50%,-50%) scale(1);opacity:.3}
    100%{transform:translate(-50%,-50%) scale(1.8);opacity:0}
}

.mini-dot:hover{
    transform:scale(2);
    background:rgba(255,255,255,.9);
    box-shadow:0 0 15px rgba(255,255,255,.8);
}

        .hint{position:fixed;bottom:18px;right:18px;z-index:150;font-size:.7rem;opacity:.7;text-shadow:0 1px 3px rgba(0,0,0,.6)}
        .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);z-index:400;
            background:rgba(10,8,20,.85);border:1px solid rgba(255,255,255,.35);padding:.6rem 1rem;border-radius:999px;
            font-size:.8rem;opacity:0;transition:.3s;backdrop-filter:blur(10px)}
        .toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
        .endmsg{position:fixed;bottom:90px;left:50%;transform:translateX(-50%);z-index:150;font-size:1rem;opacity:.85;
            background:rgba(10,8,20,.5);padding:.5rem 1rem;border-radius:999px;display:none}

        @media (max-width:640px){
            .card{padding:1rem}
            .card-content{max-height:calc(100svh - 2rem);overflow-y:auto;scrollbar-width:none;padding-top:5rem}
            .card-content::-webkit-scrollbar{display:none}
            .hint{display:none}
            .mini-map{right:10px}
        }
        @media (prefers-reduced-motion:reduce){
            .wave-layer,.foam{animation:none}
            .card-content{transition:none;opacity:1;transform:none}
            .mini-dot{transition:none}
        }
    </style>
</head>
<body>
    <header class="top">
        <div class="brand gta">🧠 AI <b>News</b> Feed</div>
        <div class="counter gta" id="counter">…</div>
        <div class="spacer"></div>
        <button class="iconbtn" id="upBtn" title="Наверх">↑</button>
        <button class="iconbtn" id="refreshBtn" title="Обновить">⟳</button>
    </header>

    <div class="mini-map" id="miniMap">
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot active"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
        <div class="mini-dot far"></div>
    </div>

    <main>
        <div class="feed-container" id="feedContainer">
            @foreach($items as $index => $item)
                @php
                    $i = $index % 5; $next = ($index + 1) % 5;
                @endphp
                <article class="card gta-gradient-{{ $i + 1 }}" data-index="{{ $index }}"
                         data-source="{{ $item->source }}" data-hot="{{ $item->is_trending ? '1':'0' }}"
                         data-title="{{ $item->title }}" data-summary="{{ $item->ai_summary }}"
                         data-link="{{ $item->original_link }}" data-created="{{ $item->created_at->toIso8601String() }}"
                         style="--wave-a: {{ $to[$i] }}; --wave-b: {{ $from[$next] }};">
                    <div class="card-content">
                        <div class="flex items-center gap-4 mb-8 flex-wrap">
                            <span class="source-badge px-6 py-3 rounded-full text-sm">{{ $item->source }}</span>
                            @if($item->is_trending)<span class="trending-badge px-6 py-3 rounded-full text-sm">🔥 HOT</span>@endif
                        </div>
                        <h2 class="title-text font-black">{{ $item->title }}</h2>
                        @if($item->image_url)<div class="mb-6 rounded-2xl overflow-hidden shadow-2xl border-2 border-white/30"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-64 object-cover" loading="lazy"></div>@endif@if($item->image_url)<div class="mb-8 rounded-2xl overflow-hidden shadow-2xl border-2 border-white/20 bg-black/30"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-72 object-cover" loading="lazy" onerror="this.parentElement.style.display='none'"></div>@endif<div class="ai-summary-box rounded-2xl p-8 mb-10">
                            <p class="text-xs font-bold mb-3 uppercase tracking-wider ai-summary-label">ИИ-Анализ</p>
                            <p class="leading-relaxed font-semibold ai-summary-text">{{ $item->ai_summary }}</p>
                        </div>
                        <a href="{{ $item->original_link }}" target="_blank" rel="noopener noreferrer"
                           class="action-button inline-block px-12 py-5 rounded-full font-bold text-xl uppercase">Читать →</a>
                        <div class="flex gap-2 mt-4 flex-wrap">
                            <button class="act" data-act="copy" data-url="{{ $item->original_link }}">🔗 Ссылка</button>
                            <button class="act" data-act="bm" data-id="{{ $item->id }}">☆ Закладка</button>
                        </div>
                        <div class="mt-6 text-sm uppercase tracking-wider timestamp-text">{{ $item->created_at->diffForHumans() }}</div>
                    </div>
                    @if($index > 0)
                    <div class="top-waves"><svg viewBox="0 0 2880 200" preserveAspectRatio="none"><defs>
                        <linearGradient id="twg{{ $index }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $from[$i] }}" stop-opacity="1"/>
                            <stop offset="100%" stop-color="{{ $from[$i] }}" stop-opacity="0"/></linearGradient></defs>
                        <path class="wave-layer wave-6" fill="url(#twg{{ $index }})" d="M0,100 C480,160 960,40 1440,100 C1920,160 2400,40 2880,100 C3360,160 3840,40 4320,100 L4320,200 L0,200 Z"/>
                        <path class="wave-layer wave-4" fill="url(#twg{{ $index }})" d="M0,130 C480,70 960,190 1440,130 C1920,70 2400,190 2880,130 C3360,70 3840,190 4320,130 L4320,200 L0,200 Z"/>
                        <path class="wave-layer wave-2" fill="url(#twg{{ $index }})" d="M0,160 C480,200 960,120 1440,160 C1920,200 2400,120 2880,160 C3360,200 3840,120 4320,160 L4320,200 L0,200 Z"/>
                    </svg></div>
                    @endif
                    <div class="waves"><svg viewBox="0 0 2880 450" preserveAspectRatio="none"><defs>
                        <linearGradient id="wg{{ $index }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--wave-a)" stop-opacity="0"/>
                            <stop offset="40%" stop-color="var(--wave-a)" stop-opacity="0.85"/>
                            <stop offset="100%" stop-color="var(--wave-b)" stop-opacity="1"/></linearGradient>
                        <linearGradient id="foam{{ $index }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="white" stop-opacity="0"/>
                            <stop offset="70%" stop-color="white" stop-opacity="0.4"/>
                            <stop offset="100%" stop-color="white" stop-opacity="0.7"/></linearGradient></defs>
                        <path class="wave-layer wave-6" fill="url(#wg{{ $index }})" d="M0,280 C500,400 1000,160 1500,280 C2000,400 2500,160 3000,280 C3500,400 4000,160 4500,280 L4500,450 L0,450 Z"/>
                        <path class="wave-layer wave-5" fill="url(#wg{{ $index }})" d="M0,330 C500,220 1000,440 1500,330 C2000,220 2500,440 3000,330 C3500,220 4000,440 4500,330 L4500,450 L0,450 Z"/>
                        <path class="wave-layer wave-4" fill="url(#wg{{ $index }})" d="M0,370 C500,460 1000,290 1500,370 C2000,460 2500,290 3000,370 C3500,460 4000,290 4500,370 L4500,450 L0,450 Z"/>
                        <path class="wave-layer wave-3" fill="url(#wg{{ $index }})" d="M0,400 C500,340 1000,460 1500,400 C2000,340 2500,460 3000,400 C3500,340 4000,460 4500,400 L4500,450 L0,450 Z"/>
                        <path class="wave-layer wave-2" fill="url(#wg{{ $index }})" d="M0,420 C500,480 1000,360 1500,420 C2000,480 2500,360 3000,420 C3500,480 4000,360 4500,420 L4500,450 L0,450 Z"/>
                        <path class="wave-layer wave-1" fill="url(#wg{{ $index }})" d="M0,430 C500,500 1000,380 1500,430 C2000,500 2500,380 3000,430 C3500,500 4000,380 4500,430 L4500,450 L0,450 Z"/>
                        <path class="foam" fill="url(#foam{{ $index }})" d="M0,400 C500,340 1000,460 1500,400 C2000,340 2500,460 3000,400 C3500,340 4000,460 4500,400 L4500,450 L0,450 Z"/>
                    </svg></div>
                </article>
            @endforeach
            <div id="loadingIndicator" class="card gta-gradient-1" style="display:none">
                <div class="text-white text-3xl font-bold uppercase tracking-wider">Загрузка…</div>
            </div>
        </div>
    </main>

    <div class="scroll-indicator text-3xl">↓</div>
    <div class="endmsg gta" id="endMsg">Вы дошли до конца ленты 🌊</div>
    <div class="hint gta">↑ / ↓ — листать</div>
    <div class="toast" id="toast"></div>

    <script>
    const $=s=>document.querySelector(s), $$=s=>[...document.querySelectorAll(s)];
    const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const rtf=new Intl.RelativeTimeFormat('ru',{numeric:'auto'});
    const ago=iso=>{const s=(Date.now()-new Date(iso))/1000;
        if(s<60)return rtf.format(-Math.round(s),'second');
        if(s<3600)return rtf.format(-Math.round(s/60),'minute');
        if(s<86400)return rtf.format(-Math.round(s/3600),'hour');
        return rtf.format(-Math.round(s/86400),'day');};

    const feed=$('#feedContainer'),load=$('#loadingIndicator'),toast=$('#toast'),counter=$('#counter'),endMsg=$('#endMsg');
    const FROM=['#ff6b9d','#f7b267','#ff9a9e','#a18cd1','#667eea'];
    const TO=['#355c7d','#f27059','#fecfef','#fad0c4','#f093fb'];
    let currentPage=2,isLoading=false,currentIndex=0,uid=1000,totalCount=0;
    let bookmarks=new Set(JSON.parse(localStorage.getItem('bm')||'[]'));

    function waveSVG(id,a,b){return `<svg viewBox="0 0 2880 450" preserveAspectRatio="none"><defs>
        <linearGradient id="wg${id}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="${a}" stop-opacity="0"/><stop offset="40%" stop-color="${a}" stop-opacity="0.85"/>
            <stop offset="100%" stop-color="${b}" stop-opacity="1"/></linearGradient>
        <linearGradient id="foam${id}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="white" stop-opacity="0"/><stop offset="70%" stop-color="white" stop-opacity="0.4"/>
            <stop offset="100%" stop-color="white" stop-opacity="0.7"/></linearGradient></defs>
        <path class="wave-layer wave-6" fill="url(#wg${id})" d="M0,280 C500,400 1000,160 1500,280 C2000,400 2500,160 3000,280 C3500,400 4000,160 4500,280 L4500,450 L0,450 Z"/>
        <path class="wave-layer wave-5" fill="url(#wg${id})" d="M0,330 C500,220 1000,440 1500,330 C2000,220 2500,440 3000,330 C3500,220 4000,440 4500,330 L4500,450 L0,450 Z"/>
        <path class="wave-layer wave-4" fill="url(#wg${id})" d="M0,370 C500,460 1000,290 1500,370 C2000,460 2500,290 3000,370 C3500,460 4000,290 4500,370 L4500,450 L0,450 Z"/>
        <path class="wave-layer wave-3" fill="url(#wg${id})" d="M0,400 C500,340 1000,460 1500,400 C2000,340 2500,460 3000,400 C3500,340 4000,460 4500,400 L4500,450 L0,450 Z"/>
        <path class="wave-layer wave-2" fill="url(#wg${id})" d="M0,420 C500,480 1000,360 1500,420 C2000,480 2500,360 3000,420 C3500,480 4000,360 4500,420 L4500,450 L0,450 Z"/>
        <path class="wave-layer wave-1" fill="url(#wg${id})" d="M0,430 C500,500 1000,380 1500,430 C2000,500 2500,380 3000,430 C3500,500 4000,380 4500,430 L4500,450 L0,450 Z"/>
        <path class="foam" fill="url(#foam${id})" d="M0,400 C500,340 1000,460 1500,400 C2000,340 2500,460 3000,400 C3500,340 4000,460 4500,400 L4500,450 L0,450 Z"/></svg>`;}
    function topWaveSVG(id,c){return `<svg viewBox="0 0 2880 200" preserveAspectRatio="none"><defs>
        <linearGradient id="twg${id}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="${c}" stop-opacity="1"/><stop offset="100%" stop-color="${c}" stop-opacity="0"/></linearGradient></defs>
        <path class="wave-layer wave-6" fill="url(#twg${id})" d="M0,100 C480,160 960,40 1440,100 C1920,160 2400,40 2880,100 C3360,160 3840,40 4320,100 L4320,200 L0,200 Z"/>
        <path class="wave-layer wave-4" fill="url(#twg${id})" d="M0,130 C480,70 960,190 1440,130 C1920,70 2400,190 2880,130 C3360,70 3840,190 4320,130 L4320,200 L0,200 Z"/>
        <path class="wave-layer wave-2" fill="url(#twg${id})" d="M0,160 C480,200 960,120 1440,160 C1920,200 2400,120 2880,160 C3360,200 3840,120 4320,160 L4320,200 L0,200 Z"/></svg>`;}

    function cardHTML(it,i){
        const g=i%5,n=(i+1)%5,id=uid++;
        const bm=bookmarks.has(it.id);
        return `<article class="card gta-gradient-${g+1}" data-index="${i}" data-source="${esc(it.source)}"
            data-hot="${it.is_trending?'1':'0'}" data-title="${esc(it.title)}" data-summary="${esc(it.ai_summary)}"
            data-link="${esc(it.original_link)}" data-created="${esc(it.created_at)}"
            style="--wave-a:${TO[g]};--wave-b:${FROM[n]}">
            <div class="card-content">
                <div class="flex items-center gap-4 mb-8 flex-wrap">
                    <span class="source-badge px-6 py-3 rounded-full text-sm">${esc(it.source)}</span>
                    ${it.is_trending?'<span class="trending-badge px-6 py-3 rounded-full text-sm">🔥 HOT</span>':''}
                </div>
                <h2 class="title-text font-black">${esc(it.title)}</h2>
                @if($item->image_url)<div class="mb-6 rounded-2xl overflow-hidden shadow-2xl border-2 border-white/30"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-64 object-cover" loading="lazy"></div>@endif@if($item->image_url)<div class="mb-8 rounded-2xl overflow-hidden shadow-2xl border-2 border-white/20 bg-black/30"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-72 object-cover" loading="lazy" onerror="this.parentElement.style.display='none'"></div>@endif<div class="ai-summary-box rounded-2xl p-8 mb-10">
                    <p class="text-xs font-bold mb-3 uppercase tracking-wider ai-summary-label">ИИ-Анализ</p>
                    <p class="leading-relaxed font-semibold ai-summary-text">${esc(it.ai_summary)}</p>
                </div>
                <a href="${esc(it.original_link)}" target="_blank" rel="noopener noreferrer"
                   class="action-button inline-block px-12 py-5 rounded-full font-bold text-xl uppercase">Читать →</a>
                <div class="flex gap-2 mt-4 flex-wrap">
                    <button class="act" data-act="copy" data-url="${esc(it.original_link)}">🔗 Ссылка</button>
                    <button class="act ${bm?'done':''}" data-act="bm" data-id="${it.id}">${bm?'★ Закладка':'☆ Закладка'}</button>
                </div>
                <div class="mt-6 text-sm uppercase tracking-wider timestamp-text">${ago(it.created_at)}</div>
            </div>
            ${i>0?`<div class="top-waves">${topWaveSVG(id+100000,FROM[g])}</div>`:''}
            <div class="waves">${waveSVG(id,TO[g],FROM[n])}</div>
        </article>`;
    }

    const io=new IntersectionObserver(es=>es.forEach(e=>{
        if(e.isIntersecting){
            e.target.classList.add('in-view');
            currentIndex=+e.target.dataset.index||0;
            updateCounter();
            updateDots();
        }
    }),{threshold:.3});

    function bind(){document.querySelectorAll('.card').forEach(c=>io.observe(c));}

    function updateCounter(){
        counter.textContent=`${currentIndex+1} / ${totalCount} · всего ${totalCount}`;
    }

    function updateDots(){
        const dots=$$('.mini-dot');
        const total=totalCount;
        const cur=currentIndex;
        const start=Math.max(0,cur-4);
        const end=Math.min(total-1,cur+4);
        
        dots.forEach((dot,i)=>{
            const pos=start+i;
            if(pos<0||pos>=total){
                dot.style.display='none';
            }else{
                dot.style.display='block';
                dot.className='mini-dot';
                if(pos===cur) dot.classList.add('active');
                else if(Math.abs(pos-cur)<=2) dot.classList.add('near');
                else dot.classList.add('far');
                dot.title=`Новость ${pos+1}`;
                dot.onclick=()=>{
                    const cards=$$('.card');
                    if(cards[pos]) cards[pos].scrollIntoView({behavior:'smooth',block:'start'});
                };
            }
        });
    }

    feed.addEventListener('scroll',()=>{
        const sh=feed.scrollHeight,st=feed.scrollTop,ch=feed.clientHeight;
        if(st+ch>=sh-ch*2)loadMore();
    },{passive:true});

    async function loadMore(){
        if(isLoading)return;
        isLoading=true;
        load.style.display='flex';
        try{
            const r=await fetch(`/api/items?page=${currentPage}`);
            const items=await r.json();
            if(!items.length){
                endMsg.style.display='block';
                load.style.display='none';
                isLoading=false;
                return;
            }
            const startIdx=totalCount;
            items.forEach((it,idx)=>{
                const html=cardHTML(it,startIdx+idx);
                load.insertAdjacentHTML('beforebegin',html);
                totalCount++;
            });
            currentPage++;
            bind();
            updateCounter();
            updateDots();
        }catch(e){console.error(e);}
        finally{isLoading=false;load.style.display='none';}
    }

    document.addEventListener('click',e=>{
        const act=e.target.closest('.act');
        if(act){
            const id=+act.dataset.id,a=act.dataset.act;
            if(a==='copy'){
                navigator.clipboard?.writeText(act.dataset.url)
                    .then(()=>setToast('Ссылка скопирована 🔗'))
                    .catch(()=>setToast('Не удалось скопировать'));
            }
            if(a==='bm'){
                bookmarks.has(id)?bookmarks.delete(id):bookmarks.add(id);
                localStorage.setItem('bm',JSON.stringify([...bookmarks]));
                act.classList.toggle('done',bookmarks.has(id));
                act.textContent=bookmarks.has(id)?'★ Закладка':'☆ Закладка';
                setToast(bookmarks.has(id)?'В закладках ★':'Убрано из закладок');
            }
        }
    });

    $('#upBtn').addEventListener('click',()=>feed.scrollTo({top:0,behavior:'smooth'}));
    $('#refreshBtn').addEventListener('click',async()=>{
        const b=$('#refreshBtn');
        b.innerHTML='<span class="spin"></span>';
        b.disabled=true;
        try{
            const r=await fetch('/refresh',{method:'POST',headers:{'X-CSRF-TOKEN':$('meta[name=csrf-token]').content}});
            const d=await r.json();
            setToast(d.added>0?`Добавлено ${d.added} новых 🆕`:'Новых новостей нет');
            setTimeout(()=>location.reload(),1500);
        }catch(e){setToast('Ошибка обновления');}
        finally{b.innerHTML='⟳';b.disabled=false;}
    });

    document.addEventListener('keydown',e=>{
        if(e.target.tagName==='INPUT')return;
        const h=feed.clientHeight;
        if(e.key==='ArrowDown'){e.preventDefault();feed.scrollBy({top:h,behavior:'smooth'});}
        if(e.key==='ArrowUp'){e.preventDefault();feed.scrollBy({top:-h,behavior:'smooth'});}
    });

    function setToast(t){
        toast.textContent=t;
        toast.classList.add('show');
        clearTimeout(toast._t);
        toast._t=setTimeout(()=>toast.classList.remove('show'),1800);
    }

    totalCount=$$('.card').length;
    bind();
    updateCounter();
    updateDots();
    </script>
</body>
</html>
