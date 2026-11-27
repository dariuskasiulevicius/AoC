<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day04;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Grid;
use AdventOfCode\Toolkit\Input;
use AdventOfCode\Toolkit\Point;

/**
 * Printing Department: a grid of paper rolls (@).
 * A forklift can reach a roll with fewer than four rolls among its eight neighbours.
 * Silver counts the reachable rolls; Gold keeps removing reachable rolls until none are left
 * and counts everything removed.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 13)]
#[TestCase(Part::Gold, 'Fixture01.txt', 43)]
#[Answer(Part::Silver, 1508)]
#[Answer(Part::Gold, 8538)]
final class Solution extends AbstractSolution
{
    private const string ROLL = '@';
    private const int MAX_ROLL_NEIGHBOURS = 3;

    public function silver(Input $input, Params $params): int|string|null
    {
        $grid = $input->grid();
        $reachable = $this->reachableRolls($grid);

        $marked = clone $grid;
        foreach ($reachable as $roll) {
            $marked->set($roll, 'x');
        }
        $this->debug->line((string) $marked);

        return \count($reachable);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $grid = $input->grid();

        // Neighbouring-roll count of every roll still standing, keyed by Point::key().
        $neighbourCounts = [];
        foreach ($grid->find(self::ROLL) as $roll) {
            $neighbourCounts[$roll->key()] = $this->rollNeighbours($grid, $roll);
        }

        // Remove in waves, as in the puzzle: every roll reachable now goes at once. Removing a roll
        // only lowers its neighbours' counts, so only those neighbours can join the next wave, and
        // each one joins exactly when its count drops to the limit. No full-grid rescans needed.
        $wave = array_keys(array_filter(
            $neighbourCounts,
            static fn (int $count): bool => $count <= self::MAX_ROLL_NEIGHBOURS,
        ));
        $removed = 0;
        while ([] !== $wave) {
            foreach ($wave as $key) {
                unset($neighbourCounts[$key]);
            }
            $removed += \count($wave);
            $this->debug->line(\sprintf('Remove %d, %d in total', \count($wave), $removed));

            $next = [];
            foreach ($wave as $key) {
                foreach ($grid->neighbours(Point::fromKey($key), diagonal: true) as $neighbour) {
                    $neighbourKey = $neighbour->key();
                    if (isset($neighbourCounts[$neighbourKey]) && --$neighbourCounts[$neighbourKey] === self::MAX_ROLL_NEIGHBOURS) {
                        $next[$neighbourKey] = true;
                    }
                }
            }
            $wave = array_keys($next);
        }

        return $removed;
    }

    /**
     * @return list<Point>
     */
    private function reachableRolls(Grid $grid): array
    {
        return array_values(array_filter(
            $grid->find(self::ROLL),
            fn (Point $roll): bool => $this->rollNeighbours($grid, $roll) <= self::MAX_ROLL_NEIGHBOURS,
        ));
    }

    private function rollNeighbours(Grid $grid, Point $point): int
    {
        $count = 0;
        foreach ($grid->neighbours($point, diagonal: true) as $neighbour) {
            if (self::ROLL === $grid->get($neighbour)) {
                ++$count;
            }
        }

        return $count;
    }
}
