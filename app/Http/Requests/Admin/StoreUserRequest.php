<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\NewUser;
use App\Rules\Handle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreUserRequest extends FormRequest
{
    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'handle' => ['required', new Handle, 'unique:users,handle'],
            'is_admin' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): NewUser
    {
        return new NewUser(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
            handle: $this->string('handle')->toString(),
            isAdmin: $this->boolean('is_admin'),
        );
    }
}
