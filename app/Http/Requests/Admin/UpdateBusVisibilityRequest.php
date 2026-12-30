<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBusVisibilityRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['public' => ['required', 'boolean']];
    }

    public function isPublic(): bool
    {
        return $this->boolean('public');
    }
}
