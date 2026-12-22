<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Relay\ErrorCode;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use TheVosCache\McpSuite\Abms\Version;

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

    /**
     * For an aibus that cannot read the version its bus is on. Not a 409 or 422: aibus gives a message up on those, and
     * keeps it, and its place in the bus, on anything else.
     */
    public static function updateNeeded(Version $standard): self
    {
        return new self(ErrorCode::UpdateNeeded, "This bus is on version {$standard->value} of the message standard, which this aibus cannot read. Update aibus to 0.6.0 or newer; nothing is lost.");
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
