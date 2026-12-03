<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Coba login; false kalau salah kredensial.
     */
    public function attempt(): bool
    {
        return \Illuminate\Support\Facades\Auth::attempt(
            $this->only('email', 'password'),
            $this->boolean('remember')
        );
    }
}
