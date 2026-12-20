<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    protected $fillable = ['name', 'slug'];

    public function media(): HasMany
    {
        return $this->hasMany(MediaItem::class);
    }
}
