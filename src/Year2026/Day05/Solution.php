<?php

declare(strict_types=1);

namespace AdventOfCode\Year2026\Day05;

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

#[TestCase(Part::Silver, 'Fixture01.txt', 4268)]
#[TestCase(Part::Gold, 'Fixture01.txt', 35332647)]
#[Answer(Part::Silver, 25131)]
#[Answer(Part::Gold, 40235559)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $actions = $this->parseButtons($input);
        $answers = [0 => 1];
        for ($i = 1; $i <= 3; $i++) {
            $last = [];
            foreach ($answers as $item => $val) {
                foreach ($actions as $action) {
                    $last[$this->doAction($action, $item)] = 1;
                }
            }
            foreach ($last as $key => $item) {
                $answers[$key] = $item;
            }
        }

        return array_sum(array_keys($answers));
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $actions = $this->parseButtons($input);
        $answers = [0 => 1];
        do {
            $last = [];
            foreach ($answers as $item => $val) {
                foreach ($actions as $action) {
                    $last[$this->doAction($action, $item)] = 1;
                }
            }
            $continue = false;
            foreach ($last as $key => $item) {
                if (!isset($answers[$key]) && $key < 10000) {
                    $answers[$key] = $item;
                    $continue = true;
                }
            }
        } while ($continue);

        return array_sum(array_keys($answers));
    }

    private function doAction($action, $item): int
    {
        match ($action['op']) {
            'append' => $item = $item * 10 + $action['digits'],
            'mul' => $item = $item * $action['by'],
            'div' => $item = (int)floor($item / $action['by']),
            'replace' => $item = (int)str_replace($action['from'], $action['to'], (string)$item),
            'oct' => $item = (int)decoct($item),
            'bksp' => $item = (int)($item / 10),
            default => throw new \UnexpectedValueException('Unknown button: [' . $action['op'] . ']'),
        };

        return $item;
    }

    /**
     * Buttons in input order. Digit operands stay strings where the button works on digits (append, replace),
     * ints where it works on the value (multiply, divide).
     *
     * @return list<array{op: 'append', digits: string}
     *     |array{op: 'mul'|'div', by: int}
     *     |array{op: 'replace', from: string, to: string}
     *     |array{op: 'oct'|'bksp'}>
     */
    private function parseButtons(Input $input): array
    {
        preg_match_all('/\[([^\]]+)\]/', $input->raw(), $matches);

        $buttons = [];
        foreach ($matches[1] as $label) {
            $buttons[] = match (true) {
                1 === preg_match('/^(\d+)$/', $label, $m) => ['op' => 'append', 'digits' => $m[1]],
                1 === preg_match('/^\*(\d+)$/', $label, $m) => ['op' => 'mul', 'by' => (int)$m[1]],
                1 === preg_match('/^\/(\d+)$/', $label, $m) => ['op' => 'div', 'by' => (int)$m[1]],
                1 === preg_match('/^(\d+)->(\d+)$/', $label, $m) => ['op' => 'replace', 'from' => $m[1], 'to' => $m[2]],
                'oct' === $label => ['op' => 'oct'],
                'bksp' === $label => ['op' => 'bksp'],
                default => throw new \UnexpectedValueException('Unknown button: [' . $label . ']'),
            };
        }

        return $buttons;
    }
}
