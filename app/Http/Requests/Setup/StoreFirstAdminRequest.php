<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use App\Actions\Fortify\PasswordValidationRules;
use App\Data\NewUser;
use App\Relay\FirstRunSetup;
use App\Rules\Handle;
use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreFirstAdminRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * @return array<string, array<int, string|Rule|ValidationRule|Closure|array<mixed>>>
     */
    public function rules(FirstRunSetup $setup): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'handle' => ['required', new Handle, 'unique:users,handle'],
            'password' => $this->passwordRules(),
        ];

        if ($setup->needsCode()) {
            $rules['setup_code'] = ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($setup): void {
                if (! is_string($value) || ! $setup->codeMatches($value)) {
                    $fail('This setup code is not right.');
                }
            }];
        }

        return $rules;
    }

    public function toData(): NewUser
    {
        return new NewUser(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
            handle: $this->string('handle')->toString(),
            isAdmin: true,
        );
    }

    public function password(): string
    {
        return $this->string('password')->toString();
    }
}
