# Advent of Code in PHP

Solutions to [Advent of Code](https://adventofcode.com), 2015 and 2020 onward, on PHP and Symfony Console.

- **2025 onward** run through one shared harness and toolkit (`src/Harness`, `src/Toolkit`).
- **2015–2024** are frozen: each Year keeps its own older harness copy and is no longer run.

Vocabulary is in [CONTEXT.md](CONTEXT.md), decisions in [docs/adr](docs/adr), harness details in [docs/harness-2025.md](docs/harness-2025.md).

## Setup

```
composer install
```

Requires the newest PHP (8.6+) and Symfony Console 8.

## Usage

```
./run make 2025 5             # scaffold src/Year2025/Day05: Solution.php, Fixture01.txt, Data.txt
./run test 2025 5             # check Test Cases (and Accepted Answers, if Data.txt is present)
./run day  2025 5             # answer both Parts on the Puzzle Input
./run day  2025 5 -d Fixture01.txt -v   # another input, with debug output
./run test 2025               # check every Day of a Year
```

Every command accepts `--memory=2G` (the default; `-1` = unlimited). `test` exits 1 if anything fails.

## A Day

```php
#[Defaults(size: 71, limit: 1024)]                                                   // Parameters for the Puzzle Input
#[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7, 'limit' => 12])] // example from the puzzle text
#[Answer(Part::Silver, '292')]                                                       // answer AoC accepted
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null { /* ... */ }
    public function gold(Input $input, Params $params): int|string|null { return null; } // pending
}
```

Puzzle Inputs (`Data.txt`) are personal and gitignored — AoC asks not to redistribute them.
