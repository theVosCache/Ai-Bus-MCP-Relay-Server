<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBusMemberRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['handle' => ['required', 'string', 'exists:users,handle']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['handle.exists' => 'Nobody on the relay has that handle.'];
    }

    public function member(): User
    {
        return User::query()->where('handle', $this->string('handle')->toString())->firstOrFail();
    }
}
