<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecruitmentApplication extends Model
{
    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    protected $fillable = ['answers', 'read_at'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'read_at' => 'datetime'];
    }
}
