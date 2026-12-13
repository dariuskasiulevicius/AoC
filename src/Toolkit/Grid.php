<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * A rectangular grid of single-character cells addressed by Point (0,0 = top-left).
 *
 * @implements \IteratorAggregate<Point, string>
 */
final class Grid implements \IteratorAggregate, \Stringable
{
    /**
     * @param list<list<string>> $rows
     */
    private function __construct(
        private array $rows,
        public readonly int $width,
        public readonly int $height,
    ) {
    }

    /**
     * Ragged lines are padded on the right with $pad.
     *
     * @param list<string> $lines
     */
    public static function fromLines(array $lines, string $pad = ' '): self
    {
        $width = [] === $lines ? 0 : max(array_map('strlen', $lines));
        $rows = array_map(
            static fn (string $line): array => str_split(str_pad($line, $width, $pad)),
            $lines,
        );

        return new self(array_values($rows), $width, \count($rows));
    }

    public static function filled(int $width, int $height, string $value = '.'): self
    {
        return new self(array_fill(0, $height, array_fill(0, $width, $value)), $width, $height);
    }

    public function contains(Point $point): bool
    {
        return $point->x >= 0 && $point->y >= 0 && $point->x < $this->width && $point->y < $this->height;
    }

    /**
     * The cell value, or null outside the grid.
     */
    public function get(Point $point): ?string
    {
        return $this->rows[$point->y][$point->x] ?? null;
    }

    public function set(Point $point, string $value): void
    {
        if (!$this->contains($point)) {
            throw new \OutOfRangeException(\sprintf('Point %s is outside the %dx%d grid.', $point, $this->width, $this->height));
        }
        $this->rows[$point->y][$point->x] = $value;
    }

    /**
     * In-grid neighbours of a point, keyed by the direction they lie in from it: 'N', 'E', 'S', 'W'
     * (clockwise from up), or all eight with $diagonal. Off-grid sides are left out.
     * Direction::from($key) turns a key back into a Direction.
     *
     * @return array<value-of<Direction>, Point>
     */
    public function neighbours(Point $point, bool $diagonal = false): array
    {
        $neighbours = [];
        foreach ($diagonal ? Direction::cases() : Direction::cardinals() as $direction) {
            $next = $point->move($direction);
            if ($this->contains($next)) {
                $neighbours[$direction->value] = $next;
            }
        }

        return $neighbours;
    }

    /**
     * @return list<Point> every point holding $value, row by row
     */
    public function find(string $value): array
    {
        $found = [];
        foreach ($this as $point => $cell) {
            if ($cell === $value) {
                $found[] = $point;
            }
        }

        return $found;
    }

    public function findFirst(string $value): ?Point
    {
        foreach ($this as $point => $cell) {
            if ($cell === $value) {
                return $point;
            }
        }

        return null;
    }

    /**
     * @return \Generator<Point, string>
     */
    public function getIterator(): \Generator
    {
        foreach ($this->rows as $y => $row) {
            foreach ($row as $x => $cell) {
                yield new Point($x, $y) => $cell;
            }
        }
    }

    public function __toString(): string
    {
        return implode("\n", array_map(static fn (array $row): string => implode('', $row), $this->rows));
    }
}
