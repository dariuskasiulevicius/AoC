<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Command;

use AdventOfCode\Harness\Debug;
use AdventOfCode\Harness\Day;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Harness\PartRun;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shared plumbing for Harness commands: --memory and running a Part with a fresh Solution.
 */
abstract class HarnessCommand extends Command
{
    private const string DEFAULT_MEMORY = '2G';

    protected function configure(): void
    {
        $this->addOption(
            'memory',
            null,
            InputOption::VALUE_REQUIRED,
            'PHP memory_limit for this run, e.g. 512M, 8G, or -1 for unlimited',
            self::DEFAULT_MEMORY,
        );
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $memory = (string) $input->getOption('memory');
        if (1 !== preg_match('/^(-1|\d+[KMG]?)$/i', $memory)) {
            throw new \InvalidArgumentException(\sprintf('Invalid --memory "%s"; use e.g. 512M, 8G or -1.', $memory));
        }
        ini_set('memory_limit', $memory);
    }

    /**
     * A fresh Solution per Part, so state kept in properties never leaks from Silver into Gold.
     */
    protected function runPart(Day $day, Part $part, string $file, Params $params, Debug $debug): PartRun
    {
        return PartRun::execute($day->solution($debug), $part, $file, $params);
    }

    protected static function formatSeconds(float $seconds): string
    {
        return \sprintf('%.4f', $seconds);
    }
}
