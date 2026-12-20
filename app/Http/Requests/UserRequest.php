<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $id = $user?->id;

        return [
            'username' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            // Password per pengguna: wajib saat tambah akun, opsional saat ubah.
            'password' => [$id ? 'nullable' : 'required', 'string', 'max:100', PasswordPolicy::rule($user?->password)],
            'role_id' => 'required|exists:roles,id',
            'division' => ['nullable', 'string', 'max:50', Rule::in(User::DIVISIONS)],
            'is_active' => 'nullable|boolean',
            'status' => 'nullable|in:active,suspended',
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya huruf kecil a-z, angka, titik, garis bawah, strip (3-30 karakter).',
            'password.min' => 'Password minimal 14 karakter.',
        ];
    }
}
