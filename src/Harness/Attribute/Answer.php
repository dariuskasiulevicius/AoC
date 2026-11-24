<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Attribute;

use AdventOfCode\Harness\Part;

/**
 * The answer AoC accepted for a Part on the Puzzle Input.
 * Record it only after AoC has accepted it.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class Answer
{
    public function __construct(
        public Part $part,
        public int|string $answer,
    ) {
    }
}
