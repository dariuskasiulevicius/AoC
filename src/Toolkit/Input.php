<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * A Puzzle Input or Fixture. Iterating yields lines (1-based keys), like the Frozen Years' DataInput.
 *
 * @implements \IteratorAggregate<int, string>
 */
final readonly class Input implements \IteratorAggregate
{
    private function __construct(private string $raw)
    {
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new \RuntimeException('Input file not found: ' . $path);
        }

        $raw = file_get_contents($path);
        if (false === $raw) {
            throw new \RuntimeException('Cannot read input file: ' . $path);
        }

        return new self($raw);
    }

    public static function fromString(string $raw): self
    {
        return new self($raw);
    }

    /**
     * The whole input exactly as stored.
     */
    public function raw(): string
    {
        return $this->raw;
    }

    public function isEmpty(): bool
    {
        return '' === trim($this->raw);
    }

    /**
     * Lines without line endings. Leading and trailing spaces are kept; trailing empty lines are dropped.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $text = rtrim(str_replace("\r\n", "\n", $this->raw), "\n");

        return '' === $text ? [] : explode("\n", $text);
    }

    /**
     * Groups of lines separated by blank lines.
     *
     * @return list<list<string>>
     */
    public function blocks(): array
    {
        $blocks = [];
        $current = [];
        foreach ($this->lines() as $line) {
            if ('' === trim($line)) {
                if ([] !== $current) {
                    $blocks[] = $current;
                    $current = [];
                }
                continue;
            }
            $current[] = $line;
        }
        if ([] !== $current) {
            $blocks[] = $current;
        }

        return $blocks;
    }

    /**
     * Every signed integer in the input, in order.
     *
     * @return list<int>
     */
    public function ints(): array
    {
        return self::intsIn($this->raw);
    }

    /**
     * Every signed integer in a string, in order — handy for parsing a single line.
     *
     * @return list<int>
     */
    public static function intsIn(string $text): array
    {
        preg_match_all('/-?\d+/', $text, $matches);

        return array_map('intval', $matches[0]);
    }

    public function grid(): Grid
    {
        return Grid::fromLines($this->lines());
    }

    /**
     * @return \Generator<int, string>
     */
    public function getIterator(): \Generator
    {
        foreach ($this->lines() as $index => $line) {
            yield $index + 1 => $line;
        }
    }
}
