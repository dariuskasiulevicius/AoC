<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day03;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;
use AdventOfCode\Toolkit\Point;

/*
 * Parameters that differ between Fixture and Puzzle Input:
 *   #[Defaults(size: 71)]                                      use AdventOfCode\Harness\Attribute\Defaults;
 *   #[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7])]
 * Accepted Answer, only after AoC accepted it:
 *   #[Answer(Part::Gold, '1234')]                              use AdventOfCode\Harness\Attribute\Answer;
 */

#[TestCase(Part::Silver, 'Fixture01.txt', 1)]
#[TestCase(Part::Silver, 'Fixture02.txt', 1)]
#[TestCase(Part::Silver, 'Fixture03.txt', 1)]
#[TestCase(Part::Silver, 'Fixture04.txt', 1)]
#[TestCase(Part::Silver, 'Fixture05.txt', 2)]
#[TestCase(Part::Silver, 'Fixture06.txt', 2)]
#[TestCase(Part::Silver, 'Fixture07.txt', 2)]
#[TestCase(Part::Silver, 'Fixture08.txt', 2)]
#[TestCase(Part::Silver, 'Fixture09.txt', 5)]
#[TestCase(Part::Silver, 'Fixture10.txt', 30)]
#[TestCase(Part::Gold, 'Fixture01.txt', 1)]
#[TestCase(Part::Gold, 'Fixture11.txt', 1)]
#[TestCase(Part::Gold, 'Fixture12.txt', 1)]
#[TestCase(Part::Gold, 'Fixture13.txt', 1)]
#[TestCase(Part::Gold, 'Fixture14.txt', 6)]
#[TestCase(Part::Gold, 'Fixture15.txt', 6)]
#[TestCase(Part::Gold, 'Fixture04.txt', 5)]
#[TestCase(Part::Gold, 'Fixture16.txt', 196)]
#[Answer(Part::Silver, 277)]
#[Answer(Part::Gold, 1103)]
final class Solution extends AbstractSolution
{
    private array $map = [];

    public function silver(Input $input, Params $params): int|string|null
    {
        [$mx, $my] = $this->prepareMap($input);
        $res = 0;
        for ($y = 0; $y < $my; $y++) {
            for ($x = 0; $x < $mx; $x++) {
                if (isset($this->map[$y][$x])) {
                    for ($nx = $x + 1; $nx < $mx; $nx++) {
                        if (isset($this->map[$y][$nx])) {
                            $diff = $nx - $x;
                            if (isset($this->map[$y + $diff][$nx]) &&
                                isset($this->map[$y + $diff][$x])) {
                                $res++;
                            }
                        }
                    }
                }
            }
        }

        return $res;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        [$mx, $my] = $this->prepareMap($input);
        $res = 0;
        for ($y = 0; $y < $my; $y++) {
            for ($x = 0; $x < $mx; $x++) {
                if (isset($this->map[$y][$x])) {
                    for ($ny = $y; $ny < $my; $ny++) {
                        for ($nx = $x + 1; $nx < $mx; $nx++) {
                            if (isset($this->map[$ny][$nx])) {
                                $diffx = $nx - $x;
                                $diffy = $ny - $y;
                                if (isset($this->map[$y + $diffx][$x - $diffy]) &&
                                    isset($this->map[$ny + $diffx][$nx - $diffy])) {
                                    $res++;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $res;
    }

    private function prepareMap(Input $input): array
    {
        $lines = $input->lines();
        $maxy = count($lines);
        $maxx = strlen($lines[0]);
        foreach ($input->lines() as $y => $line) {
            foreach (str_split($line) as $x => $item) {
                if ($item === '#') {
                    $this->map[$y][$x] = '#';
                }
            }
        }
        return [$maxx, $maxy];
    }
}
