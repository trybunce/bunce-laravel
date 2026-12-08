<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

use function Laravel\Prompts\text;

class TestCommand extends Command
{
    protected $signature = 'bunce:test {--to= : Recipient address}';

    protected $description = 'Send a test email through the Bunce mail transport';

    private const INVALID_RECIPIENT = 'The recipient is not a valid email address.';

    public function handle(): int
    {
        // The email goes through the bunce mailer by name, so Bunce does not have to be the default mailer.
        if (! is_array(config('mail.mailers.bunce'))) {
            $this->components->error('The bunce mailer is not configured. Add it to the mailers in config/mail.php with the bunce transport.');

            return self::FAILURE;
        }

        $from = config('mail.from.address');

        if (! is_string($from) || trim($from) === '') {
            $this->components->error('No from address is configured. Set MAIL_FROM_ADDRESS in your .env file.');

            return self::FAILURE;
        }

        $recipient = $this->recipient($from);

        if (! $this->isEmailAddress($recipient)) {
            $this->components->error(self::INVALID_RECIPIENT);

            return self::FAILURE;
        }

        try {
            $this->sendTestEmail($recipient);
        } catch (Exception $exception) {
            $this->components->error('Failed to send the test email: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Test email sent to '.$recipient.'.');

        return self::SUCCESS;
    }

    /**
     * The --to address, else the answer of a prompt when the command is interactive, else the from address.
     */
    private function recipient(string $from): string
    {
        $to = $this->option('to');

        if (is_string($to) && $to !== '') {
            return $to;
        }

        if (! $this->input->isInteractive()) {
            return $from;
        }

        return text(
            label: 'Where should the test email be sent?',
            default: $from,
            required: true,
            validate: fn (string $value): ?string => $this->isEmailAddress($value) ? null : self::INVALID_RECIPIENT,
        );
    }

    private function isEmailAddress(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function sendTestEmail(string $recipient): void
    {
        $text = 'This is a test email from your Laravel application, sent through the Bunce mail transport.';

        Mail::mailer('bunce')->html('<p>'.$text.'</p>', function (Message $message) use ($recipient, $text): void {
            $message->to($recipient)->subject('Bunce test email')->text($text);
        });
    }
}
