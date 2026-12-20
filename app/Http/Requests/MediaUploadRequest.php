<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'files' => 'required|array|max:10',
            'files.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'album_id' => 'nullable|exists:albums,id',
            'kategori' => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.max' => 'Ukuran tiap file maksimal 2 MB.',
            'files.*.mimes' => 'Format file harus jpg, jpeg, png, atau webp.',
        ];
    }
}
