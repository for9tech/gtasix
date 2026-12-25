<?php
use App\Models\Item;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    if (Item::count() === 0) Artisan::call('aggregate:fetch');
    $items = Item::orderBy('created_at','desc')->take(10)->get(); // 10, чтобы page=2 не дублировал
    return view('welcome', ['items'=>$items]);
});

Route::get('/api/items', function () {
    $page = max(1,(int)request('page',1));
    $items = Item::orderBy('created_at','desc')
        ->skip(($page-1)*10)->take(10)
        ->get(['id','source','title','original_link','ai_summary','is_trending','created_at']);
    return response()->json($items);
});

Route::post('/refresh', function () {
    $before = Item::count();
    Artisan::call('aggregate:fetch');
    $after = Item::count();
    return response()->json(['added'=>$after-$before,'total'=>$after,'lastUpdate'=>now()->toIso8601String()]);
});
