<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $fillable = [
        'name', 'role', 'bio', 'division', 'image', 'image_alt', 'focal_x', 'focal_y',
        'ig', 'batch', 'order', 'visible',
    ];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean', 'focal_x' => 'float', 'focal_y' => 'float'];
    }
}
