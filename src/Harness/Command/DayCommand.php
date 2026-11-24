<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Command;

use AdventOfCode\Harness\Day;
use AdventOfCode\Harness\Debug;
use AdventOfCode\Harness\Part;
use AdventOfCode\Harness\SolutionSpec;
use AdventOfCode\Toolkit\Input;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('day', 'Run Silver and Gold on the Puzzle Input (or another file) with the default Parameters')]
final class DayCommand extends HarnessCommand
{
    protected function configure(): void
    {
        parent::configure();
        $this
            ->addArgument('year', InputArgument::REQUIRED, 'Year, e.g. 2025')
            ->addArgument('day', InputArgument::REQUIRED, 'Day number, 1–25')
            ->addOption('data', 'd', InputOption::VALUE_REQUIRED, 'Input file: a name inside the Day directory, or a path', 'Data.txt');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $day = Day::fromArguments((string) $input->getArgument('year'), (string) $input->getArgument('day'));
        $spec = SolutionSpec::of($day->solutionClass());
        $file = $day->file((string) $input->getOption('data'));

        if (!is_file($file)) {
            $output->writeln(\sprintf('<error>Input file not found: %s</error>', $file));

            return self::FAILURE;
        }
        if (Input::fromFile($file)->isEmpty()) {
            $output->writeln(\sprintf('<error>Input file is empty — paste the input into %s</error>', $file));

            return self::FAILURE;
        }

        $debug = Debug::to($output);
        $params = $spec->params([], $day->label() . ' ' . basename($file));
        $rows = [];
        foreach (Part::cases() as $part) {
            $run = $this->runPart($day, $part, $file, $params, $debug);
            $rows[] = [$part->value, $run->isPending() ? '—' : (string) $run->answer, self::formatSeconds($run->seconds)];
        }

        (new Table($output))
            ->setHeaderTitle($day->label())
            ->setHeaders(['Part', 'Answer', 'Time (s)'])
            ->setRows($rows)
            ->setStyle('box-double')
            ->render();

        if ($output->isVerbose()) {
            $output->writeln(\sprintf(
                'Input: %s | Memory peak: %.1f MB',
                $file,
                memory_get_peak_usage(true) / 1024 / 1024,
            ));
        }

        return self::SUCCESS;
    }
}
