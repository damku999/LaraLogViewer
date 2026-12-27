<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Commands;

class PasswordCommand extends Command
{
    /** @var string */
    protected $signature = 'laravel-log-viewer:password';

    /** @var string */
    protected $description = 'Hash a password for the log viewer';

    public function handle(): int
    {
        $password = (string) $this->secret('Password for the log viewer (12 characters or more)');

        if (strlen($password) < 12) {
            $this->error('Use 12 characters or more.');

            return 1;
        }

        $this->info('Add this line to your .env file, with the quotes:');
        $this->line("WEBMONKS_LARAVEL_LOG_VIEWER_PASSWORD='".password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])."'");

        return 0;
    }
}
