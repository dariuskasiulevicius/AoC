<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day08;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\Defaults;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Playground: junction boxes in 3D, connected pair by pair, closest pairs first.
 * Connected boxes form a circuit; a pair already in the same circuit still uses up a connection.
 * Silver makes the `connections` closest connections and multiplies the three largest circuit sizes;
 * Gold keeps connecting until there is one circuit and multiplies the X coordinates of the last pair.
 */
#[Defaults(connections: 1000)]
#[TestCase(Part::Silver, 'Fixture01.txt', 40, params: ['connections' => 10])]
#[TestCase(Part::Gold, 'Fixture01.txt', 25272)]
#[Answer(Part::Silver, 330786)]
#[Answer(Part::Gold, 3276581616)]
final class Solution extends AbstractSolution
{
    private const int LARGEST_CIRCUITS = 3;

    public function silver(Input $input, Params $params): int|string|null
    {
        $boxes = $this->parse($input);
        $connections = $params->int('connections');

        // Union–find over box indexes: each circuit is a tree, its root holds the circuit size.
        $parent = array_keys($boxes);
        $size = array_fill(0, \count($boxes), 1);

        $made = 0;
        foreach ($this->pairsByDistance($boxes) as [$a, $b]) {
            if ($made === $connections) {
                break;
            }
            ++$made;
            $merged = $this->connect($parent, $size, $a, $b);
            $this->debug->line(\sprintf(
                '%d. %s - %s: %s',
                $made,
                implode(',', $boxes[$a]),
                implode(',', $boxes[$b]),
                $merged ? 'circuit of ' . $size[$this->root($parent, $a)] : 'already connected',
            ));
        }

        $circuits = [];
        foreach (array_keys($boxes) as $box) {
            $root = $this->root($parent, $box);
            $circuits[$root] = $size[$root];
        }
        rsort($circuits);
        if (\count($circuits) < self::LARGEST_CIRCUITS) {
            throw new \UnexpectedValueException(\sprintf('Only %d circuits left', \count($circuits)));
        }
        $this->debug->line(\sprintf('%d circuits, largest: %s', \count($circuits), implode(', ', \array_slice($circuits, 0, 5))));

        return array_product(\array_slice($circuits, 0, self::LARGEST_CIRCUITS));
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $boxes = $this->parse($input);
        $parent = array_keys($boxes);
        $size = array_fill(0, \count($boxes), 1);

        // Kruskal: every connection that joins two circuits leaves one circuit fewer.
        $circuits = \count($boxes);
        foreach ($this->pairsByDistance($boxes) as [$a, $b]) {
            if (!$this->connect($parent, $size, $a, $b)) {
                continue;
            }
            if (1 === --$circuits) {
                $this->debug->line(\sprintf('Last connection: %s - %s', implode(',', $boxes[$a]), implode(',', $boxes[$b])));

                return $boxes[$a][0] * $boxes[$b][0];
            }
        }

        throw new \LogicException('Boxes never formed a single circuit');
    }

    /**
     * Every pair of boxes, closest first. Ties keep input order (asort is stable).
     *
     * @param list<array{int, int, int}> $boxes
     *
     * @return \Generator<int, array{int, int}> [box index, box index]
     */
    private function pairsByDistance(array $boxes): \Generator
    {
        $count = \count($boxes);

        // Squared distances are enough for ordering and stay integers. Key = a * count + b.
        $distances = [];
        for ($a = 0; $a < $count; ++$a) {
            [$ax, $ay, $az] = $boxes[$a];
            for ($b = $a + 1; $b < $count; ++$b) {
                [$bx, $by, $bz] = $boxes[$b];
                $distances[$a * $count + $b] = ($ax - $bx) ** 2 + ($ay - $by) ** 2 + ($az - $bz) ** 2;
            }
        }
        asort($distances);

        foreach (array_keys($distances) as $key) {
            yield [intdiv($key, $count), $key % $count];
        }
    }

    /**
     * Joins the circuits of two boxes, the smaller tree under the larger.
     * Returns false when they are already in the same circuit.
     *
     * @param array<int, int> $parent
     * @param array<int, int> $size
     */
    private function connect(array &$parent, array &$size, int $a, int $b): bool
    {
        $a = $this->root($parent, $a);
        $b = $this->root($parent, $b);
        if ($a === $b) {
            return false;
        }
        if ($size[$a] < $size[$b]) {
            [$a, $b] = [$b, $a];
        }
        $parent[$b] = $a;
        $size[$a] += $size[$b];

        return true;
    }

    /**
     * @param array<int, int> $parent
     */
    private function root(array &$parent, int $box): int
    {
        while ($parent[$box] !== $box) {
            // Path halving: point every other box on the way at its grandparent.
            $parent[$box] = $parent[$parent[$box]];
            $box = $parent[$box];
        }

        return $box;
    }

    /**
     * @return list<array{int, int, int}>
     */
    private function parse(Input $input): array
    {
        $boxes = [];
        foreach ($input as $line) {
            if (1 !== preg_match('/^\s*(-?\d+),(-?\d+),(-?\d+)\s*$/', $line, $m)) {
                throw new \UnexpectedValueException('Bad junction box: ' . $line);
            }
            $boxes[] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        }
        if (\count($boxes) < 2) {
            throw new \UnexpectedValueException('Need at least two junction boxes');
        }

        return $boxes;
    }
}
