<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day04;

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

#[TestCase(Part::Silver, 'Fixture01.txt', 16)]
#[TestCase(Part::Silver, 'Fixture02.txt', 3)]
#[TestCase(Part::Silver, 'Fixture03.txt', 2)]
#[TestCase(Part::Silver, 'Fixture04.txt', 5)]
#[TestCase(Part::Silver, 'Fixture05.txt', 4)]
#[TestCase(Part::Silver, 'Fixture06.txt', 1)]
#[TestCase(Part::Silver, 'Fixture07.txt', 1)]
#[TestCase(Part::Gold, 'Fixture08.txt', 16)]
#[TestCase(Part::Gold, 'Fixture09.txt', 16)]
#[Answer(Part::Silver, 8057)]
#[Answer(Part::Gold, 1921)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $res = 0;
        foreach ($input->lines() as $line) {
            $res += $this->findLength($line);
        }

        return $res;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return $this->findLength(implode($input->lines()));
    }

    private function findLength(string $line): int
    {
        $max = strlen($line);
        for ($k = 1; $k <= $max; $k++) {
            $toShort = false;
            $items = str_split($line, $k); //?b gg ?? ??    //?bg g?? ??
            $combined = [];
            foreach ($items as $item) { //?b   ?bg
                foreach (str_split($item) as $position => $letter) {
                    if ($letter !== '?') {
                        if (!isset($combined[$position])) {
                            $combined[$position] = $letter;
                        } elseif ($letter !== $combined[$position]) {
                            $toShort = true;
                            break 2;
                        }
                    }
                }
            }
            if (!$toShort) {
                break;
            }
        }


        return $k;
    }
}

