<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

final readonly class UploadedFile
{
    public function __construct(
        public string $name,
        public string $type,
        public string $tmpPath,
        public int $error,
        public int $size,
    ) {
    }

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK && $this->tmpPath !== '';
    }
}
