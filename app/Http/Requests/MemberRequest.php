<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'division' => ['required', 'string', 'max:60', Rule::in(User::DIVISIONS)],
            'role' => 'required|string|max:60',
            'bio' => 'nullable|string|max:500',
            'image_alt' => 'nullable|string|max:255',
            'focal_x' => 'nullable|numeric|between:0,100',
            'focal_y' => 'nullable|numeric|between:0,100',
            'ig' => 'nullable|string|max:60',
            'batch' => 'nullable|string|max:10',
            'order' => 'nullable|integer|min:0|max:10000',
            'visible' => 'nullable|boolean',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }
}
