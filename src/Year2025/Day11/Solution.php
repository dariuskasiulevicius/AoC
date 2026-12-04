<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day11;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Reactor: devices and the devices their outputs lead to. Data only flows forward along outputs.
 * Silver counts the different paths from the device `you` to the device `out`.
 * Gold counts the paths from `svr` to `out` that visit both `dac` and `fft`, in either order.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 5)]
#[TestCase(Part::Gold, 'Fixture02.txt', 2)]
#[Answer(Part::Silver, 613)]
#[Answer(Part::Gold, 372918445876116)]
final class Solution extends AbstractSolution
{
    private const string YOU = 'you';
    private const string SERVER = 'svr';
    private const string OUT = 'out';
    private const array CHECKPOINTS = ['dac', 'fft'];

    public function silver(Input $input, Params $params): int|string|null
    {
        return $this->paths($this->parse($input), self::YOU, self::OUT);
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        $outputs = $this->parse($input);
        [$a, $b] = self::CHECKPOINTS;

        // A path visits the checkpoints either a first or b first. Each order splits the path into
        // three independent legs, so its count is the product of the legs' counts.
        $total = 0;
        $middles = [];
        foreach ([[$a, $b], [$b, $a]] as [$first, $second]) {
            $legs = [
                $this->paths($outputs, self::SERVER, $first),
                $middles[] = $this->paths($outputs, $first, $second),
                $this->paths($outputs, $second, self::OUT),
            ];
            $paths = array_product($legs);
            $total += $paths;
            if (!\is_int($paths) || !\is_int($total)) {
                throw new \OverflowException('Path count overflows an int');
            }
            $this->debug->line(\sprintf(
                '%s → %s → %s → %s: %s = %d paths',
                self::SERVER,
                $first,
                $second,
                self::OUT,
                implode(' × ', $legs),
                $paths,
            ));
        }

        // Paths both from a to b and from b to a would make a loop, and endlessly many paths.
        if ($middles[0] > 0 && $middles[1] > 0) {
            throw new \UnexpectedValueException(\sprintf('Loop through %s and %s', $a, $b));
        }

        return $total;
    }

    /**
     * Paths from device `from` to device `to`.
     *
     * @param array<string, list<string>> $outputs
     */
    private function paths(array $outputs, string $from, string $to): int
    {
        if (!isset($outputs[$from])) {
            throw new \UnexpectedValueException('No device ' . $from);
        }

        $memo = [];
        $visiting = [];
        $paths = $this->countPaths($from, $to, $outputs, $memo, $visiting);
        $this->debug->line(\sprintf('%s → %s: %d paths, %d devices searched', $from, $to, $paths, \count($memo)));

        return $paths;
    }

    /**
     * Paths from `device` to `to`: the sum over its outputs, remembered per device. A device
     * with no outputs is a dead end. A loop would allow endlessly many paths, so it is an error.
     *
     * @param array<string, list<string>> $outputs
     * @param array<string, int> $memo device => paths to `to`, for devices already counted
     * @param array<string, true> $visiting devices on the path being followed
     */
    private function countPaths(string $device, string $to, array $outputs, array &$memo, array &$visiting): int
    {
        if ($to === $device) {
            return 1;
        }
        if (isset($memo[$device])) {
            return $memo[$device];
        }
        if (isset($visiting[$device])) {
            throw new \UnexpectedValueException('Loop through device ' . $device);
        }

        $visiting[$device] = true;
        $total = 0;
        foreach ($outputs[$device] ?? [] as $next) {
            $total += $this->countPaths($next, $to, $outputs, $memo, $visiting);
        }
        unset($visiting[$device]);

        if (!\is_int($total)) {
            throw new \OverflowException(\sprintf('Path count from %s to %s overflows an int', $device, $to));
        }

        return $memo[$device] = $total;
    }

    /**
     * @return array<string, list<string>> device => devices its outputs lead to
     */
    private function parse(Input $input): array
    {
        $outputs = [];
        foreach ($input as $line) {
            if (1 !== preg_match('/^\s*(\w+):((?:\s+\w+)*)\s*$/', $line, $m)) {
                throw new \UnexpectedValueException('Bad device: ' . $line);
            }
            if (isset($outputs[$m[1]])) {
                throw new \UnexpectedValueException('Device listed twice: ' . $m[1]);
            }
            $outputs[$m[1]] = preg_split('/\s+/', $m[2], flags: \PREG_SPLIT_NO_EMPTY);
        }

        return $outputs;
    }
}
