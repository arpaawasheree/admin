<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['text', 'name', 'order', 'visible'];

    protected function casts(): array
    {
        return ['order' => 'integer', 'visible' => 'boolean'];
    }
}
