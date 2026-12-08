<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day08;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/*
 * Parameters that differ between Fixture and Puzzle Input:
 *   #[Defaults(size: 71)]                                      use AdventOfCode\Harness\Attribute\Defaults;
 *   #[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7])]
 * Accepted Answer, only after AoC accepted it:
 *   #[Answer(Part::Gold, '1234')]                              use AdventOfCode\Harness\Attribute\Answer;
 */

#[TestCase(Part::Silver, 'Fixture01.txt', 'dceacbed')]
#[TestCase(Part::Silver, 'Fixture02.txt', 'abcdeacbedccaedebcaecdebcaaccdebcdeaccdebbedeaccdeacbedeaccdceacbedeacc')]
#[TestCase(Part::Gold, 'Fixture01.txt', 'edebcaac')]
#[Answer(Part::Silver, 'tpnvcjwbjtbvcjtp')]
#[Answer(Part::Gold, 'vbtjwbpnjcjwbpnv')]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $instruction = $this->parseInput($input);
        $seed = $this->extendSeed($instruction['seed'], $instruction['start'] + $instruction['length']);


        return substr($seed, $instruction['start'] - 1, $instruction['length']);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $instruction = $this->parseInput($input);
        $instruction['start'] += 100000000000000;

        $password = '';
        for ($i = 0; $i < $instruction['length']; $i++) {
            $password .= $this->letterAt($instruction['seed'], $instruction['start'] - 1 + $i);
        }

        return $password;
    }

    /**
     * Letter at 0-based $position of the extended string, without building the string: every letter
     * past the seed is a copy of an earlier one, so follow the copies back until the position is in the seed.
     */
    private function letterAt(string $seed, int $position): string
    {
        $seedLength = strlen($seed);
        while ($position >= $seedLength) {
            $offset = $position - $seedLength;
            $step = $this->stepFor($offset);
            $inBlock = $offset - intdiv($step * ($step - 1), 2);
            // Step N's block is positions N-1 … 2N-2 reversed, so its j-th letter came from 2N-2-j.
            $position = 2 * $step - 2 - $inBlock;
            $this->debug->line(sprintf('  step %d, letter %d of its block -> position %d', $step, $inBlock, $position));
        }

        return $seed[$position];
    }

    /**
     * The step N that wrote the letter $offset letters past the seed. Step N's block starts after
     * 1 + 2 + … + (N-1) = N(N-1)/2 copied letters, so N(N-1)/2 <= $offset < N(N+1)/2.
     * The quadratic formula gives N; float sqrt can be off by one this far out, so nudge it.
     */
    private function stepFor(int $offset): int
    {
        $step = (int) ((sqrt(8 * $offset + 1) - 1) / 2) + 1;
        while (intdiv($step * ($step - 1), 2) > $offset) {
            $step--;
        }
        while (intdiv($step * ($step + 1), 2) <= $offset) {
            $step++;
        }

        return $step;
    }

    private function extendSeed(string $seed, int $length): string
    {
        $position = 0;
        $copyCount = 1;
        do {
            $seed .= strrev(substr($seed, $position, $copyCount));
            $copyCount++;
            $position++;
        } while (strlen($seed) < $length);

        return $seed;
    }


    /**
     * The three lines of the input, in this order. `start` is 1-based, as in the puzzle
     * (start 60 = the 60th letter = string offset 59).
     *
     * @return array{seed: string, start: int, length: int}
     */
    private function parseInput(Input $input): array
    {
        $pattern = '/^Seed: ([A-Za-z]+)\s+Password start: (\d+)\s+Password length: (\d+)$/';
        if (1 !== preg_match($pattern, trim($input->raw()), $m)) {
            throw new \UnexpectedValueException('Bad data: ' . $input->raw());
        }

        return ['seed' => $m[1], 'start' => (int)$m[2], 'length' => (int)$m[3]];
    }
}
