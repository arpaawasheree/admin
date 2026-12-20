<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Social extends Model
{
    protected $fillable = ['label', 'url', 'icon', 'order', 'visible'];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean'];
    }
}
