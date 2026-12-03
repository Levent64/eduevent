<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Validation;

use Closure;
use DateTimeImmutable;
use EduEvent\Modules\Events\Model\Event;
use EduEvent\Modules\Events\Model\EventData;

/**
 * Validation rules for event data (FR-E7):
 * required fields, lengths, end after start, capacity > 0, start not in the past.
 *
 * Dates are parsed strictly: the string must survive a parse -> format round trip,
 * so impossible dates such as 2026-02-30 or 2026-13-45 are rejected instead of
 * being silently rolled over by PHP.
 */
final class EventValidator
{
    /** Accepted input formats: the DB format and what <input type="datetime-local"> sends. */
    private const DATE_FORMATS = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s'];

    public const MAX_TITLE = 200;
    public const MAX_VENUE = 200;
    public const MAX_PRESENTER = 150;
    public const MAX_DESCRIPTION = 5000;
    public const MAX_CAPACITY = 100000;

    /** @var Closure(): DateTimeImmutable */
    private Closure $clock;

    /** @param (callable(): DateTimeImmutable)|null $clock current time; injectable for tests */
    public function __construct(?callable $clock = null)
    {
        $this->clock = $clock !== null
            ? Closure::fromCallable($clock)
            : static fn (): DateTimeImmutable => new DateTimeImmutable('now');
    }

    /**
     * Validates the JSON body of POST /api/events and PUT /api/events/{id}.
     *
     * @param array<string, mixed> $input
     * @param bool $requireFutureStart false when an existing event keeps its start date
     * @return array{data: ?EventData, errors: array<string, string>}
     */
    public function validate(array $input, bool $requireFutureStart = true): array
    {
        $errors = [];

        $title = $this->requiredString($input, 'title', self::MAX_TITLE, $errors);
        $venue = $this->requiredString($input, 'venue', self::MAX_VENUE, $errors);
        $description = $this->optionalString($input, 'description', self::MAX_DESCRIPTION, $errors);
        $presenter = $this->optionalString($input, 'presenter', self::MAX_PRESENTER, $errors);
        $startsAt = $this->dateTime($input, 'starts_at', $errors);
        $endsAt = $this->dateTime($input, 'ends_at', $errors);
        $capacity = $this->positiveInt($input, 'capacity', self::MAX_CAPACITY, $errors);
        $categoryId = $this->positiveInt($input, 'category_id', PHP_INT_MAX, $errors);

        if ($startsAt !== null && $endsAt !== null && $endsAt <= $startsAt) {
            $errors['ends_at'] = 'The end time must be after the start time.';
        }
        if ($startsAt !== null && $requireFutureStart && $startsAt < $this->now()) {
            $errors['starts_at'] = 'The start date cannot be in the past.';
        }

        if ($errors !== []) {
            return ['data' => null, 'errors' => $errors];
        }

        return [
            'data' => new EventData(
                $title,
                $description,
                $presenter,
                $venue,
                $startsAt,
                $endsAt,
                $capacity,
                $categoryId,
            ),
            'errors' => [],
        ];
    }

    /**
     * Checks a stored event again before it is published: the data may have become
     * invalid since the draft was saved (typically the start date is now in the past).
     *
     * @return array<string, string>
     */
    public function validateForPublish(Event $event): array
    {
        $errors = [];
        if ($event->startsAt() < $this->now()) {
            $errors['starts_at'] = 'The start date is in the past; change it before publishing.';
        }
        if ($event->endsAt() <= $event->startsAt()) {
            $errors['ends_at'] = 'The end time must be after the start time.';
        }
        if ($event->capacity() < 1) {
            $errors['capacity'] = 'The capacity must be greater than 0.';
        }
        if (trim($event->title()) === '') {
            $errors['title'] = 'The title is required.';
        }
        if (trim($event->venue()) === '') {
            $errors['venue'] = 'The venue is required.';
        }
        return $errors;
    }

    /** Parses a date strictly; returns null when the string is not a real date in an accepted format. */
    public static function parseDateTime(string $value): ?DateTimeImmutable
    {
        foreach (self::DATE_FORMATS as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($parsed !== false && $parsed->format($format) === $value) {
                return $parsed;
            }
        }
        return null;
    }

    private function now(): DateTimeImmutable
    {
        return ($this->clock)();
    }

    /** @param array<string, string> $errors */
    private function requiredString(array $input, string $field, int $max, array &$errors): ?string
    {
        $value = $input[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[$field] = 'This field is required.';
            return null;
        }
        $value = trim($value);
        if (mb_strlen($value) > $max) {
            $errors[$field] = "At most $max characters.";
            return null;
        }
        return $value;
    }

    /** @param array<string, string> $errors */
    private function optionalString(array $input, string $field, int $max, array &$errors): ?string
    {
        $value = $input[$field] ?? null;
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            $errors[$field] = 'Must be a text value.';
            return null;
        }
        $value = trim($value);
        if (mb_strlen($value) > $max) {
            $errors[$field] = "At most $max characters.";
            return null;
        }
        return $value === '' ? null : $value;
    }

    /** @param array<string, string> $errors */
    private function dateTime(array $input, string $field, array &$errors): ?DateTimeImmutable
    {
        $value = $input[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[$field] = 'This field is required.';
            return null;
        }
        $parsed = self::parseDateTime(trim($value));
        if ($parsed === null) {
            $errors[$field] = 'Invalid date; use YYYY-MM-DD HH:MM (a real calendar date).';
        }
        return $parsed;
    }

    /** Accepts an integer or a string of digits ("30"); rejects 1.5, "abc", "1e3", booleans. */
    private function positiveInt(array $input, string $field, int $max, array &$errors): ?int
    {
        $value = $input[$field] ?? null;
        if ($value === null || $value === '') {
            $errors[$field] = 'This field is required.';
            return null;
        }
        if (is_string($value) && preg_match('/^\d{1,18}$/', $value) === 1) {
            $value = (int) $value;
        }
        if (!is_int($value)) {
            $errors[$field] = 'Must be a whole number.';
            return null;
        }
        if ($value < 1) {
            $errors[$field] = 'Must be greater than 0.';
            return null;
        }
        if ($value > $max) {
            $errors[$field] = "At most $max.";
            return null;
        }
        return $value;
    }
}
