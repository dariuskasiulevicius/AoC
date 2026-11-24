<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

/**
 * One daily puzzle of a Year on the shared Harness, located by convention:
 * src/YearYYYY/DayNN/Solution.php → AdventOfCode\YearYYYY\DayNN\Solution.
 */
final readonly class Day
{
    /** Years before this are Frozen Years with their own harness copies (ADR-0001). */
    public const int FIRST_YEAR = 2025;

    public function __construct(
        public int $year,
        public int $number,
    ) {
        if ($year < self::FIRST_YEAR) {
            throw new \InvalidArgumentException(\sprintf(
                'Year %d is a Frozen Year; the shared Harness serves %d onward.',
                $year,
                self::FIRST_YEAR,
            ));
        }
        if ($number < 1 || $number > 25) {
            throw new \InvalidArgumentException(\sprintf('Day must be 1–25, got %d.', $number));
        }
    }

    public static function fromArguments(string $year, string $day): self
    {
        return new self(self::toInt($year, 'Year'), self::toInt($day, 'Day'));
    }

    public static function yearFromArgument(string $year): int
    {
        $value = self::toInt($year, 'Year');
        if ($value < self::FIRST_YEAR) {
            throw new \InvalidArgumentException(\sprintf(
                'Year %d is a Frozen Year; the shared Harness serves %d onward.',
                $value,
                self::FIRST_YEAR,
            ));
        }

        return $value;
    }

    /**
     * Every Day of a Year that has a Solution, in order.
     *
     * @return list<self>
     */
    public static function allIn(int $year): array
    {
        $files = glob(self::sourceDirectory() . \sprintf('/Year%d/Day[0-9][0-9]/Solution.php', $year)) ?: [];
        sort($files);

        return array_map(
            static fn (string $file): self => new self($year, (int) substr(basename(\dirname($file)), 3)),
            $files,
        );
    }

    public static function sourceDirectory(): string
    {
        return \dirname(__DIR__);
    }

    public function directory(): string
    {
        return \sprintf('%s/Year%d/Day%02d', self::sourceDirectory(), $this->year, $this->number);
    }

    public function namespace(): string
    {
        return \sprintf('AdventOfCode\\Year%d\\Day%02d', $this->year, $this->number);
    }

    /**
     * @return class-string<AbstractSolution>
     */
    public function solutionClass(): string
    {
        $class = $this->namespace() . '\\Solution';
        if (!class_exists($class)) {
            throw new \RuntimeException(\sprintf(
                '%s has no Solution (%s). Create it with: ./run make %d %d',
                $this->label(),
                $class,
                $this->year,
                $this->number,
            ));
        }
        if (!is_subclass_of($class, AbstractSolution::class)) {
            throw new \RuntimeException(\sprintf('%s must extend %s.', $class, AbstractSolution::class));
        }

        return $class;
    }

    public function solution(Debug $debug): AbstractSolution
    {
        $class = $this->solutionClass();

        return new $class($debug);
    }

    /**
     * Resolves a file name inside the Day directory first, then as a path (absolute or relative to cwd).
     */
    public function file(string $name): string
    {
        $inDay = $this->directory() . '/' . $name;
        if (is_file($inDay) || !is_file($name)) {
            return $inDay;
        }

        return $name;
    }

    public function puzzleInput(): string
    {
        return $this->directory() . '/Data.txt';
    }

    public function label(): string
    {
        return \sprintf('%d Day %d', $this->year, $this->number);
    }

    private static function toInt(string $value, string $what): int
    {
        if (!ctype_digit($value)) {
            throw new \InvalidArgumentException(\sprintf('%s must be a number, got "%s".', $what, $value));
        }

        return (int) $value;
    }
}
