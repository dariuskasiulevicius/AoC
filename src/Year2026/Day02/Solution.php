<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day02;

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
#[TestCase(Part::Silver, 'Fixture02.txt', 11)]
#[TestCase(Part::Silver, 'Fixture03.txt', 30)]
#[TestCase(Part::Silver, 'Fixture04.txt', 35)]
#[TestCase(Part::Gold, 'Fixture05.txt', 32)]
#[TestCase(Part::Gold, 'Fixture06.txt', 33)]
#[TestCase(Part::Gold, 'Fixture07.txt', 55)]
#[TestCase(Part::Gold, 'Fixture08.txt', 103)]
#[Answer(Part::Silver, 3883)]
#[Answer(Part::Gold, 6367)]
final class Solution extends AbstractSolution
{
    private $map = [
        'r' => 6,
        'o' => 1,
        'y' => 2,
        'g' => 3,
        'b' => 4,
        'v' => 5,
    ];

    public function silver(Input $input, Params $params): int|string|null
    {
        $program = $this->parseLine($input);

        return $this->travel($program);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $program = $this->parseLine($input);
        $program = $this->sortProgram($program);

        return $this->travel($program);
    }

    private function travel(array $program): int
    {

        $position = 0;
        $prev = 0;
        foreach ($program as $item) {
            $step = $this->map[$item] - $prev;
            if ($step <= 0) {
                $step += 6;
            }
            $prev = $this->map[$item];
            $position += $step;
        }

        return $position;
    }

    private function parseLine(Input $input): array
    {
        [$line] = $input->lines();

        return str_split($line);
    }

    private function sortProgram(array $program): array
    {
        uasort($program, function ($a, $b) {
            return $this->map[$a] <=> $this->map[$b];
        });

        return array_reverse($program);
    }
}
