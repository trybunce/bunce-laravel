<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Illuminate\Console\Command;

class TestCommand extends Command
{
    protected $signature = 'bunce:test {--to= : Recipient address}';

    protected $description = 'Send a test email through the Bunce mail transport';

    public function handle(): int
    {
        if (config('mail.default') !== 'bunce') {
            $this->components->error('Bunce is not your default mailer. Set MAIL_MAILER=bunce in your .env file (bunce:install does it for you).');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
