<?php

declare(strict_types=1);

namespace App\Http\Requests\Registration;

use App\Actions\Fortify\PasswordValidationRules;
use App\Data\NewUser;
use App\Rules\Handle;
use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreRegistrationRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * @return array<string, array<int, string|Rule|ValidationRule|Closure|array<mixed>>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'handle' => ['required', new Handle, 'unique:users,handle'],
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * The new account, always with the user role: the request has no way to ask for admin.
     */
    public function toData(): NewUser
    {
        return new NewUser(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
            handle: $this->string('handle')->toString(),
        );
    }

    public function password(): string
    {
        return $this->string('password')->toString();
    }
}
