<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/** 400 – malformed request (invalid JSON body, invalid id or query parameter). */
final class BadRequestException extends HttpException
{
    public function statusCode(): int
    {
        return 400;
    }
}
