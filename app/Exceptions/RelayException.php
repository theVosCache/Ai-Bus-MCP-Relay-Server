<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Relay\ErrorCode;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A request the relay refuses. Rendered as {"code", "message", "problems"} with the code's HTTP status.
 */
final class RelayException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(public readonly ErrorCode $errorCode, string $message, public readonly array $problems = [])
    {
        parent::__construct($message);
    }

    /**
     * @param  list<string>  $problems
     */
    public static function notStandard(array $problems): self
    {
        return new self(ErrorCode::NotStandard, 'Nothing was stored: '.implode(' ', $problems), $problems);
    }

    public function render(): JsonResponse
    {
        return self::response($this->errorCode, $this->getMessage(), $this->problems);
    }

    /**
     * @param  list<string>  $problems
     */
    public static function response(ErrorCode $code, string $message, array $problems = []): JsonResponse
    {
        return new JsonResponse(['code' => $code->value, 'message' => $message, 'problems' => $problems], $code->status());
    }
}
