<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/** 401 – the user is not logged in. */
final class UnauthorizedException extends HttpException
{
    public function statusCode(): int
    {
        return 401;
    }
}
