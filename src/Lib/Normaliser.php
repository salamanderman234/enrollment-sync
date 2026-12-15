<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use DateTimeImmutable;
use DateTimeZone;
use Normalizer;

final readonly class Normaliser {
    private DateTimeZone $institutionTimezone;
    private DateTimeZone $utcTimezone;

    public function __construct(string $institutionTimezone = 'Pacific/Auckland') {
        $this->institutionTimezone = new DateTimeZone($institutionTimezone);
        $this->utcTimezone = new DateTimeZone('UTC');
    }

    public function normaliseEmail(string $email): string {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public function normaliseCourseCode(string $courseCode): string {
        return mb_strtoupper(trim($courseCode), 'UTF-8');
    }

    public function normaliseName(string $name): string {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return '';
        }

        if (class_exists(Normalizer::class)) {
            $normalized = Normalizer::normalize($trimmed, Normalizer::FORM_C);
            if (is_string($normalized)) {
                $trimmed = $normalized;
            }
        }

        $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;

        return preg_replace_callback(
            '/\b[\p{L}\p{M}]+/u',
            static function (array $matches): string {
                $word = $matches[0];
                $first = mb_substr($word, 0, 1, 'UTF-8');
                $rest = mb_substr($word, 1, null, 'UTF-8');

                return mb_strtoupper($first, 'UTF-8') . mb_strtolower($rest, 'UTF-8');
            },
            $collapsed,
        ) ?? $collapsed;
    }

    public function parseLocalToUtc(string $value): ?DateTimeImmutable {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Reject explicit timezone offsets/Z when local institution time without offset is expected.
        if (preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed) === 1) {
            return null;
        }

        $formats = [
            'Y-m-d\TH:i:s',
            'Y-m-d H:i:s',
            'Y-m-d\TH:i',
            'Y-m-d H:i',
        ];

        foreach ($formats as $format) {
            $dt = DateTimeImmutable::createFromFormat('!' . $format, $trimmed, $this->institutionTimezone);
            $errors = DateTimeImmutable::getLastErrors();
            $hasErrors = is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);

            if ($dt instanceof DateTimeImmutable && !$hasErrors) {
                return $dt->setTimezone($this->utcTimezone);
            }
        }

        return null;
    }
}
