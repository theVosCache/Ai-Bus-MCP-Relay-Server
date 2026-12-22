<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Data\IncomingMessage;
use App\Models\Bus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBusEventRequest extends FormRequest
{
    use ReadsStandard;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:40000'],
            'client_ref' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
        ];
    }

    public function toData(Bus $bus, User $user): IncomingMessage
    {
        return new IncomingMessage($bus, $user, $this->string('text')->toString(), $this->string('client_ref')->toString(), $this->readsUpTo());
    }
}
