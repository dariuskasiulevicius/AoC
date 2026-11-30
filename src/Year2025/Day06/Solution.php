<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day06;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Trash Compactor: a worksheet of problems side by side, separated by all-space columns.
 * Each problem is a column of numbers with its operator (+ or *) on the bottom row.
 * Silver reads each row of a problem as one number; Gold reads each column as one number
 * (digits top to bottom, columns right to left). Both sum all the problems' results.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 4277556)]
#[TestCase(Part::Gold, 'Fixture01.txt', 3263827)]
#[Answer(Part::Silver, 6169101504608)]
#[Answer(Part::Gold, 10442199710797)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $total = 0;
        foreach ($this->problems($input) as [$rows, $operator]) {
            $numbers = array_map($this->number(...), $rows);
            $total += $this->solve($numbers, $operator);
        }

        return $total;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $total = 0;
        foreach ($this->problems($input) as [$rows, $operator]) {
            $numbers = [];
            for ($column = \strlen($rows[0]) - 1; $column >= 0; --$column) {
                $digits = '';
                foreach ($rows as $row) {
                    $digits .= $row[$column];
                }
                $numbers[] = $this->number($digits);
            }
            $total += $this->solve($numbers, $operator);
        }

        return $total;
    }

    /**
     * A number written with alignment spaces around it, but none inside.
     */
    private function number(string $text): int
    {
        $digits = trim($text);
        if (1 !== preg_match('/^\d+$/', $digits)) {
            throw new \UnexpectedValueException(\sprintf('Bad number "%s"', $text));
        }

        return (int) $digits;
    }

    /**
     * @param list<int> $numbers
     */
    private function solve(array $numbers, string $operator): int
    {
        $result = match ($operator) {
            '+' => array_sum($numbers),
            '*' => array_product($numbers),
        };
        if (!\is_int($result)) {
            throw new \OverflowException(\sprintf('%s overflows an int', implode(" {$operator} ", $numbers)));
        }

        $this->debug->line(\sprintf('%s = %d', implode(" {$operator} ", $numbers), $result));

        return $result;
    }

    /**
     * Problems left to right, each as its number rows and its operator. A number row is the
     * problem's slice of that line, alignment spaces kept.
     *
     * @return list<array{list<string>, string}>
     */
    private function problems(Input $input): array
    {
        $lines = $input->lines();
        if (\count($lines) < 2) {
            throw new \UnexpectedValueException('Worksheet needs number rows and an operator row');
        }

        // Lines can differ in length (trailing spaces trimmed), so pad them to a full grid.
        $width = max(array_map('strlen', $lines));
        $lines = array_map(static fn (string $line): string => str_pad($line, $width), $lines);

        $problems = [];
        $start = 0;
        for ($column = 0; $column <= $width; ++$column) {
            if ($column < $width && !$this->isBlankColumn($lines, $column)) {
                continue;
            }
            if ($column > $start) {
                $problems[] = $this->problem($lines, $start, $column - $start);
            }
            $start = $column + 1;
        }

        return $problems;
    }

    /**
     * @param list<string> $lines
     *
     * @return array{list<string>, string}
     */
    private function problem(array $lines, int $start, int $length): array
    {
        $slices = array_map(static fn (string $line): string => substr($line, $start, $length), $lines);
        $operator = trim(array_pop($slices));
        if ('+' !== $operator && '*' !== $operator) {
            throw new \UnexpectedValueException(\sprintf('Bad operator "%s" at column %d', $operator, $start));
        }

        return [$slices, $operator];
    }

    /**
     * @param list<string> $lines
     */
    private function isBlankColumn(array $lines, int $column): bool
    {
        foreach ($lines as $line) {
            if (' ' !== $line[$column]) {
                return false;
            }
        }

        return true;
    }
}
