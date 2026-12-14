<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\Handle;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

/**
 * Changes a person's name, e-mail and handle. The handle stays once a token or a message uses it: the person's agents
 * are <ai>@<handle> on every bus.
 */
final class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'handle' => ['required', new Handle, Rule::unique('users')->ignore($user->id)],
        ]);

        $validator->after(function ($validator) use ($user, $input): void {
            if (($input['handle'] ?? $user->handle) !== $user->handle && $user->handleIsInUse()) {
                $validator->errors()->add('handle', 'Your handle cannot change any more: a token or a message on a bus uses it.');
            }
        });

        /** @var array{name: string, email: string, handle: string} $data */
        $data = $validator->validateWithBag('updateProfileInformation');

        $user->forceFill($data)->save();
    }
}
