<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day01;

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

#[TestCase(Part::Silver, 'Fixture01.txt', 186276)]
#[TestCase(Part::Gold, 'Fixture01.txt', 193050)]
#[Answer(Part::Silver, 208811148)]
#[Answer(Part::Gold, 36672000)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $frequency = $this->getFrequency($input);
        arsort($frequency);

        return $this->extracted($frequency);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $frequency = $this->getFrequency($input);
        asort($frequency);

        return $this->extracted($frequency);
    }

    /**
     * @param Input $input
     * @return int[]
     */
    public function getFrequency(Input $input): array
    {
        $lines = $input->lines();
        $frequency = [];
        foreach ($lines as $number) {
            if (isset($frequency[$number])) {
                $frequency[$number]++;
            } else {
                $frequency[$number] = 1;
            }
        }

        return $frequency;
    }

    /**
     * @param int[] $frequency
     */
    public function extracted(array $frequency): int
    {
        $this->debug->dump($frequency);
        reset($frequency);
        $res = key($frequency);
        $this->debug->line((string)$res);
        for ($i = 1; $i <= 2; $i++) {
            next($frequency);
            $res *= key($frequency);
            $this->debug->line((string)key($frequency));
        }

        return $res;
    }
}
