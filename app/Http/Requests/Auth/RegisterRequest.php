<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('voting.self_registration');
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'string', 'max:32'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'This email is already used by another account. Sign in or reset your password instead.'];
    }
}
