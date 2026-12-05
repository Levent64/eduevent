<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

use RuntimeException;

/**
 * Base class for errors that end as an HTTP error response.
 * The controllers never build error responses by hand: they throw one of the
 * subclasses and EventsModule turns it into {"error": "..."} with the status code.
 */
abstract class HttpException extends RuntimeException
{
    abstract public function statusCode(): int;

    /** @return array<string, mixed> */
    public function toResponse(): array
    {
        return ['error' => $this->getMessage()];
    }
}
