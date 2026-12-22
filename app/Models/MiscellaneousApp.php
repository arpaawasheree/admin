<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MiscellaneousApp extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'source_type',
        'status',
        'storage_path',
        'entrypoint',
        'target_url',
        'created_by',
        'approved_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
