<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day01;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Secret Entrance: a dial 0–99 starts at 50.
 * Silver counts rotations that leave it at 0; Gold counts every click that lands on 0.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 3)]
#[TestCase(Part::Gold, 'Fixture01.txt', 6)]
#[TestCase(Part::Gold, 'Fixture02.txt', 10)]
#[Answer(Part::Silver, 1007)]
#[Answer(Part::Gold, 5820)]
final class Solution extends AbstractSolution
{
    private const int DIAL_SIZE = 100;
    private const int START = 50;

    public function silver(Input $input, Params $params): int|string|null
    {
        $position = self::START;
        $zeros = 0;
        foreach ($this->parse($input) as $rotation) {
            $position = $this->turn($position, $rotation);
            if (0 === $position) {
                ++$zeros;
            }
            $this->debug->line(\sprintf('%+d -> %d', $rotation, $position));
        }

        return $zeros;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $position = self::START;
        $zeros = 0;
        foreach ($this->parse($input) as $rotation) {
            $clicks = abs($rotation);
            // Turning right n clicks from p lands on 0 floor((p + n) / 100) times;
            // turning left from p is the mirror image: turning right from (100 - p) % 100.
            $offset = $rotation >= 0 ? $position : (self::DIAL_SIZE - $position) % self::DIAL_SIZE;
            $hits = intdiv($offset + $clicks, self::DIAL_SIZE);
            $zeros += $hits;
            $position = $this->turn($position, $rotation);
            $this->debug->line(\sprintf('%+d -> %d (%d at 0)', $rotation, $position, $hits));
        }

        return $zeros;
    }

    private function turn(int $position, int $rotation): int
    {
        return (($position + $rotation) % self::DIAL_SIZE + self::DIAL_SIZE) % self::DIAL_SIZE;
    }

    /**
     * Rotations as signed click counts: L = negative, R = positive.
     *
     * @return list<int>
     */
    private function parse(Input $input): array
    {
        $rotations = [];
        foreach ($input as $line) {
            $clicks = (int) substr($line, 1);
            $rotations[] = match ($line[0]) {
                'L' => -$clicks,
                'R' => $clicks,
                default => throw new \UnexpectedValueException('Bad rotation: ' . $line),
            };
        }

        return $rotations;
    }
}
