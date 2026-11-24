<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Command;

use AdventOfCode\Harness\Day;
use AdventOfCode\Harness\Debug;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Harness\SolutionSpec;
use AdventOfCode\Toolkit\Input;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('test', 'Check Test Cases and Accepted Answers for one Day, or for every Day of a Year')]
final class TestCommand extends HarnessCommand
{
    private const string PASS = 'pass';
    private const string FAIL = 'FAIL';
    private const string PENDING = 'pending';
    private const string SKIPPED = 'skipped';

    /** @var array<string, int> */
    private array $totals = [];

    protected function configure(): void
    {
        parent::configure();
        $this
            ->addArgument('year', InputArgument::REQUIRED, 'Year, e.g. 2025')
            ->addArgument('day', InputArgument::OPTIONAL, 'Day number, 1–25; omit to check every Day of the Year');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $year = (string) $input->getArgument('year');
        $dayArgument = $input->getArgument('day');
        $days = null === $dayArgument
            ? Day::allIn(Day::yearFromArgument($year))
            : [Day::fromArguments($year, (string) $dayArgument)];

        if ([] === $days) {
            $output->writeln(\sprintf('<comment>No Days with a Solution in Year %s.</comment>', $year));

            return self::SUCCESS;
        }

        $this->totals = [self::PASS => 0, self::FAIL => 0, self::PENDING => 0, self::SKIPPED => 0];
        $debug = Debug::to($output);
        foreach ($days as $day) {
            $this->checkDay($day, $output, $debug);
        }

        $output->writeln(\sprintf(
            '%s %d passed, %d failed, %d pending, %d skipped',
            $this->totals[self::FAIL] > 0 ? '<error>FAILED</error>' : '<info>OK</info>',
            $this->totals[self::PASS],
            $this->totals[self::FAIL],
            $this->totals[self::PENDING],
            $this->totals[self::SKIPPED],
        ));

        return $this->totals[self::FAIL] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function checkDay(Day $day, OutputInterface $output, Debug $debug): void
    {
        $spec = SolutionSpec::of($day->solutionClass());
        $rows = [];

        foreach ($spec->testCases as $testCase) {
            $file = $day->file($testCase->fixture);
            $params = $spec->params($testCase->params, $day->label() . ' ' . $testCase->fixture);
            $rows[] = $this->check($day, $testCase->part, $testCase->fixture, $file, $params, $testCase->expected, false, $debug);
        }

        $puzzleInput = $day->puzzleInput();
        $hasPuzzleInput = is_file($puzzleInput) && !Input::fromFile($puzzleInput)->isEmpty();
        foreach (Part::cases() as $part) {
            $answer = $spec->answer($part);
            if (null === $answer) {
                continue;
            }
            if (!$hasPuzzleInput) {
                $rows[] = [$part->value, 'Puzzle Input', (string) $answer->answer, '', $this->status(self::SKIPPED), 'no local Data.txt'];
                continue;
            }
            $params = $spec->params([], $day->label() . ' Puzzle Input');
            $rows[] = $this->check($day, $part, 'Puzzle Input', $puzzleInput, $params, $answer->answer, true, $debug);
        }

        if ([] === $rows) {
            $output->writeln(\sprintf('<comment>%s: no Test Cases or Accepted Answers.</comment>', $day->label()));

            return;
        }

        (new Table($output))
            ->setHeaderTitle($day->label())
            ->setHeaders(['Part', 'Source', 'Expected', 'Actual', 'Status', 'Time (s)'])
            ->setRows($rows)
            ->setStyle('box-double')
            ->render();
    }

    /**
     * An Accepted Answer must always match; a Test Case may be pending (no expected value yet, or Part returns null).
     *
     * @return list<string>
     */
    private function check(
        Day $day,
        Part $part,
        string $source,
        string $file,
        Params $params,
        int|string|null $expected,
        bool $isAcceptedAnswer,
        Debug $debug,
    ): array {
        $expectedText = null === $expected ? '—' : (string) $expected;

        try {
            $run = $this->runPart($day, $part, $file, $params, $debug);
        } catch (\Throwable $e) {
            return [$part->value, $source, $expectedText, \sprintf('%s: %s', $e::class, $e->getMessage()), $this->status(self::FAIL), ''];
        }

        $status = match (true) {
            !$isAcceptedAnswer && (null === $expected || $run->isPending()) => self::PENDING,
            null !== $expected && $run->matches($expected) => self::PASS,
            default => self::FAIL,
        };

        return [
            $part->value,
            $source,
            $expectedText,
            $run->isPending() ? '—' : (string) $run->answer,
            $this->status($status),
            self::formatSeconds($run->seconds),
        ];
    }

    private function status(string $status): string
    {
        ++$this->totals[$status];

        return match ($status) {
            self::PASS => '<info>pass</info>',
            self::FAIL => '<error>FAIL</error>',
            self::PENDING => '<comment>pending</comment>',
            default => 'skipped',
        };
    }
}
