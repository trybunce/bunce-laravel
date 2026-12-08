<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Support\PathSegment;

it('encodes reserved characters', function (string $value, string $expected): void {
    expect(PathSegment::encode($value, 'customer id'))->toBe($expected);
})->with([
    'plain id' => ['cus_123-abc.DEF~x', 'cus_123-abc.DEF~x'],
    'space and at sign' => ['a b@c', 'a%20b%40c'],
    'question mark and hash' => ['a?b#c', 'a%3Fb%23c'],
    'percent' => ['100%', '100%25'],
    'encoded slash stays encoded' => ['a%2Fb', 'a%252Fb'],
    'plus and ampersand' => ['a+b&c=d', 'a%2Bb%26c%3Dd'],
    'backslash' => ['a\\b', 'a%5Cb'],
    'unicode' => ['café', 'caf%C3%A9'],
    'dots inside a value' => ['a..b', 'a..b'],
    'three dots' => ['...', '...'],
]);

it('rejects empty path segments', function (string $value): void {
    expect(fn (): string => PathSegment::encode($value, 'customer id'))
        ->toThrow(InvalidPathSegmentException::class, 'The customer id must not be empty.');
})->with([
    'empty' => [''],
    'space' => [' '],
    'tabs and newlines' => ["\t\n "],
]);

it('names the value in the message', function (): void {
    expect(fn (): string => PathSegment::encode('', 'segment id'))
        ->toThrow(InvalidPathSegmentException::class, 'The segment id must not be empty.');
});

it('is a bunce exception', function (): void {
    expect(new InvalidPathSegmentException('x'))->toBeInstanceOf(BunceException::class);
});

it('rejects dot path segments', function (string $value): void {
    expect(fn (): string => PathSegment::encode($value, 'template id'))
        ->toThrow(InvalidPathSegmentException::class, 'The template id must not be a dot segment.');
})->with([
    'single dot' => ['.'],
    'double dot' => ['..'],
]);

it('rejects path segments that contain a slash', function (string $value): void {
    expect(fn (): string => PathSegment::encode($value, 'event id'))
        ->toThrow(InvalidPathSegmentException::class, 'The event id must not contain a slash.');
})->with([
    'inner slash' => ['a/b'],
    'leading slash' => ['/a'],
    'trailing slash' => ['a/'],
    'only a slash' => ['/'],
    'traversal' => ['../admin'],
    'slash with dots' => ['a/../b'],
]);
