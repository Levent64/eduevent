<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Http;

use EduEvent\Modules\Events\Exception\BadRequestException;
use EduEvent\Modules\Events\Model\EventStatus;

/** Small helpers to read the request strictly (malformed input → 400, never silently ignored). */
final class Request
{
    /**
     * The JSON body as an associative array.
     *
     * @return array<string, mixed>
     */
    public static function jsonBody(?string $raw = null): array
    {
        $raw ??= (string) file_get_contents('php://input');
        if (trim($raw) === '') {
            return [];
        }
        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestException('The request body is not valid JSON.');
        }
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new BadRequestException('The request body must be a JSON object.');
        }
        return $data;
    }

    /** Route parameter {id}: a positive integer. */
    public static function id(array $params, string $what = 'id'): int
    {
        $raw = $params['id'] ?? '';
        if (!is_string($raw) || preg_match('/^[1-9]\d{0,9}$/', $raw) !== 1) {
            throw new BadRequestException("Invalid $what.");
        }
        return (int) $raw;
    }

    /** Optional ?status= filter. */
    public static function statusFilter(array $query): ?EventStatus
    {
        if (!array_key_exists('status', $query) || $query['status'] === '') {
            return null;
        }
        $status = is_string($query['status']) ? EventStatus::tryFrom($query['status']) : null;
        if ($status === null) {
            throw new BadRequestException('Invalid status; use draft, published, cancelled or archived.');
        }
        return $status;
    }

    /** Optional ?scope=mine|all (all = every event, administrators only). */
    public static function scopeIsAll(array $query): bool
    {
        $scope = $query['scope'] ?? 'mine';
        if ($scope !== 'mine' && $scope !== 'all') {
            throw new BadRequestException('Invalid scope; use mine or all.');
        }
        return $scope === 'all';
    }
}
