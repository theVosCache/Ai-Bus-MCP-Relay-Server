<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class LogOutOtherSessionsRequest extends FormRequest
{
    protected $errorBag = 'logoutSessions';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'current_password:web']];
    }
}
