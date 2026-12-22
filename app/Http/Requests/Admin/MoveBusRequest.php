<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Bus;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Moving a bus to version 2 needs the admin's word that everyone on it has updated. Errors go to a bag per bus.
 */
final class MoveBusRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['updated' => ['required', 'accepted']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = 'Check first that everyone on this bus has updated aibus.';

        return ['updated.required' => $message, 'updated.accepted' => $message];
    }

    protected function prepareForValidation(): void
    {
        /** @var Bus $bus */
        $bus = $this->route('bus');
        $this->errorBag = 'move-'.$bus->name;
    }
}
