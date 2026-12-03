<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/** 404 – the event or category does not exist. */
final class NotFoundException extends HttpException
{
    public function statusCode(): int
    {
        return 404;
    }
}
