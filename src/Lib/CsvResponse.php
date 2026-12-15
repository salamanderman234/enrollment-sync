<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

final readonly class CsvResponse implements Response {
    public function __construct(
        public string $content,
        public string $filename = 'export.csv',
        public int $statusCode = 200,
    ) {
    }

    public function send(): void {
        $safeFilename = str_replace(['"', "\r", "\n"], '', $this->filename);

        http_response_code($this->statusCode);
        header('Content-Type: text/csv; charset=utf-8');
        header(sprintf('Content-Disposition: attachment; filename="%s"', $safeFilename));
        echo $this->content;
    }
}
