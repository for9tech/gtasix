<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'title',
        'original_link',
        'ai_summary',
        'image_url',
        'image_prompt',
        'is_trending',
    ];

    protected $casts = [
        'is_trending' => 'boolean',
    ];
}
