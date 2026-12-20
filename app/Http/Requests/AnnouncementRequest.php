<?php

namespace App\Http\Requests;

use App\Support\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'message' => 'nullable|string|max:1000',
            'link' => ['nullable', 'string', 'max:255', SafeUrl::rule()],
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'nullable|boolean',
            'order' => 'nullable|integer|min:0|max:10000',
        ];
    }
}
