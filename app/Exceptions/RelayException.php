<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Relay\ErrorCode;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use TheVosCache\McpSuite\Abms\Version;

/**
 * A request the relay refuses. Rendered as {"code", "message", "problems"} with the code's HTTP status, and with
 * "standard", the version of the bus, when that is what it is about.
 */
final class RelayException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(public readonly ErrorCode $errorCode, string $message, public readonly array $problems = [], public readonly ?Version $standard = null)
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
        return new self(ErrorCode::UpdateNeeded, "This bus is on version {$standard->value} of the message standard, which this aibus cannot read. Update aibus to 0.6.0 or newer; nothing is lost.", standard: $standard);
    }

    /**
     * For a message in another version than its bus. Its own code, because the message itself is fine: aibus can write it
     * again in the version of the bus.
     */
    public static function wrongVersion(Version $standard, Version $written): self
    {
        $problem = "This bus is on ABMS V{$standard->value}; this message is written in ABMS V{$written->value}.";

        return new self(ErrorCode::WrongVersion, 'Nothing was stored: '.$problem, [$problem], $standard);
    }

    public function render(): JsonResponse
    {
        return self::response($this->errorCode, $this->getMessage(), $this->problems, $this->standard);
    }

    /**
     * @param  list<string>  $problems
     */
    public static function response(ErrorCode $code, string $message, array $problems = [], ?Version $standard = null): JsonResponse
    {
        return new JsonResponse([
            'code' => $code->value,
            'message' => $message,
            'problems' => $problems,
            ...($standard instanceof Version ? ['standard' => $standard->value] : []),
        ], $code->status());
    }
}
