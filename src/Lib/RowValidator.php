<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use EnrolmentSync\Domain\EnrolmentRole;
use EnrolmentSync\Domain\EnrolmentStatus;
use EnrolmentSync\Domain\ReasonCode;

final readonly class RowValidator {
    public function __construct(
        private Normaliser $normaliser,
    ) {
    }

    /**
     * @param array<string, string> $raw
     * @return array{
     *     valid: true,
     *     email: string,
     *     firstName: string,
     *     lastName: string,
     *     courseCode: string,
     *     role: EnrolmentRole,
     *     startsAtUtc: string,
     *     endsAtUtc: string,
     *     status: EnrolmentStatus,
     *     sourceUpdatedAtUtc: string,
     *     sourceUpdatedTs: int
     * }|array{valid: false, reason: ReasonCode}
     */
    public function validate(array $raw): array {
        $email = $this->normaliser->normaliseEmail($raw['email'] ?? '');
        $firstName = $this->normaliser->normaliseName($raw['first_name'] ?? '');
        $lastName = $this->normaliser->normaliseName($raw['last_name'] ?? '');
        $courseCode = $this->normaliser->normaliseCourseCode($raw['course_code'] ?? '');
        $roleRaw = strtolower(trim($raw['role'] ?? ''));
        $statusRaw = strtolower(trim($raw['status'] ?? ''));
        $startsRaw = trim($raw['starts_at'] ?? '');
        $endsRaw = trim($raw['ends_at'] ?? '');
        $updatedRaw = trim($raw['source_updated_at'] ?? '');

        if (
            $email === ''
            || $firstName === ''
            || $lastName === ''
            || $courseCode === ''
            || $roleRaw === ''
            || $statusRaw === ''
            || $startsRaw === ''
            || $endsRaw === ''
            || $updatedRaw === ''
        ) {
            return ['valid' => false, 'reason' => ReasonCode::MissingField];
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['valid' => false, 'reason' => ReasonCode::InvalidEmail];
        }

        $role = EnrolmentRole::tryFrom($roleRaw);
        $status = EnrolmentStatus::tryFrom($statusRaw);
        if ($role === null || $status === null) {
            return ['valid' => false, 'reason' => ReasonCode::MissingField];
        }

        $startsAt = $this->normaliser->parseLocalToUtc($startsRaw);
        $endsAt = $this->normaliser->parseLocalToUtc($endsRaw);
        $sourceUpdatedAt = $this->normaliser->parseLocalToUtc($updatedRaw);

        if ($startsAt === null || $endsAt === null || $sourceUpdatedAt === null) {
            return ['valid' => false, 'reason' => ReasonCode::BadDate];
        }

        if ($endsAt < $startsAt) {
            return ['valid' => false, 'reason' => ReasonCode::EndsBeforeStart];
        }

        return [
            'valid' => true,
            'email' => $email,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'courseCode' => $courseCode,
            'role' => $role,
            'startsAtUtc' => $startsAt->format('Y-m-d\TH:i:s\Z'),
            'endsAtUtc' => $endsAt->format('Y-m-d\TH:i:s\Z'),
            'status' => $status,
            'sourceUpdatedAtUtc' => $sourceUpdatedAt->format('Y-m-d\TH:i:s\Z'),
            'sourceUpdatedTs' => $sourceUpdatedAt->getTimestamp(),
        ];
    }
}
