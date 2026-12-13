<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Data\NewToken;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class StoreTokenRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:60']];
    }

    public function toData(User $user): NewToken
    {
        return new NewToken($user, $this->string('name')->toString());
    }
}
