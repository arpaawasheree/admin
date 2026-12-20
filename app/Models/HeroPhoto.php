<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroPhoto extends Model
{
    protected $fillable = ['src', 'caption', 'badge', 'order', 'visible'];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean'];
    }
}
