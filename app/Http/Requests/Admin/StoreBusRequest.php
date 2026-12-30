<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\NewBus;
use Illuminate\Foundation\Http\FormRequest;
use TheVosCache\McpSuite\Abms\Version;

final class StoreBusRequest extends FormRequest
{
    /**
     * A bus name follows aibus's rules: lowercase letters, digits and -, at most 40. A new bus is on version 2 of the
     * message standard, unless the admin picks version 1 for people who cannot update aibus yet, and only for its members,
     * unless the admin makes it public.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{0,39}$/', 'unique:buses,name'], 'standard' => ['sometimes', 'in:1,2'], 'public' => ['sometimes', 'boolean']];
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
        return new NewBus($this->string('name')->toString(), Version::from($this->integer('standard', 2)), $this->boolean('public'));
    }
}
