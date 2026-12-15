<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use Generator;
use RuntimeException;

final class CsvReader {
    private const array REQUIRED_COLUMNS = [
        'email',
        'first_name',
        'last_name',
        'course_code',
        'role',
        'starts_at',
        'ends_at',
        'status',
        'source_updated_at',
    ];

    /**
     * Streams data rows as [1-based data line number, associative row].
     *
     * @return Generator<int, array<string, string>>
     */
    public function read(string $filePath): Generator {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException(sprintf('CSV file not found or unreadable: %s', $filePath));
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException(sprintf('Failed to open CSV file: %s', $filePath));
        }

        try {
            $rawHeader = fgetcsv($handle, 0, ',', '"', '');
            if (!is_array($rawHeader) || $rawHeader === [null]) {
                throw new RuntimeException('CSV file is empty or missing header row.');
            }

            $headers = array_map(
                static fn (?string $col): string => trim(ltrim((string) $col, "\xEF\xBB\xBF")),
                $rawHeader,
            );

            $missing = array_diff(self::REQUIRED_COLUMNS, $headers);
            if ($missing !== []) {
                throw new RuntimeException(
                    'CSV is missing required columns: ' . implode(', ', $missing),
                );
            }

            $headerCount = count($headers);
            $dataLine = 0;

            while (($rawRow = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($rawRow === [null]) {
                    continue;
                }

                $dataLine++;
                $assoc = [];
                for ($i = 0; $i < $headerCount; $i++) {
                    $assoc[$headers[$i]] = isset($rawRow[$i]) ? (string) $rawRow[$i] : '';
                }

                yield $dataLine => $assoc;
            }
        } finally {
            fclose($handle);
        }
    }
}
