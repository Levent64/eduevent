<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/** 403 – logged in, but the role or the ownership does not allow the action. */
final class ForbiddenException extends HttpException
{
    public function statusCode(): int
    {
        return 403;
    }
}
