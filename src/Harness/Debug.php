<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Debug channel for Solutions. Writes only at -v or higher, to stderr,
 * so it never mixes with the answer table.
 */
final readonly class Debug
{
    private function __construct(private ?OutputInterface $output)
    {
    }

    public static function to(OutputInterface $output): self
    {
        if (!$output->isVerbose()) {
            return self::silent();
        }

        return new self($output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output);
    }

    public static function silent(): self
    {
        return new self(null);
    }

    public function enabled(): bool
    {
        return null !== $this->output;
    }

    public function line(string $message): void
    {
        $this->output?->writeln($message, OutputInterface::OUTPUT_RAW);
    }

    /**
     * Prints a Toolkit Grid (or any multi-line string) followed by a blank line.
     */
    public function grid(\Stringable|string $grid): void
    {
        $this->output?->writeln([(string) $grid, ''], OutputInterface::OUTPUT_RAW);
    }

    public function dump(mixed $value): void
    {
        $this->output?->writeln(print_r($value, true), OutputInterface::OUTPUT_RAW);
    }
}
