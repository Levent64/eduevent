<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Exception;

/**
 * 422 – the data is invalid. Carries one message per field, so the React form
 * can show each error next to its input: {"error": "...", "errors": {"title": "..."}}.
 */
final class ValidationException extends HttpException
{
    /** @param array<string, string> $errors field => message */
    public function __construct(private readonly array $errors, string $message = 'The data is invalid.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 422;
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function toResponse(): array
    {
        return ['error' => $this->getMessage(), 'errors' => $this->errors];
    }
}
