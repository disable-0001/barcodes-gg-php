<?php

declare(strict_types=1);

namespace BarcodesGg;

/** An answer with an HTTP status that is not 200 (the code of the exception), or 0 when no answer came. */
final class ApiException extends \RuntimeException
{
    /** @param int|null $retryAfter seconds to wait after a 429 */
    public function __construct(string $message, int $status, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message, $status);
    }
}
