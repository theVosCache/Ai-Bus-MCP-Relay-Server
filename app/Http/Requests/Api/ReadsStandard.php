<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

/**
 * Up to which version of the message standard an aibus can read: the header Aibus-Standard. An aibus from before that
 * header reads version 1.
 */
trait ReadsStandard
{
    public function readsUpTo(): int
    {
        $header = (string) $this->header('Aibus-Standard');

        return preg_match('/^[1-9][0-9]{0,3}$/D', $header) === 1 ? (int) $header : 1;
    }
}
