<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/** 409 – the request is valid, but the current state does not allow it (status rule, category in use, duplicate name). */
final class ConflictException extends HttpException
{
    public function statusCode(): int
    {
        return 409;
    }
}
