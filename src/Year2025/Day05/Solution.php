<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day05;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Cafeteria: inclusive fresh ingredient ID ranges (possibly overlapping), a blank line,
 * then available ingredient IDs.
 * Silver counts the available IDs that fall into any fresh range; Gold counts every ID the ranges cover.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 3)]
#[TestCase(Part::Gold, 'Fixture01.txt', 14)]
#[Answer(Part::Silver, 712)]
#[Answer(Part::Gold, 332998283036769)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        [$ranges, $ids] = $this->parse($input);
        $merged = $this->merge($ranges);

        $fresh = 0;
        foreach ($ids as $id) {
            if ($this->isFresh($merged, $id)) {
                ++$fresh;
                $this->debug->line(\sprintf('%d fresh', $id));
            } else {
                $this->debug->line(\sprintf('%d spoiled', $id));
            }
        }

        return $fresh;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        [$ranges] = $this->parse($input);

        // Merged ranges don't overlap, so their lengths add up without counting any ID twice.
        $fresh = 0;
        foreach ($this->merge($ranges) as [$first, $last]) {
            $fresh += $last - $first + 1;
        }

        return $fresh;
    }

    /**
     * Sorted, non-overlapping ranges covering the same IDs. Touching ranges (3-5, 6-8) are joined too.
     *
     * @param list<array{int, int}> $ranges
     *
     * @return list<array{int, int}>
     */
    private function merge(array $ranges): array
    {
        sort($ranges);

        $merged = [];
        foreach ($ranges as [$first, $last]) {
            $top = \count($merged) - 1;
            if ($top >= 0 && $first <= $merged[$top][1] + 1) {
                $merged[$top][1] = max($merged[$top][1], $last);
            } else {
                $merged[] = [$first, $last];
            }
        }

        $this->debug->line(\sprintf('%d ranges merged into %d', \count($ranges), \count($merged)));

        return $merged;
    }

    /**
     * Binary search for the last merged range starting at or before the ID.
     *
     * @param list<array{int, int}> $merged
     */
    private function isFresh(array $merged, int $id): bool
    {
        $low = 0;
        $high = \count($merged) - 1;
        $candidate = -1;
        while ($low <= $high) {
            $mid = intdiv($low + $high, 2);
            if ($merged[$mid][0] <= $id) {
                $candidate = $mid;
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }

        return $candidate >= 0 && $id <= $merged[$candidate][1];
    }

    /**
     * @return array{list<array{int, int}>, list<int>} [fresh ranges as [first, last], available IDs]
     */
    private function parse(Input $input): array
    {
        $blocks = $input->blocks();
        if (2 !== \count($blocks)) {
            throw new \UnexpectedValueException(\sprintf('Expected 2 blocks, got %d', \count($blocks)));
        }

        $ranges = [];
        foreach ($blocks[0] as $line) {
            $line = trim($line);
            if (1 !== preg_match('/^(\d+)-(\d+)$/', $line, $m)) {
                throw new \UnexpectedValueException('Bad range: ' . $line);
            }
            if ((int) $m[1] > (int) $m[2]) {
                throw new \UnexpectedValueException('Reversed range: ' . $line);
            }
            $ranges[] = [(int) $m[1], (int) $m[2]];
        }

        $ids = [];
        foreach ($blocks[1] as $line) {
            $line = trim($line);
            if (1 !== preg_match('/^\d+$/', $line)) {
                throw new \UnexpectedValueException('Bad ingredient ID: ' . $line);
            }
            $ids[] = (int) $line;
        }

        return [$ranges, $ids];
    }
}
