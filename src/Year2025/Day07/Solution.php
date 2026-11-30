<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day07;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

/**
 * Laboratories: a tachyon beam enters at S and moves down. A splitter (^) stops a beam and
 * starts new beams just left and right of it; beams landing in the same column merge.
 * Silver counts how many times a beam is split; Gold counts the timelines of a single particle
 * that takes both sides of every splitter.
 */
#[TestCase(Part::Silver, 'Fixture01.txt', 21)]
#[TestCase(Part::Gold, 'Fixture01.txt', 40)]
#[Answer(Part::Silver, 1550)]
#[Answer(Part::Gold, 9897897326778)]
final class Solution extends AbstractSolution
{
    private const string START = 'S';
    private const string SPLITTER = '^';

    public function silver(Input $input, Params $params): int|string|null
    {
        return $this->traceBeams($input)['splits'];
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return $this->traceBeams($input)['timelines'];
    }

    /**
     * Sends the beam down the manifold row by row.
     *
     * A beam is tracked per column with the number of timelines that put it there. Beams landing
     * in the same column merge into one beam (Silver), but their timelines add up (Gold): a split
     * hands every timeline of the beam to both new beams.
     *
     * @return array{splits: int, timelines: int}
     */
    private function traceBeams(Input $input): array
    {
        [$rows, $startX, $startY] = $this->parse($input);
        $width = \strlen($rows[0]);

        $beams = [$startX => 1];
        $splits = 0;
        foreach (\array_slice($rows, $startY + 1, preserve_keys: true) as $y => $row) {
            $next = [];
            foreach ($beams as $x => $timelines) {
                if (self::SPLITTER !== $row[$x]) {
                    $next[$x] = ($next[$x] ?? 0) + $timelines;
                    continue;
                }
                ++$splits;
                if ($x > 0) {
                    $next[$x - 1] = ($next[$x - 1] ?? 0) + $timelines;
                }
                if ($x < $width - 1) {
                    $next[$x + 1] = ($next[$x + 1] ?? 0) + $timelines;
                }
            }
            $beams = $next;
            $this->debug->line(\sprintf(
                'Row %d: %d beams, %d splits, %s timelines',
                $y,
                \count($beams),
                $splits,
                array_sum($beams),
            ));
        }

        $timelines = array_sum($beams);
        if (!\is_int($timelines)) {
            throw new \OverflowException('Timeline count overflows an int');
        }

        return ['splits' => $splits, 'timelines' => $timelines];
    }

    /**
     * The manifold rows and the start position.
     *
     * @return array{list<string>, int, int} [rows, start x, start y]
     */
    private function parse(Input $input): array
    {
        $rows = $input->lines();
        if ([] === $rows) {
            throw new \UnexpectedValueException('Empty manifold');
        }

        $width = \strlen($rows[0]);
        $start = null;
        $startY = null;
        foreach ($rows as $y => $row) {
            if (\strlen($row) !== $width) {
                throw new \UnexpectedValueException(\sprintf('Row %d is %d wide, expected %d', $y, \strlen($row), $width));
            }
            if (1 !== preg_match('/^[.^S]+$/', $row)) {
                throw new \UnexpectedValueException(\sprintf('Bad row %d: %s', $y, $row));
            }
            $x = strpos($row, self::START);
            if (false !== $x) {
                if (null !== $start || substr_count($row, self::START) > 1) {
                    throw new \UnexpectedValueException('More than one start');
                }
                $start = $x;
                $startY = $y;
            }
        }
        if (null === $start) {
            throw new \UnexpectedValueException('No start');
        }

        return [$rows, $start, $startY];
    }
}
