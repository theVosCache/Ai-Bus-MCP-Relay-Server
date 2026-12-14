<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Bus;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Deleting a bus needs its name typed again. Errors go to a bag per bus, so they show at that bus's form only.
 */
final class DestroyBusRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'in:'.$this->bus()->name]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.in' => 'Type the bus name exactly to delete it.', 'name.required' => 'Type the bus name exactly to delete it.'];
    }

    public function bus(): Bus
    {
        /** @var Bus $bus */
        $bus = $this->route('bus');

        return $bus;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = 'delete-'.$this->bus()->name;
    }
}
