<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day12;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Christmas Tree Farm: present shapes, then regions under trees with how many presents of each
 * shape must fit in them. Presents may be rotated and flipped, sit on the unit grid, and can't
 * overlap, though one present's gaps can hold another's cells.
 * Silver counts the regions that can fit all their presents.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 2)]
#[TestCase(Part::Gold, 'Fixture01.txt', null)]
#[Answer(Part::Silver, 448)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        [$shapes, $regions] = $this->parse($input);
        $orientations = array_map($this->orientations(...), $shapes);
        $sizes = array_map('count', $shapes);

        // Side of the smallest square every shape fits in, in any orientation.
        $block = 0;
        foreach ($orientations as $shapeOrientations) {
            $block = max($block, $shapeOrientations[0]['width'], $shapeOrientations[0]['height']);
        }

        $fitting = 0;
        foreach ($regions as [$width, $height, $counts]) {
            if ($this->fits($width, $height, $counts, $orientations, $sizes, $block)) {
                ++$fitting;
            }
        }

        return $fitting;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return null;
    }

    /**
     * Whether all the presents fit in a width × height region. Two quick checks settle most
     * regions: the presents need more cells than the region has, or the region has a separate
     * block × block square for every present. Only regions in between need a search.
     *
     * @param list<int> $counts presents of each shape
     * @param list<list<array{anchorX: int, width: int, height: int, rows: list<int>}>> $orientations
     * @param list<int> $sizes cells of each shape
     */
    private function fits(int $width, int $height, array $counts, array $orientations, array $sizes, int $block): bool
    {
        $presents = array_sum($counts);
        $cells = 0;
        foreach ($counts as $shape => $count) {
            $cells += $count * $sizes[$shape];
        }
        $summary = \sprintf('%dx%d: %d presents, %d of %d cells', $width, $height, $presents, $cells, $width * $height);

        if ($cells > $width * $height) {
            $this->debug->line($summary . ': too small');

            return false;
        }
        if (intdiv($width, $block) * intdiv($height, $block) >= $presents) {
            $this->debug->line(\sprintf('%s: fits, a %dx%d square each', $summary, $block, $block));

            return true;
        }

        // Rows are bitmasks, so search the region with its shorter side as the rows.
        if ($width > $height) {
            [$width, $height] = [$height, $width];
        }
        if ($width >= \PHP_INT_SIZE * 8) {
            throw new \RangeException(\sprintf('Region %dx%d is too large to search', $width, $height));
        }
        $rows = array_fill(0, $height, 0);
        $steps = 0;
        $fits = $this->place(0, $rows, $counts, $presents, $width * $height - $cells, $orientations, $width, $height, $steps);
        $this->debug->line(\sprintf('%s: %s after %d search steps', $summary, $fits ? 'fits' : 'does not fit', $steps));

        return $fits;
    }

    /**
     * Backtracking over cells in reading order, from `cell` on. Earlier cells are settled: each
     * holds part of a present or stays empty for good. The first open cell is either the first
     * cell (in reading order) of some remaining present, or left empty while the region has
     * cells to spare. A present never reaches back before its first cell, so no placement is
     * tried twice.
     *
     * @param list<int> $rows bit x of row y set when the cell is taken
     * @param list<int> $counts presents of each shape still to place
     * @param int $spare cells that can still be left empty
     * @param list<list<array{anchorX: int, width: int, height: int, rows: list<int>}>> $orientations
     */
    private function place(
        int $cell,
        array &$rows,
        array &$counts,
        int $left,
        int $spare,
        array $orientations,
        int $width,
        int $height,
        int &$steps,
    ): bool {
        if (0 === $left) {
            return true;
        }
        $end = $width * $height;
        while ($cell < $end && 0 !== ($rows[intdiv($cell, $width)] & (1 << ($cell % $width)))) {
            ++$cell;
        }
        if ($cell === $end) {
            return false;
        }
        ++$steps;
        $x = $cell % $width;
        $y = intdiv($cell, $width);

        foreach ($counts as $shape => $count) {
            if (0 === $count) {
                continue;
            }
            foreach ($orientations[$shape] as $orientation) {
                $leftX = $x - $orientation['anchorX'];
                if ($leftX < 0 || $leftX + $orientation['width'] > $width || $y + $orientation['height'] > $height) {
                    continue;
                }
                foreach ($orientation['rows'] as $dy => $mask) {
                    if (0 !== ($rows[$y + $dy] & ($mask << $leftX))) {
                        continue 2;
                    }
                }

                foreach ($orientation['rows'] as $dy => $mask) {
                    $rows[$y + $dy] |= $mask << $leftX;
                }
                --$counts[$shape];
                $fits = $this->place($cell + 1, $rows, $counts, $left - 1, $spare, $orientations, $width, $height, $steps);
                ++$counts[$shape];
                foreach ($orientation['rows'] as $dy => $mask) {
                    $rows[$y + $dy] &= ~($mask << $leftX);
                }
                if ($fits) {
                    return true;
                }
            }
        }

        return $spare > 0
            && $this->place($cell + 1, $rows, $counts, $left, $spare - 1, $orientations, $width, $height, $steps);
    }

    /**
     * The distinct rotations and flips of a shape. Each has its cells as row bitmasks from its
     * top row down, and its anchor: the x of its first cell in reading order, on the top row.
     *
     * @param list<array{int, int}> $cells
     *
     * @return list<array{anchorX: int, width: int, height: int, rows: list<int>}>
     */
    private function orientations(array $cells): array
    {
        $orientations = [];
        for ($flip = 0; $flip < 2; ++$flip) {
            for ($turn = 0; $turn < 4; ++$turn) {
                $minX = min(array_column($cells, 0));
                $minY = min(array_column($cells, 1));
                $rows = [];
                foreach ($cells as [$x, $y]) {
                    $rows[$y - $minY] = ($rows[$y - $minY] ?? 0) | (1 << ($x - $minX));
                }
                ksort($rows);
                $key = implode(',', $rows);
                if (!isset($orientations[$key])) {
                    $orientations[$key] = [
                        'anchorX' => \strlen(decbin($rows[0] & -$rows[0])) - 1,
                        'width' => max(array_column($cells, 0)) - $minX + 1,
                        'height' => \count($rows),
                        'rows' => array_values($rows),
                    ];
                }
                $cells = array_map(static fn (array $c): array => [$c[1], -$c[0]], $cells);
            }
            $cells = array_map(static fn (array $c): array => [-$c[0], $c[1]], $cells);
        }

        return array_values($orientations);
    }

    /**
     * @return array{list<list<array{int, int}>>, list<array{int, int, list<int>}>} [shape cells, regions as [width, height, presents of each shape]]
     */
    private function parse(Input $input): array
    {
        $shapes = [];
        $regions = [];
        foreach ($input->blocks() as $block) {
            if (1 === preg_match('/^\s*(\d+):\s*$/', $block[0], $m)) {
                if ((int) $m[1] !== \count($shapes)) {
                    throw new \UnexpectedValueException(\sprintf('Shape %s out of order', $m[1]));
                }
                $shapes[] = $this->shape(\array_slice($block, 1), $m[1]);
                continue;
            }
            foreach ($block as $line) {
                if (1 !== preg_match('/^\s*(\d+)x(\d+):((?:\s+\d+)+)\s*$/', $line, $m)) {
                    throw new \UnexpectedValueException('Bad region: ' . $line);
                }
                $counts = array_map('intval', preg_split('/\s+/', trim($m[3])));
                if (\count($counts) !== \count($shapes)) {
                    throw new \UnexpectedValueException(\sprintf('%d counts for %d shapes: %s', \count($counts), \count($shapes), $line));
                }
                $regions[] = [(int) $m[1], (int) $m[2], $counts];
            }
        }
        if ([] === $shapes) {
            throw new \UnexpectedValueException('No shapes');
        }

        return [$shapes, $regions];
    }

    /**
     * @param list<string> $lines
     *
     * @return list<array{int, int}> cells as [x, y]
     */
    private function shape(array $lines, string $index): array
    {
        $cells = [];
        foreach ($lines as $y => $line) {
            $line = trim($line);
            if (1 !== preg_match('/^[#.]+$/', $line)) {
                throw new \UnexpectedValueException(\sprintf('Bad row in shape %s: %s', $index, $line));
            }
            for ($x = 0; $x < \strlen($line); ++$x) {
                if ('#' === $line[$x]) {
                    $cells[] = [$x, $y];
                }
            }
        }
        if ([] === $cells) {
            throw new \UnexpectedValueException('Empty shape ' . $index);
        }

        return $cells;
    }
}
