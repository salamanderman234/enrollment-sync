<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit;

use EnrolmentSync\Domain\EnrolmentRole;
use EnrolmentSync\Domain\EnrolmentStatus;
use EnrolmentSync\Domain\ReasonCode;
use EnrolmentSync\Lib\Normaliser;
use EnrolmentSync\Lib\RowValidator;
use PHPUnit\Framework\TestCase;

final class RowValidatorTest extends TestCase {
    private RowValidator $validator;

    protected function setUp(): void {
        $this->validator = new RowValidator(new Normaliser('Pacific/Auckland'));
    }

    public function testValidRowReturnsNormalisedFields(): void {
        $result = $this->validator->validate([
            'email' => 'user1@example.com',
            'first_name' => 'Linh',
            'last_name' => 'Nakamura',
            'course_code' => 'phy210',
            'role' => 'student',
            'starts_at' => '2026-03-11T09:00:00',
            'ends_at' => '2026-11-11T17:00:00',
            'status' => 'active',
            'source_updated_at' => '2026-02-11T08:00:00',
        ]);

        self::assertTrue($result['valid']);
        self::assertSame('user1@example.com', $result['email']);
        self::assertSame('Linh', $result['firstName']);
        self::assertSame('Nakamura', $result['lastName']);
        self::assertSame('PHY210', $result['courseCode']);
        self::assertSame(EnrolmentRole::Student, $result['role']);
        self::assertSame(EnrolmentStatus::Active, $result['status']);
        self::assertSame('2026-03-10T20:00:00Z', $result['startsAtUtc']);
        self::assertSame('2026-11-11T04:00:00Z', $result['endsAtUtc']);
        self::assertSame('2026-02-10T19:00:00Z', $result['sourceUpdatedAtUtc']);
    }

    public function testRejectsMissingRequiredField(): void {
        $result = $this->validator->validate([
            'email' => 'user10@example.com',
            'first_name' => 'Omar',
            'last_name' => '',
            'course_code' => 'BIO150',
            'role' => 'teacher',
            'starts_at' => '2026-03-16T09:00:00',
            'ends_at' => '2026-11-16T17:00:00',
            'status' => 'suspended',
            'source_updated_at' => '2026-02-16T08:00:00',
        ]);

        self::assertFalse($result['valid']);
        self::assertSame(ReasonCode::MissingField, $result['reason']);
    }

    public function testRejectsUnknownRoleOrStatus(): void {
        $result = $this->validator->validate([
            'email' => 'user10@example.com',
            'first_name' => 'Omar',
            'last_name' => 'Doe',
            'course_code' => 'BIO150',
            'role' => 'dean',
            'starts_at' => '2026-03-16T09:00:00',
            'ends_at' => '2026-11-16T17:00:00',
            'status' => 'active',
            'source_updated_at' => '2026-02-16T08:00:00',
        ]);

        self::assertFalse($result['valid']);
        self::assertSame(ReasonCode::MissingField, $result['reason']);
    }

    public function testRejectsInvalidEmail(): void {
        $result = $this->validator->validate([
            'email' => 'john@example.com@example.com',
            'first_name' => 'Mei',
            'last_name' => 'Doe',
            'course_code' => 'MATH200',
            'role' => 'assistant',
            'starts_at' => '2026-03-27T09:00:00',
            'ends_at' => '2026-11-27T17:00:00',
            'status' => 'active',
            'source_updated_at' => '2026-02-27T08:00:00',
        ]);

        self::assertFalse($result['valid']);
        self::assertSame(ReasonCode::InvalidEmail, $result['reason']);
    }

    public function testRejectsBadDate(): void {
        $result = $this->validator->validate([
            'email' => 'user1@example.com',
            'first_name' => 'Linh',
            'last_name' => 'Nakamura',
            'course_code' => 'PHY210',
            'role' => 'student',
            'starts_at' => 'not-a-date',
            'ends_at' => '2026-11-11T17:00:00',
            'status' => 'active',
            'source_updated_at' => '2026-02-11T08:00:00',
        ]);

        self::assertFalse($result['valid']);
        self::assertSame(ReasonCode::BadDate, $result['reason']);
    }

    public function testRejectsEndsBeforeStart(): void {
        $result = $this->validator->validate([
            'email' => 'user1@example.com',
            'first_name' => 'Linh',
            'last_name' => 'Nakamura',
            'course_code' => 'PHY210',
            'role' => 'student',
            'starts_at' => '2026-11-11T17:00:00',
            'ends_at' => '2026-03-11T09:00:00',
            'status' => 'active',
            'source_updated_at' => '2026-02-11T08:00:00',
        ]);

        self::assertFalse($result['valid']);
        self::assertSame(ReasonCode::EndsBeforeStart, $result['reason']);
    }
}
