<?php

declare(strict_types=1);

namespace {{namespace}};

use AdventOfCode\Harness\AbstractSolution;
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
#[TestCase(Part::Silver, 'Fixture01.txt', null)]
#[TestCase(Part::Gold, 'Fixture01.txt', null)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        return null;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return null;
    }
}
