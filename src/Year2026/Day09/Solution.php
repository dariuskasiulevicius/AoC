<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day09;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Direction;
use AdventOfCode\Toolkit\Grid;
use AdventOfCode\Toolkit\Input;
use AdventOfCode\Toolkit\Point;

/*
 * Parameters that differ between Fixture and Puzzle Input:
 *   #[Defaults(size: 71)]                                      use AdventOfCode\Harness\Attribute\Defaults;
 *   #[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7])]
 * Accepted Answer, only after AoC accepted it:
 *   #[Answer(Part::Gold, '1234')]                              use AdventOfCode\Harness\Attribute\Answer;
 */

#[TestCase(Part::Silver, 'Fixture01.txt', 290521)]
#[TestCase(Part::Silver, 'Fixture02.txt', 50104)]
#[TestCase(Part::Silver, 'Fixture03.txt', 1853455)]
#[TestCase(Part::Gold, 'Fixture01.txt', 662985)]
#[TestCase(Part::Gold, 'Fixture02.txt', 50104)]
#[TestCase(Part::Gold, 'Fixture03.txt', 2663193)]
#[Answer(Part::Silver, 7942478303)]
#[Answer(Part::Gold, 8743376654)]
final class Solution extends AbstractSolution
{
    /** The two open sides of each trace, clockwise from N. */
    private const array TRACE_SIDES = ['|' => 'NS', '-' => 'EW', 'F' => 'ES', '7' => 'SW', 'L' => 'NE', 'J' => 'NW'];

    public function silver(Input $input, Params $params): int|string|null
    {
        $board = $this->parseBoard($input);
        $oppositeSide = [
            'N' => 'S',
            'E' => 'W',
            'S' => 'N',
            'W' => 'E',
        ];
        $openSides = [
            '.' => ['E', 'N', 'S', 'W'],
            '#' => [],
            '|' => ['N', 'S'],
            '-' => ['E', 'W'],
            'F' => ['E', 'S'],
            '7' => ['S', 'W'],
            'L' => ['E', 'N'],
            'J' => ['N', 'W'],
        ];
        $map = [];
        foreach ($openSides as $side => $openSide) {
            if ($side !== '.' && $side !== '#') {
                $map[implode('', $openSide)] = (string)$side;
            }
        }
        do {
            $hasChanges = false;

            foreach ($board->getIterator() as $point => $value) {
                if ($value === '.') {
                    $sides = [];
                    $optionalSides = [];
                    foreach ($board->neighbours($point) as $side => $neighbour) {
                        $val = $board->get($neighbour);
                        if (in_array($oppositeSide[$side], $openSides[$val])) {
                            if ($val === '.') {
                                $optionalSides[] = $side;
                            } else {
                                $sides[] = $side;
                            }
                        }
                    }

                    if (count($sides) > 1) {
                        $lastChange = $this->extracted($sides, $map, $board, $point);
                        $hasChanges = $hasChanges || $lastChange;
                    } else {
                        $optionalSides = array_merge($optionalSides, $sides);
                        $lastChange = $this->extracted($optionalSides, $map, $board, $point);
                        $hasChanges = $hasChanges || $lastChange;
                    }
                }
            }

        } while ($hasChanges);

        return $this->calculateResult($board);
    }

    /**
     * Every non-# tile ends up on one closed loop, so decide every side between two tiles:
     * open (the trace crosses it) or closed. Two rules, repeated until neither changes anything,
     * decide every side of the Fixtures and the Puzzle Input without guessing:
     *  1. every tile has exactly 2 open sides (twoOpenSides);
     *  2. one loop only: a side whose two tiles are already on the same piece of the loop stays
     *     closed, unless that piece holds every tile (closeSmallLoops).
     * Then each tile's two open sides give its shape, and the score is counted as in Silver.
     */
    public function gold(Input $input, Params $params): int|string|null
    {
        $board = $this->parseBoard($input);
        [$sides, $tileSides, $sideTiles] = $this->sides($board);

        $recheck = array_fill_keys(array_keys($tileSides), true);
        $sweeps = 0;
        do {
            $this->twoOpenSides($sides, $tileSides, $sideTiles, $recheck);
            $recheck = $this->closeSmallLoops($sides, $sideTiles, \count($tileSides));
            $sweeps++;
        } while ([] !== $recheck);
        $this->debug->line(sprintf('%d one-loop sweeps', $sweeps));

        $shapes = array_flip(self::TRACE_SIDES);
        foreach ($tileSides as $tile => $tileSideKeys) {
            $open = '';
            foreach ($tileSideKeys as $direction => $side) {
                if (null === $sides[$side]) {
                    throw new \RuntimeException(sprintf('Side %s of tile %s is still undecided.', $direction, $tile));
                }
                $open .= $sides[$side] ? $direction : '';
            }
            // (string): array_flip turns the '7' key into int 7.
            $shape = (string) ($shapes[$open] ?? throw new \RuntimeException(sprintf('Tile %s is open to %s.', $tile, $open)));
            $board->set(Point::fromKey($tile), $shape);
        }
        $this->debug->grid($board);

        return $this->calculateResult($board);
    }

    /**
     * Every side of every non-# tile, keyed by sideKey(). State: true = open, false = closed,
     * null = not known yet. Sides on the board edge or against a # start closed; a trace fixes its 4 sides.
     *
     * @return array{
     *     array<string, ?bool>,
     *     array<string, array<value-of<Direction>, string>>,
     *     array<string, array{string, string}>,
     * } side => state; tile key => direction => side (N, E, S, W);
     *   side between two tiles => their two tile keys
     */
    private function sides(Grid $board): array
    {
        $sides = [];
        $tileSides = [];
        $sideTiles = [];
        foreach ($board as $point => $tile) {
            if ('#' === $tile) {
                continue;
            }
            foreach (Direction::cardinals() as $direction) {
                $next = $point->move($direction);
                $side = $this->sideKey($point, $next);
                $tileSides[$point->key()][$direction->value] = $side;

                $state = '.' === $tile ? null : str_contains(self::TRACE_SIDES[$tile], $direction->value);
                if (\in_array($board->get($next), [null, '#'], true)) {
                    if (true === $state) {
                        throw new \UnexpectedValueException(sprintf('Tile %s points %s into a wall.', $point, $direction->value));
                    }
                    $state = false;
                } else {
                    $sideTiles[$side] = [$point->key(), $next->key()];
                }

                $known = $sides[$side] ?? null;
                if (null !== $state && null !== $known && $state !== $known) {
                    throw new \UnexpectedValueException(sprintf('Tiles %s and %s disagree about their shared side.', $point, $next));
                }
                $sides[$side] = $state ?? $known;
            }
        }

        return [$sides, $tileSides, $sideTiles];
    }

    /** The same key for a side seen from either of its two tiles. */
    private function sideKey(Point $a, Point $b): string
    {
        [$a, $b] = [$a->key(), $b->key()];

        return strcmp($a, $b) < 0 ? $a . '|' . $b : $b . '|' . $a;
    }

    /**
     * Rule 1, until nothing changes: a tile with 2 open sides closes the rest; a tile with only
     * 2 sides that could still be open opens them. A side that changes re-checks both its tiles.
     *
     * @param array<string, ?bool> $sides
     * @param array<string, array<value-of<Direction>, string>> $tileSides
     * @param array<string, array{string, string}> $sideTiles
     * @param array<string, true> $recheck tiles to check
     */
    private function twoOpenSides(array &$sides, array $tileSides, array $sideTiles, array $recheck): void
    {
        $stack = array_keys($recheck);
        while ([] !== $stack) {
            $tile = array_pop($stack);
            unset($recheck[$tile]);

            $open = 0;
            $unknown = [];
            foreach ($tileSides[$tile] as $side) {
                if (true === $sides[$side]) {
                    $open++;
                } elseif (null === $sides[$side]) {
                    $unknown[] = $side;
                }
            }
            if ($open > 2 || $open + \count($unknown) < 2) {
                throw new \RuntimeException(sprintf('Tile %s cannot have exactly 2 connections.', $tile));
            }
            if ([] === $unknown || (2 !== $open && 2 !== $open + \count($unknown))) {
                continue;
            }

            foreach ($unknown as $side) {
                $sides[$side] = 2 !== $open;
                foreach ($sideTiles[$side] as $neighbour) {
                    if (!isset($recheck[$neighbour])) {
                        $recheck[$neighbour] = true;
                        $stack[] = $neighbour;
                    }
                }
            }
        }
    }

    /**
     * Rule 2, one sweep. The open sides join tiles into pieces of the loop (union-find, by size).
     * Opening an unknown side between two tiles of the same piece would close a loop that leaves
     * other tiles out, so it is closed, unless the piece already holds all $tileCount tiles.
     *
     * @param array<string, ?bool> $sides
     * @param array<string, array{string, string}> $sideTiles
     * @return array<string, true> tiles next to a side this closed
     */
    private function closeSmallLoops(array &$sides, array $sideTiles, int $tileCount): array
    {
        $parent = [];
        $size = [];
        $find = static function (string $tile) use (&$parent): string {
            while (isset($parent[$tile])) {
                $tile = $parent[$tile];
            }

            return $tile;
        };

        foreach ($sideTiles as $side => [$a, $b]) {
            if (true !== $sides[$side]) {
                continue;
            }
            [$rootA, $rootB] = [$find($a), $find($b)];
            if ($rootA === $rootB) {
                if (($size[$rootA] ?? 1) < $tileCount) {
                    throw new \RuntimeException(sprintf('A loop through %s closed without every tile.', $a));
                }
                continue;
            }
            if (($size[$rootA] ?? 1) < ($size[$rootB] ?? 1)) {
                [$rootA, $rootB] = [$rootB, $rootA];
            }
            $parent[$rootB] = $rootA;
            $size[$rootA] = ($size[$rootA] ?? 1) + ($size[$rootB] ?? 1);
        }

        $recheck = [];
        foreach ($sideTiles as $side => [$a, $b]) {
            if (null === $sides[$side] && ($root = $find($a)) === $find($b) && ($size[$root] ?? 1) < $tileCount) {
                $sides[$side] = false;
                $recheck[$a] = true;
                $recheck[$b] = true;
            }
        }

        return $recheck;
    }

    /**
     * The board as a Toolkit Grid: Point(x, y), 0,0 = top-left, get() = null outside the board.
     * Only the tiles the puzzle lists are allowed: # . | - F 7 L J.
     */
    private function parseBoard(Input $input): Grid
    {
        $board = $input->grid();
        foreach ($board as $point => $tile) {
            if (!str_contains('#.|-F7LJ', $tile)) {
                throw new \UnexpectedValueException(sprintf('Bad tile "%s" at %s', $tile, $point));
            }
        }

        return $board;
    }

    /**
     * @param array $sides
     * @param array $map
     * @param Grid $board
     * @param Point $point
     * @return bool
     */
    public function extracted(array $sides, array $map, Grid $board, Point $point): bool
    {
        $hasChanges = false;
        sort($sides);
        $candidate = [];
        $max = count($sides);
        for ($i = 0; $i < $max; $i++) {
            for ($j = $i + 1; $j < $max; $j++) {
                $lookTrack = $sides[$i] . $sides[$j];
                if (isset($map[$lookTrack]) && $map[$lookTrack] !== '.') {
                    $candidate[] = $map[$lookTrack];
                }
            }
        }
        if (count($candidate) === 1) {
            $board->set($point, $candidate[0]);
            $hasChanges = true;
        }

        return $hasChanges;
    }

    private function calculateResult(Grid $board): int
    {
        $baseTime = [
            '.' => 0,
            '#' => 0,
            '|' => 2,
            '-' => 3,
            'F' => 5,
            '7' => 7,
            'L' => 11,
            'J' => 13,
        ];
        $score = 0;
        foreach ($board->getIterator() as $point => $value) {
            $score += $baseTime[$value] * (1 + $point->y + 1000 * $point->x);
        }

        return $score;
    }
}
