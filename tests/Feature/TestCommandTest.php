<?php

declare(strict_types=1);

it('fails when bunce is not the default mailer', function (): void {
    config()->set('mail.default', 'log');

    artisan('bunce:test')
        ->expectsOutputToContain('Bunce is not your default mailer')
        ->assertExitCode(1);
});

it('fails when no from address is configured', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', null);

    artisan('bunce:test')
        ->expectsOutputToContain('No from address is configured')
        ->assertExitCode(1);
});
