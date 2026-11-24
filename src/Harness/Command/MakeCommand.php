<?php

declare(strict_types=1);

namespace AdventOfCode\Harness\Command;

use AdventOfCode\Harness\Day;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('make', 'Scaffold a Day: Solution.php, empty Fixture01.txt and empty Data.txt')]
final class MakeCommand extends HarnessCommand
{
    private const string TEMPLATE = __DIR__ . '/../Template/Solution.php.tpl';

    protected function configure(): void
    {
        parent::configure();
        $this
            ->addArgument('year', InputArgument::REQUIRED, 'Year, e.g. 2025')
            ->addArgument('day', InputArgument::REQUIRED, 'Day number, 1–25');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $day = Day::fromArguments((string) $input->getArgument('year'), (string) $input->getArgument('day'));
        $directory = $day->directory();

        if (file_exists($directory)) {
            $output->writeln(\sprintf('<error>%s already exists: %s</error>', $day->label(), $directory));

            return self::FAILURE;
        }
        if (!mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create ' . $directory);
        }

        $template = file_get_contents(self::TEMPLATE);
        if (false === $template) {
            throw new \RuntimeException('Cannot read template ' . self::TEMPLATE);
        }
        $files = [
            'Solution.php' => str_replace('{{namespace}}', $day->namespace(), $template),
            'Fixture01.txt' => '',
            'Data.txt' => '',
        ];
        foreach ($files as $name => $content) {
            file_put_contents($directory . '/' . $name, $content);
        }

        $output->writeln([
            \sprintf('<info>Created %s</info> in %s', $day->label(), $directory),
            '  Paste the Puzzle Input into Data.txt (gitignored) and the example into Fixture01.txt,',
            '  fill in the expected answers on the #[TestCase] attributes, then:',
            \sprintf('  ./run test %d %d', $day->year, $day->number),
        ]);

        return self::SUCCESS;
    }
}
