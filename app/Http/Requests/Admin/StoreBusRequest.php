<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\NewBus;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBusRequest extends FormRequest
{
    /**
     * A bus name follows aibus's rules: lowercase letters, digits and -, at most 40.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{0,39}$/', 'unique:buses,name']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.regex' => 'A bus name has lowercase letters, digits and -, at most 40.'];
    }

    public function toData(): NewBus
    {
        return new NewBus($this->string('name')->toString());
    }
}
