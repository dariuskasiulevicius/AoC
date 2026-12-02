<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day09;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Movie Theater: positions of red tiles on a tile grid.
 * Silver finds the largest rectangle (in tiles, edges included) with red tiles at two opposite corners.
 * In list order the red tiles form a closed loop of straight green lines, filled with green inside;
 * Gold's rectangle may cover only red and green tiles.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 50)]
#[TestCase(Part::Gold, 'Fixture01.txt', 24)]
#[Answer(Part::Silver, 4756718172)]
#[Answer(Part::Gold, 1665679194)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $tiles = $this->parse($input);

        $largest = 0;
        $count = \count($tiles);
        for ($a = 0; $a < $count; ++$a) {
            for ($b = $a + 1; $b < $count; ++$b) {
                $area = $this->area($tiles[$a], $tiles[$b]);
                if ($area > $largest) {
                    $largest = $area;
                    $this->debug->line(\sprintf('%s - %s: %d', implode(',', $tiles[$a]), implode(',', $tiles[$b]), $area));
                }
            }
        }

        return $largest;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $tiles = $this->parse($input);

        // The floor is ~100k tiles across, but only the red tiles' rows and columns matter. Compress
        // each axis: every red tile coordinate gets a cell, and so does each gap between two of them.
        [$columnOf, $columnWidths] = $this->compress(array_column($tiles, 0));
        [$rowOf, $rowHeights] = $this->compress(array_column($tiles, 1));
        $width = \count($columnWidths);
        $height = \count($rowHeights);

        $loop = $this->drawLoop($tiles, $columnOf, $rowOf, $width);
        $outside = $this->floodOutside($loop, $width, $height);
        $this->debug->line(\sprintf('Compressed floor %dx%d, %d cells outside', $width, $height, \count($outside)));

        // Prefix sums of outside cells, so any rectangle's outside-cell count is O(1). Cells for
        // empty gaps (neighbouring coordinates) cover no real tile, so they don't count.
        $prefix = array_fill(0, ($width + 1) * ($height + 1), 0);
        for ($y = 0; $y < $height; ++$y) {
            $rowSum = 0;
            for ($x = 0; $x < $width; ++$x) {
                if (isset($outside[$y * $width + $x]) && $columnWidths[$x] > 0 && $rowHeights[$y] > 0) {
                    ++$rowSum;
                }
                $prefix[($y + 1) * ($width + 1) + $x + 1] = $prefix[$y * ($width + 1) + $x + 1] + $rowSum;
            }
        }

        $largest = 0;
        $count = \count($tiles);
        for ($a = 0; $a < $count; ++$a) {
            for ($b = $a + 1; $b < $count; ++$b) {
                $area = $this->area($tiles[$a], $tiles[$b]);
                if ($area <= $largest) {
                    continue;
                }
                $x1 = min($columnOf[$tiles[$a][0]], $columnOf[$tiles[$b][0]]);
                $x2 = max($columnOf[$tiles[$a][0]], $columnOf[$tiles[$b][0]]) + 1;
                $y1 = min($rowOf[$tiles[$a][1]], $rowOf[$tiles[$b][1]]);
                $y2 = max($rowOf[$tiles[$a][1]], $rowOf[$tiles[$b][1]]) + 1;
                $outsideCells = $prefix[$y2 * ($width + 1) + $x2] - $prefix[$y1 * ($width + 1) + $x2]
                    - $prefix[$y2 * ($width + 1) + $x1] + $prefix[$y1 * ($width + 1) + $x1];
                if (0 === $outsideCells) {
                    $largest = $area;
                    $this->debug->line(\sprintf('%s - %s: %d', implode(',', $tiles[$a]), implode(',', $tiles[$b]), $area));
                }
            }
        }

        return $largest;
    }

    /**
     * Compressed axis: a cell for each distinct coordinate, one for each gap between neighbours,
     * and a padding cell at both ends so the outside always surrounds the loop.
     *
     * @param list<int> $values
     *
     * @return array{array<int, int>, list<int>} [cell index by coordinate, real tiles covered by each cell]
     */
    private function compress(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        $cellOf = [];
        $sizes = [1];
        foreach ($values as $i => $value) {
            if ($i > 0) {
                $sizes[] = $value - $values[$i - 1] - 1;
            }
            $cellOf[$value] = \count($sizes);
            $sizes[] = 1;
        }
        $sizes[] = 1;

        return [$cellOf, $sizes];
    }

    /**
     * Compressed cells on the loop of red and green tiles, as keys (y * width + x).
     *
     * @param list<array{int, int}> $tiles
     * @param array<int, int> $columnOf
     * @param array<int, int> $rowOf
     *
     * @return array<int, true>
     */
    private function drawLoop(array $tiles, array $columnOf, array $rowOf, int $width): array
    {
        $loop = [];
        $count = \count($tiles);
        foreach ($tiles as $i => [$x, $y]) {
            [$nextX, $nextY] = $tiles[($i + 1) % $count];
            if ($x !== $nextX && $y !== $nextY) {
                throw new \UnexpectedValueException(\sprintf('%d,%d and %d,%d share no row or column', $x, $y, $nextX, $nextY));
            }
            $fromX = min($columnOf[$x], $columnOf[$nextX]);
            $toX = max($columnOf[$x], $columnOf[$nextX]);
            $fromY = min($rowOf[$y], $rowOf[$nextY]);
            $toY = max($rowOf[$y], $rowOf[$nextY]);
            for ($cy = $fromY; $cy <= $toY; ++$cy) {
                for ($cx = $fromX; $cx <= $toX; ++$cx) {
                    $loop[$cy * $width + $cx] = true;
                }
            }
        }

        return $loop;
    }

    /**
     * Compressed cells outside the loop, as keys: everything reachable from the padding corner
     * without crossing the loop.
     *
     * @param array<int, true> $loop
     *
     * @return array<int, true>
     */
    private function floodOutside(array $loop, int $width, int $height): array
    {
        $outside = [0 => true];
        $stack = [0];
        while ([] !== $stack) {
            $cell = array_pop($stack);
            $x = $cell % $width;
            $y = intdiv($cell, $width);
            foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as [$nx, $ny]) {
                if ($nx < 0 || $ny < 0 || $nx >= $width || $ny >= $height) {
                    continue;
                }
                $next = $ny * $width + $nx;
                if (!isset($loop[$next]) && !isset($outside[$next])) {
                    $outside[$next] = true;
                    $stack[] = $next;
                }
            }
        }

        return $outside;
    }

    /**
     * Tiles covered by the rectangle with these opposite corners, the corner rows and columns included.
     *
     * @param array{int, int} $a
     * @param array{int, int} $b
     */
    private function area(array $a, array $b): int
    {
        return (abs($a[0] - $b[0]) + 1) * (abs($a[1] - $b[1]) + 1);
    }

    /**
     * Red tiles as [x, y], in input order.
     *
     * @return list<array{int, int}>
     */
    private function parse(Input $input): array
    {
        $tiles = [];
        foreach ($input as $line) {
            if (1 !== preg_match('/^\s*(\d+),(\d+)\s*$/', $line, $m)) {
                throw new \UnexpectedValueException('Bad red tile: ' . $line);
            }
            $tiles[] = [(int) $m[1], (int) $m[2]];
        }
        if (\count($tiles) < 2) {
            throw new \UnexpectedValueException('Need at least two red tiles');
        }

        return $tiles;
    }
}
