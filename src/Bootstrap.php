<?php

declare(strict_types=1);

namespace EnrolmentSync;

use EnrolmentSync\Config\DatabaseConfig;
use EnrolmentSync\Database\Connection;
use EnrolmentSync\Database\SchemaManager;
use EnrolmentSync\Database\TransactionManager;
use EnrolmentSync\Repositories\EnrolmentRepository;
use EnrolmentSync\Repositories\ImportRunRepository;
use EnrolmentSync\Repositories\UserRepository;
use EnrolmentSync\Services\EnrolmentService;
use EnrolmentSync\Services\ImportService;
use EnrolmentSync\Services\UserService;
use PDO;

final readonly class Bootstrap {
    public PDO $connection;
    public SchemaManager $schemaManager;
    public TransactionManager $transactionManager;
    public UserRepository $userRepository;
    public EnrolmentRepository $enrolmentRepository;
    public ImportRunRepository $importRunRepository;
    public UserService $userService;
    public EnrolmentService $enrolmentService;
    public ImportService $importService;

    private function __construct(PDO $connection, string $rootDir, string $institutionTimezone) {
        $this->connection = $connection;
        $this->schemaManager = new SchemaManager($connection, $rootDir . '/database/schema.sql');
        $this->transactionManager = new TransactionManager($connection);
        $this->userRepository = new UserRepository($connection);
        $this->enrolmentRepository = new EnrolmentRepository($connection);
        $this->importRunRepository = new ImportRunRepository($connection);
        $this->userService = new UserService($this->userRepository);
        $this->enrolmentService = new EnrolmentService($this->enrolmentRepository);
        $this->importService = new ImportService(
            $this->userService,
            $this->enrolmentService,
            $this->importRunRepository,
            $this->transactionManager,
            $institutionTimezone,
        );
    }

    /**
     * @param array<string, mixed> $env
     */
    public static function create(array $env = [], ?string $rootDir = null): self {
        $resolvedRoot = $rootDir ?? dirname(__DIR__);
        $connection = Connection::create(DatabaseConfig::fromEnvironment($env));

        $tz = $env['APP_TIMEZONE'] ?? getenv('APP_TIMEZONE');
        $institutionTimezone = is_string($tz) && $tz !== '' ? $tz : 'Pacific/Auckland';

        return new self($connection, $resolvedRoot, $institutionTimezone);
    }
}
