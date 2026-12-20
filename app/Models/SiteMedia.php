<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteMedia extends Model
{
    public const KINDS = ['hero', 'gallery', 'spotlight'];

    public const GALLERY_CATEGORIES = ['Jurnalistik', 'Desain Grafis', 'Programming', 'Kolaborasi'];

    protected $fillable = [
        'kind', 'image', 'title', 'description', 'image_alt', 'focal_x', 'focal_y',
        'category', 'label', 'order', 'visible',
    ];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean', 'focal_x' => 'float', 'focal_y' => 'float'];
    }
}
