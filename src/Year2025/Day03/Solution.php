<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day03;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Lobby: each line is a bank of batteries rated 1–9.
 * Each bank turns on a fixed number of batteries (order kept) for its largest joltage; the banks are summed.
 * Silver turns on two batteries per bank, Gold twelve.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 357)]
#[TestCase(Part::Gold, 'Fixture01.txt', 3121910778619)]
#[Answer(Part::Silver, 17142)]
#[Answer(Part::Gold, 169935154100102)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        return $this->totalJoltage($input, 2);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return $this->totalJoltage($input, 12);
    }

    private function totalJoltage(Input $input, int $count): int
    {
        $total = 0;
        foreach ($this->parse($input) as $bank) {
            $total += $this->maxJoltage($bank, $count);
        }

        return $total;
    }

    /**
     * Largest number formed by `count` of the bank's digits, kept in order.
     *
     * Greedy, one digit at a time: take the largest digit that still leaves enough batteries
     * after it for the remaining picks, and the leftmost one on ties, which keeps the most
     * choice for the later digits.
     */
    private function maxJoltage(string $bank, int $count): int
    {
        $length = \strlen($bank);
        if ($length < $count) {
            throw new \UnexpectedValueException(\sprintf('Bank %s has fewer than %d batteries', $bank, $count));
        }

        $digits = '';
        $start = 0;
        for ($left = $count; $left > 0; --$left) {
            $best = $start;
            for ($i = $start + 1; $i <= $length - $left; ++$i) {
                if ($bank[$i] > $bank[$best]) {
                    $best = $i;
                }
            }
            $digits .= $bank[$best];
            $start = $best + 1;
        }

        $this->debug->line(\sprintf('%s -> %s', $bank, $digits));

        return (int) $digits;
    }

    /**
     * @return list<string>
     */
    private function parse(Input $input): array
    {
        $banks = [];
        foreach ($input as $line) {
            $line = trim($line);
            if (1 !== preg_match('/^[1-9]+$/', $line)) {
                throw new \UnexpectedValueException('Bad bank: ' . $line);
            }
            $banks[] = $line;
        }

        return $banks;
    }
}
