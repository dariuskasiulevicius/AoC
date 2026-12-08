<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day07;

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

#[TestCase(Part::Silver, 'Fixture01.txt', '10185,13797')]
#[TestCase(Part::Gold, 'Fixture02.txt', '102,197')]
#[Answer(Part::Silver, '10353,11370')]
#[Answer(Part::Gold, '12465,15292')]
final class Solution extends AbstractSolution
{
    /** Coefficients smaller than this count as zero (float elimination). */
    private const float EPSILON = 1e-9;

    public function silver(Input $input, Params $params): int|string|null
    {
        $instructions = $this->parseLines($input);
        $calculated = [];
        reset($instructions);
        do {
            $name = key($instructions);
            $item = array_shift($instructions);
            switch ($item['type']) {
                case 'at':
                    $calculated[$name] = [$item['x'], $item['y']];
                    break;
                case 'offset':
                    if (isset($calculated[$item['from']])) {
                        $from = $calculated[$item['from']];
                        $calculated[$name] = [$from[0] + $item['dx'], $from[1] + $item['dy']];
                    } else {
                        $instructions[$name] = $item;
                    }
                    break;
                case 'between':
                    if (isset($calculated[$item['a']]) && isset($calculated[$item['b']])) {
                        $a = $calculated[$item['a']];
                        $b = $calculated[$item['b']];
                        $calculated[$name] = [(int)(($a[0] + $b[0]) / 2), (int)(($a[1] + $b[1]) / 2)];

                        //So, if X were at 123,456 and Y were at 121,464, then Z would be at 122,460
                    } else {
                        $instructions[$name] = $item;
                    }
                    break;
            };

        } while ($instructions !== [] && !isset($calculated['SHOVEL']));


        return implode(',', $calculated['SHOVEL']);
    }

    /**
     * X can't be reached one location at a time: its parents depend on names nothing defines.
     * But those unknowns cancel out of X, so solve every instruction at once as a linear system.
     * One unknown per name, one equation per instruction, same coefficients for x and y:
     *   N is at x,y              N          = (x, y)
     *   N is dx,dy from F        N - F      = (dx, dy)
     *   N is between A and B     2N - A - B = (0, 0)
     * Repeated names matter: a second instruction for a name is an extra equation.
     */
    public function gold(Input $input, Params $params): int|string|null
    {
        // Pivot name => its equation, kept fully reduced: no other equation mentions a pivot name.
        /** @var array<string, array{array<string, float>, array{float, float}}> $pivots */
        $pivots = [];

        foreach ($this->parseInstructions($input) as [$name, $instruction]) {
            [$row, $rhs] = $this->equation($name, $instruction);

            // Pivot equations only mention their own pivot plus non-pivot names, so one pass is enough.
            foreach (array_keys($row) as $known) {
                if (isset($row[$known], $pivots[$known])) {
                    [$row, $rhs] = $this->subtract($row, $rhs, $pivots[$known], $row[$known]);
                }
            }
            if ([] === $row) {
                continue; // follows from the equations so far
            }

            // Pivot on X only when nothing else is left: then this equation is X = (x, y).
            $pivot = array_key_first(array_diff_key($row, ['X' => true])) ?? 'X';
            $scale = $row[$pivot];
            $row = array_map(static fn (float $c): float => $c / $scale, $row);
            $rhs = [$rhs[0] / $scale, $rhs[1] / $scale];

            foreach ($pivots as $other => $equation) {
                if (isset($equation[0][$pivot])) {
                    $pivots[$other] = $this->subtract($equation[0], $equation[1], [$row, $rhs], $equation[0][$pivot]);
                }
            }
            $pivots[$pivot] = [$row, $rhs];
        }

        $this->debug->line(sprintf('%d independent equations', count($pivots)));
        if (!isset($pivots['X']) || 1 !== count($pivots['X'][0])) {
            throw new \RuntimeException('The instructions do not fix the position of X.');
        }
        [$x, $y] = $pivots['X'][1];

        return sprintf('%d,%d', round($x), round($y));
    }

    /**
     * @param array{type: 'at', x: int, y: int}
     *     |array{type: 'offset', from: string, dx: int, dy: int}
     *     |array{type: 'between', a: string, b: string} $instruction
     * @return array{array<string, float>, array{float, float}} name => coefficient, right-hand side (x, y)
     */
    private function equation(string $name, array $instruction): array
    {
        [$terms, $rhs] = match ($instruction['type']) {
            'at' => [[[$name, 1.0]], [$instruction['x'], $instruction['y']]],
            'offset' => [[[$name, 1.0], [$instruction['from'], -1.0]], [$instruction['dx'], $instruction['dy']]],
            'between' => [[[$name, 2.0], [$instruction['a'], -1.0], [$instruction['b'], -1.0]], [0, 0]],
        };

        // Summed, so a name that appears twice (A is between A and B) gets one coefficient.
        $row = [];
        foreach ($terms as [$term, $coefficient]) {
            $row[$term] = ($row[$term] ?? 0.0) + $coefficient;
        }

        return [array_filter($row, static fn (float $c): bool => abs($c) > self::EPSILON), [(float) $rhs[0], (float) $rhs[1]]];
    }

    /**
     * Equation minus $factor times another equation. Coefficients that cancel are dropped.
     *
     * @param array<string, float> $row
     * @param array{float, float} $rhs
     * @param array{array<string, float>, array{float, float}} $other
     * @return array{array<string, float>, array{float, float}}
     */
    private function subtract(array $row, array $rhs, array $other, float $factor): array
    {
        foreach ($other[0] as $name => $coefficient) {
            $row[$name] = ($row[$name] ?? 0.0) - $factor * $coefficient;
            if (abs($row[$name]) < self::EPSILON) {
                unset($row[$name]);
            }
        }

        return [$row, [$rhs[0] - $factor * $other[1][0], $rhs[1] - $factor * $other[1][1]]];
    }

    /**
     * Location name => its last instruction (Silver).
     *
     * @return array<string, array{type: 'at', x: int, y: int}
     *     |array{type: 'offset', from: string, dx: int, dy: int}
     *     |array{type: 'between', a: string, b: string}>
     */
    private function parseLines(Input $input): array
    {
        $locations = [];
        foreach ($this->parseInstructions($input) as [$name, $instruction]) {
            $locations[$name] = $instruction;
        }

        return $locations;
    }

    /**
     * Every instruction in input order, as [name, instruction]. A name can have more than one
     * (the Puzzle Input defines 183 names two or three times), and an instruction can refer to a
     * name that is never defined (G is +0,-0 from H in the example).
     *
     * @return list<array{string, array{type: 'at', x: int, y: int}
     *     |array{type: 'offset', from: string, dx: int, dy: int}
     *     |array{type: 'between', a: string, b: string}}>
     */
    private function parseInstructions(Input $input): array
    {
        $instructions = [];
        foreach ($input->lines() as $line) {
            $line = trim($line);
            $instructions[] = [(string) strstr($line, ' ', true), match (true) {
                1 === preg_match('/^[A-Z]+ is at (-?\d+),(-?\d+)$/', $line, $m)
                => ['type' => 'at', 'x' => (int)$m[1], 'y' => (int)$m[2]],
                1 === preg_match('/^[A-Z]+ is ([+-]\d+),([+-]\d+) from ([A-Z]+)$/', $line, $m)
                => ['type' => 'offset', 'from' => $m[3], 'dx' => (int)$m[1], 'dy' => (int)$m[2]],
                1 === preg_match('/^[A-Z]+ is between ([A-Z]+) and ([A-Z]+)$/', $line, $m)
                => ['type' => 'between', 'a' => $m[1], 'b' => $m[2]],
                default => throw new \UnexpectedValueException('Bad data: ' . $line),
            }];
        }

        return $instructions;
    }
}
