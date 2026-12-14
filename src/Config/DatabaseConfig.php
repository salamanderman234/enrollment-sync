<?php

declare(strict_types=1);

namespace EnrolmentSync\Config;

final readonly class DatabaseConfig
{
    public function __construct(
        public string $host,
        public int $port,
        public string $name,
        public string $user,
        public string $password,
    ) {
    }

    /**
     * @param array<string, mixed> $env
     */
    public static function fromEnvironment(array $env = []): self
    {
        $get = static function (string $key, string $default) use ($env): string {
            if (array_key_exists($key, $env) && is_string($env[$key]) && $env[$key] !== '') {
                return $env[$key];
            }

            $value = getenv($key);
            if ($value !== false && $value !== '') {
                return $value;
            }

            return $default;
        };

        return new self(
            host: $get('DB_HOST', '127.0.0.1'),
            port: (int) $get('DB_PORT', '5432'),
            name: $get('DB_NAME', 'sync'),
            user: $get('DB_USER', 'sync'),
            password: $get('DB_PASSWORD', 'sync'),
        );
    }

    public function dsn(): string
    {
        return sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $this->host,
            $this->port,
            $this->name,
        );
    }
}
