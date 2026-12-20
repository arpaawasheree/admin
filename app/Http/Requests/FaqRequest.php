<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'q' => 'required|string|max:500',
            'a' => 'required|string|max:2000',
            'order' => 'nullable|integer|min:0|max:10000',
            'visible' => 'nullable|boolean',
        ];
    }
}
