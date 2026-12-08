<?php

declare(strict_types=1);

arch('no debugging statements are left in the code', function (): void {
    expect(['dd', 'ddd', 'die', 'dump', 'ray', 'sleep', 'var_dump'])->not->toBeUsed();
});
