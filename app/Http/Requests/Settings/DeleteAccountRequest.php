<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Deleting an account needs the password, and the last admin cannot go (nobody could add people or buses after).
 */
final class DeleteAccountRequest extends FormRequest
{
    protected $errorBag = 'deleteAccount';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'current_password:web']];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if ($user instanceof User && $user->is_admin && User::query()->where('is_admin', true)->count() === 1) {
                    $validator->errors()->add('password', 'You are the last admin: make someone else an admin first.');
                }
            },
        ];
    }
}
