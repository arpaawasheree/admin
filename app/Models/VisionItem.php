<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisionItem extends Model
{
    public const TYPES = ['visi', 'misi'];

    protected $fillable = ['type', 'headline', 'body', 'order', 'visible'];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean'];
    }
}
