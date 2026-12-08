<?php

declare(strict_types=1);

it('registers the provider and facade for package discovery', function (): void {
    $manifest = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect(data_get($manifest, 'extra.laravel'))->toBe([
        'providers' => ['Bunce\\Laravel\\BunceLaravelServiceProvider'],
        'aliases' => ['Bunce' => 'Bunce\\Laravel\\Facades\\Bunce'],
    ]);
});
