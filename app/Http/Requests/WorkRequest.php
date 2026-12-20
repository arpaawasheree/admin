<?php

namespace App\Http\Requests;

use App\Support\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkRequest extends FormRequest
{
    public const DIVISIONS = ['jurnalistik', 'desain', 'programming'];

    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'division' => ['required', 'string', Rule::in(self::DIVISIONS)],
            'category' => 'nullable|string|max:30',
            'label' => 'nullable|string|max:30',
            'desc' => 'nullable|string|max:2000',
            'image_alt' => 'nullable|string|max:255',
            'focal_x' => 'nullable|numeric|between:0,100',
            'focal_y' => 'nullable|numeric|between:0,100',
            'focal_zoom' => 'nullable|numeric|between:1,3',
            'link' => ['nullable', 'string', 'max:255', SafeUrl::rule()],
            'demo' => ['nullable', 'string', 'max:255', SafeUrl::rule()],
            'repo' => ['nullable', 'string', 'max:255', SafeUrl::rule()],
            'year' => 'nullable|string|max:10',
            'order' => 'nullable|integer|min:0|max:10000',
            'visible' => 'nullable|boolean',
            'show_soon' => 'nullable|boolean',
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }
}
