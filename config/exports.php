<?php

return [
    'complaints' => [
        /*
         * Requests that produce up to this many complaint rows are streamed
         * synchronously. Larger exports are queued to the detached
         * `exports:complaints` CLI worker so the web request stays well below
         * PHP-FPM's and Nginx's request timeouts.
         */
        'sync_limit' => (int) env('COMPLAINT_EXPORT_SYNC_LIMIT', 2000),

        /*
         * Maximum rows a single PDF export can contain. Derived dynamically
         * from the average complaints per active year + 5,000 buffer
         * (see ComplaintExportLimit).
         */
        'pdf_limit' => (int) env('COMPLAINT_EXPORT_PDF_LIMIT', \App\Services\Export\ComplaintExportLimit::rowLimit()),

        /*
         * Finished export files are kept for this many hours before the
         * `exports:prune` command removes them.
         */
        'retention_hours' => (int) env('COMPLAINT_EXPORT_RETENTION_HOURS', 24),

        /*
         * CLI binary used to spawn the detached export worker. PHP-FPM's
         * PHP_BINARY points at php-fpm, so an explicit CLI path is required.
         */
        'php_cli_binary' => env('COMPLAINT_EXPORT_PHP_CLI', '/usr/bin/php'),
    ],
];
