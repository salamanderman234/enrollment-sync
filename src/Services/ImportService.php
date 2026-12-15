<?php

declare(strict_types=1);

namespace EnrolmentSync\Services;

use EnrolmentSync\Database\TransactionManager;
use EnrolmentSync\Domain\ReasonCode;
use EnrolmentSync\Domain\RowAction;
use EnrolmentSync\Lib\CsvReader;
use EnrolmentSync\Lib\Normaliser;
use EnrolmentSync\Lib\RowValidator;
use EnrolmentSync\Repositories\ImportRunRepository;

final readonly class ImportService {
    private const int BATCH_SIZE = 1000;

    private CsvReader $csvReader;
    private RowValidator $validator;

    public function __construct(
        private UserService $userService,
        private EnrolmentService $enrolmentService,
        private ImportRunRepository $importRunRepository,
        private TransactionManager $transactionManager,
        string $institutionTimezone = 'Pacific/Auckland',
    ) {
        $this->csvReader = new CsvReader();
        $this->validator = new RowValidator(new Normaliser($institutionTimezone));
    }

    /**
     * Parse, validate, normalise, and diff a CSV file without modifying the database.
     *
     * @param callable(array{line: int, action: string, reason: string}): void|null $onRow
     * @return array{
     *     summary: array<string, int>,
     *     rows: list<array{line: int, action: string, reason: string}>
     * }
     */
    public function preview(
        string $filePath,
        bool $collectRows = true,
        ?callable $onRow = null,
        ?string $rejectsCsvPath = null,
    ): array {
        return $this->process($filePath, false, $collectRows, $onRow, $rejectsCsvPath);
    }

    /**
     * Parse, validate, normalise, diff, and apply a CSV import inside a locked transaction.
     *
     * @param callable(array{line: int, action: string, reason: string}): void|null $onRow
     * @return array{
     *     summary: array<string, int>,
     *     rows: list<array{line: int, action: string, reason: string}>
     * }
     */
    public function apply(
        string $filePath,
        bool $collectRows = true,
        ?callable $onRow = null,
        ?string $rejectsCsvPath = null,
    ): array {
        return $this->transactionManager->runInImportTransaction(
            fn (): array => $this->process($filePath, true, $collectRows, $onRow, $rejectsCsvPath),
        );
    }

    /**
     * @param callable(array{line: int, action: string, reason: string}): void|null $onRow
     * @return array{
     *     summary: array<string, int>,
     *     rows: list<array{line: int, action: string, reason: string}>
     * }
     */
    private function process(
        string $filePath,
        bool $applyChanges,
        bool $collectRows,
        ?callable $onRow,
        ?string $rejectsCsvPath,
    ): array {
        $seenInFile = $this->buildInFileIndex($filePath);

        if ($applyChanges) {
            $this->enrolmentService->beginSyncTracking();
        }

        $rejectsHandle = null;
        if ($rejectsCsvPath !== null) {
            $rejectsHandle = fopen($rejectsCsvPath, 'wb');
            if ($rejectsHandle !== false) {
                fputcsv($rejectsHandle, [
                    'line',
                    'action',
                    'reason',
                    'email',
                    'first_name',
                    'last_name',
                    'course_code',
                    'role',
                    'starts_at',
                    'ends_at',
                    'status',
                    'source_updated_at',
                ], ',', '"', '');
            }
        }

        $summary = [
            'total' => 0,
            'create' => 0,
            'update' => 0,
            'unchanged' => 0,
            'skip' => 0,
            'conflict' => 0,
            'removed' => 0,
        ];
        $collectedRows = [];
        $batch = [];

        try {
            foreach ($this->csvReader->read($filePath) as $line => $raw) {
                $summary['total']++;
                $batch[] = ['line' => $line, 'raw' => $raw];

                if (count($batch) >= self::BATCH_SIZE) {
                    $this->processBatch(
                        $batch,
                        $seenInFile,
                        $applyChanges,
                        $collectRows,
                        $onRow,
                        $rejectsHandle,
                        $summary,
                        $collectedRows,
                    );
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $this->processBatch(
                    $batch,
                    $seenInFile,
                    $applyChanges,
                    $collectRows,
                    $onRow,
                    $rejectsHandle,
                    $summary,
                    $collectedRows,
                );
            }

            if ($applyChanges) {
                $summary['removed'] = $this->enrolmentService->removeUnseen();
                $this->importRunRepository->record(
                    basename($filePath),
                    hash_file('sha256', $filePath) ?: '',
                    $summary,
                );
            }
        } finally {
            if (is_resource($rejectsHandle)) {
                fclose($rejectsHandle);
            }
        }

        return [
            'summary' => $summary,
            'rows' => $collectedRows,
        ];
    }

    /**
     * Pass 1: compact index keyed by 16-byte hash of "email\0courseCode".
     * Value format: [firstLine, firstRoleValue, firstUpdatedTs, hasRoleConflict]
     *
     * @return array<string, array{0: int, 1: string, 2: int, 3: bool}>
     */
    private function buildInFileIndex(string $filePath): array {
        $index = [];

        foreach ($this->csvReader->read($filePath) as $line => $raw) {
            $validated = $this->validator->validate($raw);
            if (!$validated['valid']) {
                continue;
            }

            $key = hash('xxh128', $validated['email'] . "\0" . $validated['courseCode'], true);
            $roleValue = $validated['role']->value;

            if (!isset($index[$key])) {
                $index[$key] = [$line, $roleValue, $validated['sourceUpdatedTs'], false];
                continue;
            }

            if ($index[$key][1] !== $roleValue) {
                $index[$key][3] = true;
            }
        }

        return $index;
    }

    /**
     * @param list<array{line: int, raw: array<string, string>}> $batch
     * @param array<string, array{0: int, 1: string, 2: int, 3: bool}> $seenInFile
     * @param callable(array{line: int, action: string, reason: string}): void|null $onRow
     * @param resource|false|null $rejectsHandle
     * @param array<string, int> $summary
     * @param list<array{line: int, action: string, reason: string}> $collectedRows
     */
    private function processBatch(
        array $batch,
        array $seenInFile,
        bool $applyChanges,
        bool $collectRows,
        ?callable $onRow,
        mixed $rejectsHandle,
        array &$summary,
        array &$collectedRows,
    ): void {
        $winners = [];
        $lookupKeys = [];
        $preclassified = [];

        foreach ($batch as $idx => $item) {
            $line = $item['line'];
            $raw = $item['raw'];
            $validated = $this->validator->validate($raw);

            if (!$validated['valid']) {
                $preclassified[$idx] = [
                    'line' => $line,
                    'action' => RowAction::Skip,
                    'reason' => $validated['reason'],
                    'raw' => $raw,
                ];
                continue;
            }

            $key = hash('xxh128', $validated['email'] . "\0" . $validated['courseCode'], true);
            $entry = $seenInFile[$key];

            if ($entry[3]) {
                $preclassified[$idx] = [
                    'line' => $line,
                    'action' => RowAction::Conflict,
                    'reason' => ReasonCode::RoleConflictInFile,
                    'raw' => $raw,
                ];
                continue;
            }

            if ($line !== $entry[0]) {
                $reason = $validated['sourceUpdatedTs'] < $entry[2]
                    ? ReasonCode::StaleSource
                    : ReasonCode::DuplicateInFile;

                $preclassified[$idx] = [
                    'line' => $line,
                    'action' => RowAction::Skip,
                    'reason' => $reason,
                    'raw' => $raw,
                ];
                continue;
            }

            $winners[$idx] = ['line' => $line, 'raw' => $raw, 'data' => $validated];
            $lookupKeys[] = ['email' => $validated['email'], 'courseCode' => $validated['courseCode']];
        }

        $existingMap = $this->enrolmentService->findExistingBatch($lookupKeys);
        $seenBatchKeys = [];

        foreach ($batch as $idx => $item) {
            if (isset($preclassified[$idx])) {
                $entry = $preclassified[$idx];
                $this->emitRow(
                    $entry['line'],
                    $entry['action'],
                    $entry['reason'],
                    $entry['raw'],
                    $collectRows,
                    $onRow,
                    $rejectsHandle,
                    $summary,
                    $collectedRows,
                );
                continue;
            }

            $winner = $winners[$idx];
            $data = $winner['data'];
            $dbKey = $data['email'] . "\0" . $data['courseCode'];
            $existing = $existingMap[$dbKey] ?? null;

            [$action, $reason] = $this->classifyAgainstDatabase($data, $existing);

            if ($applyChanges) {
                $userId = $this->userService->upsert(
                    $data['email'],
                    $data['firstName'],
                    $data['lastName'],
                    $data['sourceUpdatedAtUtc'],
                );

                if ($action === RowAction::Create || $action === RowAction::Update) {
                    $this->enrolmentService->upsert(
                        $userId,
                        $data['courseCode'],
                        $data['role']->value,
                        $data['startsAtUtc'],
                        $data['endsAtUtc'],
                        $data['status']->value,
                        $data['sourceUpdatedAtUtc'],
                    );
                }

                $seenBatchKeys[] = [
                    'userId' => $userId,
                    'courseCode' => $data['courseCode'],
                ];
            }

            $this->emitRow(
                $winner['line'],
                $action,
                $reason,
                $winner['raw'],
                $collectRows,
                $onRow,
                $rejectsHandle,
                $summary,
                $collectedRows,
            );
        }

        if ($applyChanges && $seenBatchKeys !== []) {
            $this->enrolmentService->markSeenKeysBatch($seenBatchKeys);
        }
    }

    /**
     * @param array{
     *     email: string,
     *     firstName: string,
     *     lastName: string,
     *     courseCode: string,
     *     role: \EnrolmentSync\Domain\EnrolmentRole,
     *     startsAtUtc: string,
     *     endsAtUtc: string,
     *     status: \EnrolmentSync\Domain\EnrolmentStatus,
     *     sourceUpdatedAtUtc: string,
     *     sourceUpdatedTs: int
     * } $data
     * @param array<string, mixed>|null $existing
     * @return array{0: RowAction, 1: ReasonCode}
     */
    private function classifyAgainstDatabase(array $data, ?array $existing): array {
        if ($existing === null) {
            return [RowAction::Create, ReasonCode::Ok];
        }

        $dbUpdatedTs = strtotime((string) $existing['enrolment_source_updated_at']);
        if ($dbUpdatedTs !== false && $data['sourceUpdatedTs'] < $dbUpdatedTs) {
            return [RowAction::Skip, ReasonCode::StaleSource];
        }

        $dbStartsTs = strtotime((string) $existing['starts_at']);
        $dbEndsTs = strtotime((string) $existing['ends_at']);
        $newStartsTs = strtotime($data['startsAtUtc']);
        $newEndsTs = strtotime($data['endsAtUtc']);

        $enrolmentMatches = $existing['role'] === $data['role']->value
            && $existing['status'] === $data['status']->value
            && $dbStartsTs === $newStartsTs
            && $dbEndsTs === $newEndsTs;

        $dbUserUpdatedTs = strtotime((string) $existing['user_source_updated_at']);
        $userWillUpdate = ($dbUserUpdatedTs === false || $data['sourceUpdatedTs'] > $dbUserUpdatedTs)
            && (
                $existing['first_name'] !== $data['firstName']
                || $existing['last_name'] !== $data['lastName']
            );

        if ($enrolmentMatches && !$userWillUpdate) {
            return [RowAction::Unchanged, ReasonCode::Ok];
        }

        return [RowAction::Update, ReasonCode::Ok];
    }

    /**
     * @param array<string, string> $raw
     * @param callable(array{line: int, action: string, reason: string}): void|null $onRow
     * @param resource|false|null $rejectsHandle
     * @param array<string, int> $summary
     * @param list<array{line: int, action: string, reason: string}> $collectedRows
     */
    private function emitRow(
        int $line,
        RowAction $action,
        ReasonCode $reason,
        array $raw,
        bool $collectRows,
        ?callable $onRow,
        mixed $rejectsHandle,
        array &$summary,
        array &$collectedRows,
    ): void {
        $summary[$action->value]++;

        $result = [
            'line' => $line,
            'action' => $action->value,
            'reason' => $reason->value,
        ];

        if ($collectRows) {
            $collectedRows[] = $result;
        }

        if ($onRow !== null) {
            $onRow($result);
        }

        if (is_resource($rejectsHandle) && ($action === RowAction::Skip || $action === RowAction::Conflict)) {
            fputcsv($rejectsHandle, [
                $line,
                $action->value,
                $reason->value,
                $raw['email'] ?? '',
                $raw['first_name'] ?? '',
                $raw['last_name'] ?? '',
                $raw['course_code'] ?? '',
                $raw['role'] ?? '',
                $raw['starts_at'] ?? '',
                $raw['ends_at'] ?? '',
                $raw['status'] ?? '',
                $raw['source_updated_at'] ?? '',
            ], ',', '"', '');
        }
    }
}
