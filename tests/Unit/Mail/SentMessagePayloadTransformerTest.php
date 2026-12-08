<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Bunce\Laravel\Mail\SentMessagePayloadTransformer;
use Bunce\Laravel\Tests\Support\MailMessages;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

it('turns an html email into one SendEmailData', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html('<p>Hi Ada</p>');

    $payloads = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');

    expect($payloads)->toHaveCount(1)
        ->and($payloads[0])->toBeInstanceOf(SendEmailData::class)
        ->and($payloads[0]->toArray())->toEqual([
            'sender_email' => 'hello@example.test',
            'sender_name' => 'hello@example.test',
            'email' => 'ada@example.test',
            'message_type' => 'transactional',
            'subject' => 'Welcome',
            'html' => '<p>Hi Ada</p>',
            'variables' => new stdClass,
        ]);
});

it('rejects a message that is not an email', function (): void {
    $sent = new SentMessage(new RawMessage('raw'), new Envelope(new Address('hello@example.test'), [new Address('ada@example.test')]));

    (new SentMessagePayloadTransformer)->transform($sent, 'transactional');
})->throws(TransportException::class, 'The Bunce mailer can only send emails.');

it('maps a plain text email to the text field and leaves html out', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->text('Hi Ada');

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional')[0];

    expect($payload->text)->toBe('Hi Ada')
        ->and($payload->html)->toBeNull()
        ->and($payload->toArray())->not->toHaveKey('html');
});

it('keeps both parts of a multipart email', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->text('Hi Ada')
        ->html('<p>Hi Ada</p>');

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional')[0];

    expect($payload->text)->toBe('Hi Ada')
        ->and($payload->html)->toBe('<p>Hi Ada</p>');
});

it('uses the name of the sender as the sender name', function (): void {
    $email = (new Email)
        ->from(new Address('hello@example.test', 'Example Team'))
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional')[0];

    expect($payload->senderEmail)->toBe('hello@example.test')
        ->and($payload->senderName)->toBe('Example Team');
});

it('builds one payload per To address in order', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test', new Address('grace@example.test', 'Grace'), 'linus@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    $payloads = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');

    expect($payloads)->toHaveCount(3)
        ->and(array_map(fn ($payload): string => $payload->email, $payloads))
        ->toBe(['ada@example.test', 'grace@example.test', 'linus@example.test'])
        ->and($payloads[1]->subject)->toBe('Welcome');
});

it('rejects an email without a subject', function (?string $subject): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->html('<p>Hi</p>');

    if ($subject !== null) {
        $email->subject($subject);
    }

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->with([[null], [''], ['   ']])->throws(TransportException::class, 'The Bunce mailer needs a subject.');

it('rejects an email with cc recipients', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->cc('grace@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer does not support cc recipients.');

it('rejects an email with bcc recipients', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->bcc('grace@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer does not support bcc recipients.');

it('rejects an email with an attachment', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Invoice')
        ->html('<p>Attached</p>')
        ->attach('invoice body', 'invoice.txt', 'text/plain');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer does not support attachments.');

it('rejects an email with an inline attachment', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Logo')
        ->html('<img src="cid:logo">')
        ->embed('png bytes', 'logo', 'image/png');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer does not support attachments.');

it('rejects an email without a To address', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->bcc('grace@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer needs a To address.');

it('rejects an email without a From address', function (): void {
    $email = (new Email)
        ->sender('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer needs a From address.');

it('rejects an email without a body', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html('');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer needs an html or a text body.');

it('passes null for an empty part, never an empty string', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->text('')
        ->html('<p>Hi</p>');

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional')[0];

    expect($payload->text)->toBeNull()
        ->and($payload->toArray())->not->toHaveKey('text')
        ->and($payload->toArray()['html'])->toBe('<p>Hi</p>');
});

it('reads a body given as a stream', function (): void {
    $stream = fopen('php://memory', 'r+');
    assert($stream !== false);
    fwrite($stream, '<p>Streamed</p>');
    rewind($stream);

    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html($stream);

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional')[0];

    expect($payload->html)->toBe('<p>Streamed</p>');
});

it('sends the message type it is given', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->subject('Offer')
        ->html('<p>Hi</p>');

    $payload = (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'marketing')[0];

    expect($payload->messageType)->toBe('marketing');
});

it('rejects an email with a Reply-To address', function (): void {
    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test')
        ->replyTo('support@example.test')
        ->subject('Question')
        ->html('<p>Hi</p>');

    (new SentMessagePayloadTransformer)->transform(MailMessages::sent($email), 'transactional');
})->throws(TransportException::class, 'The Bunce mailer does not support Reply-To addresses.');
