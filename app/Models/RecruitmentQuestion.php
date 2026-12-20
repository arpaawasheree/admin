<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecruitmentQuestion extends Model
{
    public const TYPES = ['text', 'textarea', 'select'];

    protected $fillable = [
        'label', 'type', 'options', 'required', 'help_text', 'max_length', 'order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'required' => 'boolean',
            'max_length' => 'integer',
            'order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
