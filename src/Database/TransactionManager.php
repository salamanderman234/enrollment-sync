<?php

declare(strict_types=1);

namespace EnrolmentSync\Database;

use PDO;
use Throwable;

final readonly class TransactionManager {
    private const int IMPORT_ADVISORY_LOCK_KEY = 1001;

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInImportTransaction(callable $callback): mixed {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare('SELECT pg_advisory_xact_lock(:key)');
            $statement->bindValue(':key', self::IMPORT_ADVISORY_LOCK_KEY, PDO::PARAM_INT);
            $statement->execute();

            $result = $callback();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $e;
        }
    }
}
