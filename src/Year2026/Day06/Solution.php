<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day06;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\Defaults;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;
use InvalidArgumentException;

/*
 * Parameters that differ between Fixture and Puzzle Input:
 *   #[Defaults(size: 71)]                                      use AdventOfCode\Harness\Attribute\Defaults;
 *   #[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7])]
 * Accepted Answer, only after AoC accepted it:
 *   #[Answer(Part::Gold, '1234')]                              use AdventOfCode\Harness\Attribute\Answer;
 */

#[Defaults(anchors: [1 => [47, 30], 2 => [29, 59], 3 => [56, 35]], target: 2026)]
#[TestCase(Part::Silver, 'Fixture01.txt', 6)]
#[TestCase(Part::Gold, 'Fixture01.txt', '12,22', params: [
    'anchors' => [1 => [11, 20], 2 => [10, 22], 3 => [12, 20]],
    'target' => 7
])]
#[Answer(Part::Silver, 1009)]
#[Answer(Part::Gold, '32,40')]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $lights = $this->parseLines($input);
        $map = [];
        foreach ($lights as $key => $items) {
            if (isset($map[$key])) {
                $light = $map[$key];
            } else {
                $light = new Light();
                $light->setKey($key);
                $map[$key] = $light;
            }
            foreach ($items as $item) {
                if (isset($map[$item])) {
                    $connectedTo = $map[$item];
                } else {
                    $connectedTo = new Light();
                    $connectedTo->setKey($item);
                    $map[$item] = $connectedTo;
                }
                $light->addConnection($connectedTo);
                $connectedTo->addConnection($light);
            }
        }

        $map = $this->makeMap($map);
        $this->printMap($map);
        $x = (count($map) - 1) / 2;

        return $map[$x][$x]->getKey();
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $lights = $this->parseLines($input);
        $map = [];
        foreach ($lights as $key => $items) {
            if (isset($map[$key])) {
                $light = $map[$key];
            } else {
                $light = new Light();
                $light->setKey($key);
                $map[$key] = $light;
            }
            foreach ($items as $item) {
                if (isset($map[$item])) {
                    $connectedTo = $map[$item];
                } else {
                    $connectedTo = new Light();
                    $connectedTo->setKey($item);
                    $map[$item] = $connectedTo;
                }
                $light->addConnection($connectedTo);
                $connectedTo->addConnection($light);
            }
        }

        $realMap = $this->makeMap($map);

        $localPoints = [
            $map[1]->getCoordinates(),
            $map[2]->getCoordinates(),
            $map[3]->getCoordinates(),
        ];
        $realPoints = array_values($params->get('anchors'));
        $targetPoint = $map[$params->get('target')]->getCoordinates();

        $result = $this->affineTransform($localPoints, $realPoints, $targetPoint);

        return implode(",", $result);
    }


    /**
     * Transforms a 2D local point using a 3-point affine transformation.
     *
     * @param array $localPts Array of 3 known local points: [[x1, y1], [x2, y2], [x3, y3]]
     * @param array $realPts Array of 3 corresponding real points: [[X1, Y1], [X2, Y2], [X3, Y3]]
     * @param array $target Target local point to transform: [x, y]
     * @return array          Transformed real-world coordinates: [X, Y]
     * @throws InvalidArgumentException If the 3 reference points are collinear.
     */
    private function affineTransform(array $localPts, array $realPts, array $target): array
    {
        [$x1, $y1] = $localPts[0];
        [$x2, $y2] = $localPts[1];
        [$x3, $y3] = $localPts[2];

        [$X1, $Y1] = $realPts[0];
        [$X2, $Y2] = $realPts[1];
        [$X3, $Y3] = $realPts[2];

        // Determinant of the local points matrix (twice the signed area of the triangle)
        $det = $x1 * ($y2 - $y3)
            - $y1 * ($x2 - $x3)
            + ($x2 * $y3 - $x3 * $y2);

        if (abs($det) < 1e-12) {
            throw new InvalidArgumentException('Reference points are collinear and cannot define a 2D affine transformation.');
        }

        // Solve for X parameters (a, b, c) via Cramer's rule
        $a = ($X1 * ($y2 - $y3) - $y1 * ($X2 - $X3) + ($X2 * $y3 - $X3 * $y2)) / $det;
        $b = ($x1 * ($X2 - $X3) - $X1 * ($x2 - $x3) + ($x2 * $X3 - $x3 * $X2)) / $det;
        $c = ($x1 * ($y2 * $X3 - $y3 * $X2) - $y1 * ($x2 * $X3 - $x3 * $X2) + $X1 * ($x2 * $y3 - $x3 * $y2)) / $det;

        // Solve for Y parameters (d, e, f) via Cramer's rule
        $d = ($Y1 * ($y2 - $y3) - $y1 * ($Y2 - $Y3) + ($Y2 * $y3 - $Y3 * $y2)) / $det;
        $e = ($x1 * ($Y2 - $Y3) - $Y1 * ($x2 - $x3) + ($x2 * $Y3 - $x3 * $Y2)) / $det;
        $f = ($x1 * ($y2 * $Y3 - $y3 * $Y2) - $y1 * ($x2 * $Y3 - $x3 * $Y2) + $Y1 * ($x2 * $y3 - $x3 * $y2)) / $det;

        // Apply transformation to target point
        [$tx, $ty] = $target;
        $realX = $a * $tx + $b * $ty + $c;
        $realY = $d * $tx + $e * $ty + $f;

        return [$realX, $realY];
    }


    /**
     * @param Light[] $connections
     * @return void
     */
    private function makeMap(array $connections): array
    {
        $map = [];
        $visited = [];
        $x = 0;
        $y = 0;
        $next = [];
        foreach ($connections as $connection) {
            if ($connection->connectionCount() === 2) {
                $start = $connection;
                $visited[$start->getKey()] = $start;
                $map[$y][$x] = $start;
                $start->setCoordinates([$x, $y]);
                foreach ($start->getConnected() as $item) {
                    $next[] = $item->getKey();
                }
                break;
            }
        }
        $conCountsPrev = 0;
        do {
            $itemKey = array_shift($next);
            $item = $connections[$itemKey];
            if ($item->connectionCount() === 3 || $item->connectionCount() === 4) {
                $x++;
                $map[$y][$x] = $item;
                $item->setCoordinates([$x, $y]);
                $visited[$item->getKey()] = $item;
                foreach ($item->getConnected() as $con) {
                    if (!in_array($con->getKey(), $next) && !isset($visited[$con->getKey()])) {
                        if ($y >= 1) {
                            $next[] = $con->getKey();
                        } else {
                            if ($con->connectionCount() === 3 || $con->connectionCount() === 2) {
                                array_unshift($next, $con->getKey());
                            } else {
                                $next[] = $con->getKey();
                            }
                        }
                    }
                }
            } elseif ($item->connectionCount() === 2) {
                $x++;
                $map[$y][$x] = $item;
                $item->setCoordinates([$x, $y]);
                $visited[$item->getKey()] = $item;
                foreach ($item->getConnected() as $con) {
                    if (!isset($visited[$con->getKey()]) && $con->connectionCount() === 3 && !in_array($con->getKey(), $next)) {
                        $next[] = $con->getKey();
                    }
                }
            }
            if ($conCountsPrev > $item->connectionCount()) {
                $y++;
                $x = -1;
                $conCountsPrev = 0;
            } else {
                $conCountsPrev = $item->connectionCount();
            }

        } while ($next !== []);

        return $map;
    }

    /**
     * Prints the unfolded grid the way the puzzle draws it: IDs joined by `--` and `|` where wired.
     * A gap between neighbours = not wired; `.` = cell makeMap left empty. Shown only with -v.
     *
     * @param array<int, array<int, Light>> $map row => column => Light, as makeMap returns it
     */
    private function printMap(array $map): void
    {
        if (!$this->debug->enabled() || [] === $map) {
            return;
        }

        $width = 1;
        $minX = PHP_INT_MAX;
        $maxX = PHP_INT_MIN;
        foreach ($map as $row) {
            foreach ($row as $x => $light) {
                $width = max($width, strlen((string) $light->getKey()));
                $minX = min($minX, $x);
                $maxX = max($maxX, $x);
            }
        }
        $minY = min(array_keys($map));
        $maxY = max(array_keys($map));

        $cell = static fn (string $text): string => str_pad($text, $width, ' ', STR_PAD_BOTH);
        $wired = static fn (?Light $a, ?Light $b): bool => null !== $a && null !== $b
            && in_array($b, $a->getConnected(), true);

        $lines = [];
        for ($y = $minY; $y <= $maxY; $y++) {
            $lights = [];
            $wires = [];
            for ($x = $minX; $x <= $maxX; $x++) {
                $light = $map[$y][$x] ?? null;
                $lights[] = $cell(null === $light ? '.' : (string) $light->getKey());
                if ($x < $maxX) {
                    $lights[] = $wired($light, $map[$y][$x + 1] ?? null) ? '--' : '  ';
                }
                $wires[] = $cell($wired($light, $map[$y + 1][$x] ?? null) ? '|' : ' ');
            }
            $lines[] = implode('', $lights);
            if ($y < $maxY) {
                $lines[] = rtrim(implode('  ', $wires));
            }
        }

        $this->debug->grid(implode("\n", $lines));
    }

    /**
     * Light ID => IDs listed after its dash, as written. Connections are undirected, but a line
     * lists only some of them; the rest appear on the other lights' lines.
     *
     * @return array<int, list<int>>
     */
    private function parseLines(Input $input): array
    {
        $lights = [];
        foreach ($input->lines() as $line) {
            if (1 !== preg_match('/^(\d+)-(\d+(?:,\d+)*)$/', trim($line), $m)) {
                throw new \UnexpectedValueException('Bad data: ' . $line);
            }
            $lights[(int)$m[1]] = array_map(intval(...), explode(',', $m[2]));
        }

        return $lights;
    }
}
