<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Work extends Model
{
    protected $fillable = [
        'category', 'label', 'division', 'title', 'slug', 'desc', 'tone',
        'link', 'image', 'stack', 'demo', 'repo', 'year', 'order', 'visible',
        'show_soon', 'image_alt', 'focal_x', 'focal_y', 'focal_zoom',
    ];

    protected function casts(): array
    {
        return ['stack' => 'array', 'order' => 'integer', 'visible' => 'boolean', 'show_soon' => 'boolean', 'focal_x' => 'float', 'focal_y' => 'float', 'focal_zoom' => 'float'];
    }
}
