<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Attribute;

use AdventOfCode\Harness\Part;

/**
 * A Fixture paired with a Part, the expected answer and Parameter overrides.
 * `$expected = null` means the expected answer is not filled in yet (reported as pending).
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class TestCase
{
    /**
     * @param array<string, mixed> $params overrides for the Solution's #[Defaults]
     */
    public function __construct(
        public Part $part,
        public string $fixture,
        public int|string|null $expected,
        public array $params = [],
    ) {
    }
}
