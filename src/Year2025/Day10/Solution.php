<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day10;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Factory: per machine, an indicator light diagram, buttons that each toggle a set of lights,
 * and joltage requirements.
 * Silver sums, over all machines, the fewest button presses that turn the lights (all off at
 * first) into the diagram. In Gold a button instead adds 1 to each of its counters (all 0 at
 * first), and the sum is of the fewest presses that bring the counters to the joltage requirements.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 7)]
#[TestCase(Part::Gold, 'Fixture01.txt', 33)]
#[Answer(Part::Silver, 578)]
#[Answer(Part::Gold, 20709)]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $total = 0;
        foreach ($this->parse($input) as $machine) {
            $presses = $this->fewestTogglePresses($machine);
            $this->debug->line(\sprintf('%s: %d presses', $machine['diagram'], $presses));
            $total += $presses;
        }

        return $total;
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $total = 0;
        foreach ($this->parse($input) as $machine) {
            $patterns = $this->pressPatterns($machine['buttons'], \count($machine['joltage']));
            $memo = [];
            $presses = $this->fewestJoltagePresses($machine['joltage'], $patterns, $memo);
            if (null === $presses) {
                throw new \UnexpectedValueException('No button presses reach {' . implode(',', $machine['joltage']) . '}');
            }
            $this->debug->line(\sprintf('{%s}: %d presses', implode(',', $machine['joltage']), $presses));
            $total += $presses;
        }

        return $total;
    }

    /**
     * Fewest presses that raise the counters from 0 to exactly `levels`, or null if none do.
     *
     * Split any solution's press counts into odd parts and the rest: x = s + 2y, s pressing each
     * button 0 or 1 times. The buttons in s must give every counter the right parity, and y must
     * then solve the halved remainder (levels - effect of s) / 2. So try each parity-matching
     * press-once pattern and recurse on the halved levels: x costs |s| + 2|y|.
     *
     * @param list<int> $levels
     * @param array<int, array<string, array{list<int>, int}>> $patterns
     * @param array<string, int|null> $memo
     */
    private function fewestJoltagePresses(array $levels, array $patterns, array &$memo): ?int
    {
        if (0 === max($levels)) {
            return 0;
        }
        $key = implode(',', $levels);
        if (\array_key_exists($key, $memo)) {
            return $memo[$key];
        }

        $best = null;
        foreach ($patterns[$this->parity($levels)] ?? [] as [$effect, $count]) {
            $half = [];
            foreach ($levels as $counter => $level) {
                $rest = $level - $effect[$counter];
                if ($rest < 0) {
                    continue 2;
                }
                $half[] = $rest >> 1;
            }
            $presses = $this->fewestJoltagePresses($half, $patterns, $memo);
            if (null !== $presses && (null === $best || $count + 2 * $presses < $best)) {
                $best = $count + 2 * $presses;
            }
        }

        return $memo[$key] = $best;
    }

    /**
     * Every way to press each button at most once, grouped by the parity of the counters it
     * produces. Patterns with the same effect keep only the fewest presses.
     *
     * @param list<list<int>> $buttons
     *
     * @return array<int, array<string, array{list<int>, int}>> parity => effect key => [effect, presses]
     */
    private function pressPatterns(array $buttons, int $counters): array
    {
        $effects = [array_fill(0, $counters, 0)];
        $presses = [0];
        $patterns = [0 => [implode(',', $effects[0]) => [$effects[0], 0]]];
        for ($set = 1; $set < 1 << \count($buttons); ++$set) {
            // Build on the set without its lowest button, already computed.
            $lowest = $set & -$set;
            $button = \strlen(decbin($lowest)) - 1;
            $effect = $effects[$set ^ $lowest];
            foreach ($buttons[$button] as $counter) {
                ++$effect[$counter];
            }
            $effects[$set] = $effect;
            $presses[$set] = $presses[$set ^ $lowest] + 1;

            $parity = $this->parity($effect);
            $key = implode(',', $effect);
            if (!isset($patterns[$parity][$key]) || $patterns[$parity][$key][1] > $presses[$set]) {
                $patterns[$parity][$key] = [$effect, $presses[$set]];
            }
        }

        return $patterns;
    }

    /**
     * Bit i set when counter i is odd.
     *
     * @param list<int> $levels
     */
    private function parity(array $levels): int
    {
        $parity = 0;
        foreach ($levels as $counter => $level) {
            if (1 === ($level & 1)) {
                $parity |= 1 << $counter;
            }
        }

        return $parity;
    }

    /**
     * Breadth-first search over light states (bit i = light i), one press per step. Pressing a
     * button twice undoes it, so the first time the diagram is reached is the fewest presses.
     *
     * @param array{diagram: string, target: int, buttons: list<list<int>>, joltage: list<int>} $machine
     */
    private function fewestTogglePresses(array $machine): int
    {
        $masks = array_map(
            static fn (array $lights): int => array_reduce($lights, static fn (int $mask, int $light): int => $mask | (1 << $light), 0),
            $machine['buttons'],
        );

        $presses = [0 => 0];
        $queue = new \SplQueue();
        $queue->enqueue(0);
        while (!$queue->isEmpty()) {
        $state = $queue->dequeue();
            if ($state === $machine['target']) {
                return $presses[$state];
            }
            foreach ($masks as $mask) {
                $next = $state ^ $mask;
                if (!isset($presses[$next])) {
                    $presses[$next] = $presses[$state] + 1;
                    $queue->enqueue($next);
                }
            }
        }

        throw new \UnexpectedValueException('No button presses reach ' . $machine['diagram']);
    }

    /**
     * @return list<array{diagram: string, target: int, buttons: list<list<int>>, joltage: list<int>}>
     */
    private function parse(Input $input): array
    {
        $machines = [];
        foreach ($input as $line) {
            if (1 !== preg_match('/^\s*\[([.#]+)\]((?:\s+\(\d+(?:,\d+)*\))+)\s+\{(\d+(?:,\d+)*)\}\s*$/', $line, $m)) {
                throw new \UnexpectedValueException('Bad machine: ' . $line);
            }
            $size = \strlen($m[1]);

            $target = 0;
            for ($light = 0; $light < $size; ++$light) {
                if ('#' === $m[1][$light]) {
                    $target |= 1 << $light;
                }
            }

            preg_match_all('/\(([\d,]+)\)/', $m[2], $groups);
            $buttons = [];
            foreach ($groups[1] as $group) {
                $lights = array_map('intval', explode(',', $group));
                foreach ($lights as $light) {
                    if ($light >= $size) {
                        throw new \UnexpectedValueException(\sprintf('Button (%s) toggles missing light %d: %s', $group, $light, $line));
                    }
                }
                $buttons[] = $lights;
            }

            $joltage = array_map('intval', explode(',', $m[3]));
            if (\count($joltage) !== $size) {
                throw new \UnexpectedValueException(\sprintf('%d joltages for %d lights: %s', \count($joltage), $size, $line));
            }

            $machines[] = ['diagram' => $m[1], 'target' => $target, 'buttons' => $buttons, 'joltage' => $joltage];
        }

        return $machines;
    }
}
