<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

use AdventOfCode\Toolkit\Input;

/**
 * Runs one Part of a Solution on one input file and times it.
 */
final readonly class PartRun
{
    private function __construct(
        public int|string|null $answer,
        public float $seconds,
    ) {
    }

    public static function execute(AbstractSolution $solution, Part $part, string $file, Params $params): self
    {
        $input = Input::fromFile($file);
        $start = hrtime(true);
        $answer = match ($part) {
            Part::Silver => $solution->silver($input, $params),
            Part::Gold => $solution->gold($input, $params),
        };

        return new self($answer, (hrtime(true) - $start) / 1e9);
    }

    public function isPending(): bool
    {
        return null === $this->answer;
    }

    public function matches(int|string $expected): bool
    {
        return (string) $expected === (string) $this->answer;
    }
}
