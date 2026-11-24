<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * A grid position. Screen coordinates: x grows right, y grows down (row index).
 */
final readonly class Point
{
    public function __construct(
        public int $x,
        public int $y,
    ) {
    }

    public static function fromKey(string $key): self
    {
        [$x, $y] = explode(',', $key);

        return new self((int) $x, (int) $y);
    }

    /**
     * Stable string key for array maps and visited sets: "x,y".
     */
    public function key(): string
    {
        return $this->x . ',' . $this->y;
    }

    public function add(self $other): self
    {
        return new self($this->x + $other->x, $this->y + $other->y);
    }

    public function move(Direction $direction, int $steps = 1): self
    {
        $delta = $direction->delta();

        return new self($this->x + $delta->x * $steps, $this->y + $delta->y * $steps);
    }

    /**
     * @return list<self> up, right, down, left
     */
    public function neighbours4(): array
    {
        return array_map(fn (Direction $d): self => $this->move($d), Direction::cardinals());
    }

    /**
     * @return list<self> all eight surrounding points, clockwise from up
     */
    public function neighbours8(): array
    {
        return array_map(fn (Direction $d): self => $this->move($d), Direction::cases());
    }

    public function manhattan(self $other): int
    {
        return abs($this->x - $other->x) + abs($this->y - $other->y);
    }

    public function equals(self $other): bool
    {
        return $this->x === $other->x && $this->y === $other->y;
    }

    public function __toString(): string
    {
        return $this->key();
    }
}
