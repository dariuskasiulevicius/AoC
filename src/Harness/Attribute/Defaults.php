<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Attribute;

/**
 * Default Parameters for the Puzzle Input, given as named arguments:
 * `#[Defaults(size: 71, limit: 1024)]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Defaults
{
    /** @var array<array-key, mixed> */
    public array $params;

    public function __construct(mixed ...$params)
    {
        $this->params = $params;
    }
}
