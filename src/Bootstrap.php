<?php

declare(strict_types=1);

namespace EnrolmentSync;

use EnrolmentSync\Config\DatabaseConfig;
use EnrolmentSync\Database\Connection;
use EnrolmentSync\Database\SchemaManager;
use EnrolmentSync\Database\TransactionManager;
use EnrolmentSync\Repositories\EnrolmentRepository;
use EnrolmentSync\Repositories\UserRepository;
use EnrolmentSync\Services\DataService;
use PDO;

final readonly class Bootstrap {
    public PDO $connection;
    public SchemaManager $schemaManager;
    public TransactionManager $transactionManager;
    public UserRepository $userRepository;
    public EnrolmentRepository $enrolmentRepository;
    public DataService $dataService;

    private function __construct(PDO $connection, string $rootDir) {
        $this->connection = $connection;
        $this->schemaManager = new SchemaManager($connection, $rootDir . '/database/schema.sql');
        $this->transactionManager = new TransactionManager($connection);
        $this->userRepository = new UserRepository($connection);
        $this->enrolmentRepository = new EnrolmentRepository($connection);
        $this->dataService = new DataService($this->enrolmentRepository);
    }

    /**
     * @param array<string, mixed> $env
     */
    public static function create(array $env = [], ?string $rootDir = null): self {
        $resolvedRoot = $rootDir ?? dirname(__DIR__);
        $connection = Connection::create(DatabaseConfig::fromEnvironment($env));

        return new self($connection, $resolvedRoot);
    }
}
