<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Bunce\Laravel\BunceLaravelServiceProvider;
use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'bunce:install {--key= : The Bunce secret key} {--mailer : Set MAIL_MAILER=bunce} {--no-test : Do not send a test email}';

    protected $description = 'Install the Bunce package: publish the config and set the secret key';

    public function handle(): int
    {
        $this->callSilently('vendor:publish', [
            '--provider' => BunceLaravelServiceProvider::class,
            '--tag' => 'bunce-config',
        ]);

        $this->components->info('Published config/bunce.php.');

        return self::SUCCESS;
    }
}
