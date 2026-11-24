<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * Compass directions in clockwise order. N is "up" (y - 1) in screen coordinates.
 */
enum Direction: string
{
    case N = 'N';
    case NE = 'NE';
    case E = 'E';
    case SE = 'SE';
    case S = 'S';
    case SW = 'SW';
    case W = 'W';
    case NW = 'NW';

    /**
     * @return list<self> N, E, S, W
     */
    public static function cardinals(): array
    {
        return [self::N, self::E, self::S, self::W];
    }

    /**
     * Parses arrows (^ > v <), letters U R D L and compass letters N E S W.
     */
    public static function fromChar(string $char): self
    {
        return match ($char) {
            '^', 'U', 'N' => self::N,
            '>', 'R', 'E' => self::E,
            'v', 'D', 'S' => self::S,
            '<', 'L', 'W' => self::W,
            default => throw new \InvalidArgumentException(\sprintf('Not a direction: "%s".', $char)),
        };
    }

    public function delta(): Point
    {
        return match ($this) {
            self::N => new Point(0, -1),
            self::NE => new Point(1, -1),
            self::E => new Point(1, 0),
            self::SE => new Point(1, 1),
            self::S => new Point(0, 1),
            self::SW => new Point(-1, 1),
            self::W => new Point(-1, 0),
            self::NW => new Point(-1, -1),
        };
    }

    /** 90° clockwise. */
    public function turnRight(): self
    {
        return $this->rotate(2);
    }

    /** 90° counter-clockwise. */
    public function turnLeft(): self
    {
        return $this->rotate(-2);
    }

    public function opposite(): self
    {
        return $this->rotate(4);
    }

    private function rotate(int $eighths): self
    {
        $cases = self::cases();
        $index = array_search($this, $cases, true);

        return $cases[($index + $eighths + 8) % 8];
    }
}
