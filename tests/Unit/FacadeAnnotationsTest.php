<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Facades\Bunce;

/**
 * @return array<string, list<string>> parameter names of every `@method static` line, keyed by method name
 */
function annotatedFacadeMethods(): array
{
    $docblock = (new ReflectionClass(Bunce::class))->getDocComment();

    if ($docblock === false) {
        return [];
    }

    preg_match_all('/^\s*\*\s*@method\s+static\s+\S+\s+(\w+)\((.*)\)\s*$/m', $docblock, $lines, PREG_SET_ORDER);

    $methods = [];

    foreach ($lines as $line) {
        preg_match_all('/\$(\w+)/', $line[2], $names);
        $methods[$line[1]] = $names[1];
    }

    return $methods;
}

/**
 * @return array<string, list<string>> parameter names of every public method of the `Manages*` traits, keyed by method name
 */
function publicConnectorMethods(): array
{
    $methods = [];

    foreach (class_uses(BunceConnector::class) ?: [] as $trait) {
        if (! str_starts_with(class_basename($trait), 'Manages')) {
            continue;
        }

        foreach ((new ReflectionClass($trait))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $methods[$method->getName()] = array_map(
                static fn (ReflectionParameter $parameter): string => $parameter->getName(),
                $method->getParameters(),
            );
        }
    }

    return $methods;
}

it('annotates every public connector method on the facade with its parameter names', function (): void {
    $annotated = annotatedFacadeMethods();
    $public = publicConnectorMethods();

    expect($public)->not->toBeEmpty();

    foreach ($public as $name => $parameters) {
        expect($annotated)->toHaveKey($name);
        expect($annotated[$name])->toBe($parameters);
    }
});

it('annotates no facade method the connector traits do not declare', function (): void {
    $stale = array_diff(array_keys(annotatedFacadeMethods()), array_keys(publicConnectorMethods()), ['send']);

    expect($stale)->toBe([]);
});

it('annotates the raw send method of the connector', function (): void {
    expect(annotatedFacadeMethods())->toHaveKey('send');
});
