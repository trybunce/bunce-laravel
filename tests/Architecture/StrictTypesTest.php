<?php

declare(strict_types=1);

arch('every class uses strict types', function (): void {
    expect(['Bunce\Laravel', 'Bunce\Laravel\Tests'])->toUseStrictTypes();
});
