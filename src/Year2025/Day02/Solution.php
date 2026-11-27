<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day02;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Gift Shop: comma-separated product ID ranges.
 * Silver sums every ID made of some digit sequence repeated exactly twice (55, 6464, 123123);
 * Gold sums every ID made of some digit sequence repeated at least twice (111, 565656, 2121212121).
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 1227775554)]
#[TestCase(Part::Gold, 'Fixture01.txt', 4174379265)]
#[Answer(Part::Silver, 38310256125)]
#[Answer(Part::Gold, 58961152806)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $sum = 0;
        foreach ($this->parse($input) as [$first, $last]) {
            foreach ($this->splitByLength($first, $last) as [$digits, $low, $high]) {
                if (0 === $digits % 2) {
                    $sum += $this->sumRepeating($low, $high, $digits, intdiv($digits, 2));
                }
            }
        }

        return $sum;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $sum = 0;
        foreach ($this->parse($input) as [$first, $last]) {
            foreach ($this->splitByLength($first, $last) as [$digits, $low, $high]) {
                // 222222 is a 1-, 2- and 3-digit block repeated, so summing per block length would
                // count it three times. Count each ID once, under its shortest block: a d-digit block
                // repeated also covers every ID whose shortest block length divides d, so subtract those.
                $shortest = [];
                foreach ($this->properDivisors($digits) as $block) {
                    $blockSum = $this->sumRepeating($low, $high, $digits, $block);
                    foreach ($shortest as $smaller => $smallerSum) {
                        if (0 === $block % $smaller) {
                            $blockSum -= $smallerSum;
                        }
                    }
                    $shortest[$block] = $blockSum;
                }
                $sum += array_sum($shortest);
            }
        }

        return $sum;
    }

    /**
     * Sum of the IDs in [low, high] — all of them `digits` long — that are one `block`-digit
     * sequence repeated digits/block times.
     *
     * Such an ID is h · R, where h is the block (exactly `block` digits, no leading zero) and
     * R = 1 0…0 1 0…0 1 (the 1s `block` apart) = (10^digits − 1) / (10^block − 1).
     * The matching h values form a contiguous run, so their IDs add up as an arithmetic series.
     */
    private function sumRepeating(int $low, int $high, int $digits, int $block): int
    {
        $multiplier = intdiv(10 ** $digits - 1, 10 ** $block - 1);
        $from = max(10 ** ($block - 1), intdiv($low + $multiplier - 1, $multiplier));
        $to = min(10 ** $block - 1, intdiv($high, $multiplier));
        if ($from > $to) {
            return 0;
        }

        $this->debug->line(\sprintf(
            '%d-%d: %d-digit blocks, %d..%d',
            $low,
            $high,
            $block,
            $from * $multiplier,
            $to * $multiplier,
        ));

        return $multiplier * intdiv(($from + $to) * ($to - $from + 1), 2);
    }

    /**
     * Splits [first, last] into sub-ranges whose IDs all have the same number of digits.
     *
     * @return \Generator<int, array{int, int, int}> [digits, low, high]
     */
    private function splitByLength(int $first, int $last): \Generator
    {
        for ($digits = \strlen((string) $first); $digits <= \strlen((string) $last); ++$digits) {
            yield [$digits, max($first, 10 ** ($digits - 1)), min($last, 10 ** $digits - 1)];
        }
    }

    /**
     * Divisors of n smaller than n, ascending.
     *
     * @return list<int>
     */
    private function properDivisors(int $n): array
    {
        $divisors = [];
        for ($d = 1; $d < $n; ++$d) {
            if (0 === $n % $d) {
                $divisors[] = $d;
            }
        }

        return $divisors;
    }

    /**
     * Ranges as [first, last]. Whitespace and a trailing comma are tolerated.
     *
     * @return list<array{int, int}>
     */
    private function parse(Input $input): array
    {
        $ranges = [];
        foreach (explode(',', $input->raw()) as $range) {
            $range = trim($range);
            if ('' === $range) {
                continue;
            }
            if (1 !== preg_match('/^(\d+)-(\d+)$/', $range, $m)) {
                throw new \UnexpectedValueException('Bad range: ' . $range);
            }
            $ranges[] = [(int) $m[1], (int) $m[2]];
        }

        return $ranges;
    }
}
