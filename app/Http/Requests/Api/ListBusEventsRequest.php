<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class ListBusEventsRequest extends FormRequest
{
    use ReadsStandard;

    public const int DEFAULT_LIMIT = 100;

    public const int MAX_LIMIT = 500;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'after' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    public function afterSeq(): int
    {
        return $this->integer('after');
    }

    public function pageLimit(): int
    {
        return $this->integer('limit', self::DEFAULT_LIMIT);
    }
}
