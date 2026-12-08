<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Bunce\Laravel\BunceLaravelServiceProvider;
use Bunce\Laravel\Support\EnvironmentFile;
use Illuminate\Console\Command;
use RuntimeException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;

class InstallCommand extends Command
{
    protected $signature = 'bunce:install {--key= : The Bunce secret key} {--mailer : Set MAIL_MAILER=bunce} {--test : Send a test email without asking} {--no-test : Do not send a test email}';

    protected $description = 'Install the Bunce package: publish the config and set the secret key';

    public function handle(): int
    {
        $key = $this->secretKey();

        if ($key === null) {
            return self::FAILURE;
        }

        $this->publishConfig();

        if (! $this->writeSecretKey($key)) {
            return self::FAILURE;
        }

        $cached = $this->laravel->configurationIsCached();

        if ($this->shouldSetMailer()) {
            if (! $this->writeMailer()) {
                return self::FAILURE;
            }

            // The .env file is not read again in this process, so the test email needs these values from here.
            config()->set('mail.default', 'bunce');
        }

        if ($cached) {
            // The cached config does not read .env, so a test email would not show whether the new values work.
            $this->components->warn('Your configuration is cached, so the new values have no effect yet. Run php artisan config:clear (or config:cache again) to load them. No test email was sent.');

            return self::SUCCESS;
        }

        config()->set('bunce.secret_key', $key);

        if ($this->shouldSendTestEmail() && $this->sendTestEmail() !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->components->info('Bunce is installed.');

        return self::SUCCESS;
    }

    private function publishConfig(): void
    {
        $exists = is_file($this->laravel->configPath('bunce.php'));

        if ($exists && ! $this->confirmed('config/bunce.php already exists. Do you want to overwrite it?', false)) {
            $this->components->info('Kept your config/bunce.php.');

            return;
        }

        $this->callSilently('vendor:publish', [
            '--provider' => BunceLaravelServiceProvider::class,
            '--tag' => 'bunce-config',
            '--force' => $exists,
        ]);

        $this->components->info('Published config/bunce.php.');
    }

    /**
     * The --key option, else the answer of a hidden prompt. Null when there is no way to get a key.
     */
    private function secretKey(): ?string
    {
        $key = $this->option('key');

        if (is_string($key)) {
            $error = $this->secretKeyError(trim($key));

            if ($error !== null) {
                $this->components->error($error);

                return null;
            }

            return trim($key);
        }

        if (! $this->input->isInteractive()) {
            $this->components->error('Pass your secret key with --key when you run without interaction.');

            return null;
        }

        return trim(password(
            label: 'Enter your Bunce secret key',
            required: true,
            validate: fn (string $value): ?string => $this->secretKeyError(trim($value)),
        ));
    }

    /**
     * Asked once, unless --mailer already says yes. Without interaction only --mailer changes the mailer.
     */
    private function shouldSetMailer(): bool
    {
        if (config('mail.default') === 'bunce') {
            $this->components->info('MAIL_MAILER is already bunce.');

            return false;
        }

        if ($this->option('mailer') === true) {
            return true;
        }

        return $this->input->isInteractive()
            && confirm(label: 'Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', default: true);
    }

    private function sendTestEmail(): int
    {
        $exitCode = $this->call('bunce:test');

        if ($exitCode !== self::SUCCESS) {
            $this->components->warn('Your secret key and mailer are saved. Fix the problem, then run php artisan bunce:test.');
        }

        return $exitCode;
    }

    /**
     * Only when Bunce is the mailer. --no-test wins over --test; without either, the question is asked, and without
     * interaction no test email is sent.
     */
    private function shouldSendTestEmail(): bool
    {
        if ($this->option('no-test') === true || config('mail.default') !== 'bunce') {
            return false;
        }

        if ($this->option('test') === true) {
            return true;
        }

        return $this->input->isInteractive() && confirm(label: 'Do you want to send a test email now?', default: true);
    }

    private function writeMailer(): bool
    {
        $path = $this->laravel->environmentFilePath();

        try {
            (new EnvironmentFile($path))->set('MAIL_MAILER', 'bunce');
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage().' Set MAIL_MAILER=bunce in your environment yourself.');

            return false;
        }

        $this->components->info('Saved MAIL_MAILER=bunce to '.basename($path).'.');

        return true;
    }

    private function secretKeyError(#[\SensitiveParameter] string $key): ?string
    {
        if ($key === '') {
            return 'The secret key is required.';
        }

        // A line break in the key would let the rest of it become another line of the .env file.
        if (preg_match('/[\x00-\x1F\x7F]/', $key) === 1) {
            return 'The secret key must not contain control characters.';
        }

        return null;
    }

    private function writeSecretKey(#[\SensitiveParameter] string $key): bool
    {
        $path = $this->laravel->environmentFilePath();

        try {
            (new EnvironmentFile($path))->set('BUNCE_SECRET_KEY', $key);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage().' Add BUNCE_SECRET_KEY to your environment yourself.');

            return false;
        }

        $this->components->info('Saved BUNCE_SECRET_KEY to '.basename($path).'.');

        return true;
    }

    /**
     * Asks for a yes or no. Without interaction the answer is the default, and nothing is asked.
     */
    private function confirmed(string $label, bool $default): bool
    {
        return $this->input->isInteractive() ? confirm(label: $label, default: $default) : $default;
    }
}
