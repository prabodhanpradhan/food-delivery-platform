<?php

namespace App\Modules\Auth\Http\Requests;

use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => [
                'nullable',
                Rule::in([
                    UserRole::Customer->value,
                    UserRole::RestaurantOwner->value,
                    UserRole::Rider->value,
                ]),
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
