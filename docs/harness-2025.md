# Shared Harness for 2025+ — reference

Status: **built** (2026-11-24). Decision: ADR-0002. Terms: `CONTEXT.md`.

One Harness and one Toolkit serve every Year from 2025 on. Frozen Years (2015–2024) are untouched.

## Requirements (from 236 Puzzle Resolvers, 2020–2024)

| # | Evidence in Frozen Years | Requirement |
|---|---|---|
| R1 | 2024 Day 18 has the Puzzle Input values commented out and Fixture values live (`$end = [6, 6]; $limit = 12;`); Day 14 the opposite, so its Fixture Test Case fails | Parameters are declared data, overridable per Test Case — never toggled by commenting code |
| R2 | `aStar` re-implemented 12×, `printMap` 19×, `getKey` (`"x;y"` keys) 15×, `getNeighbors` 12×, `DIRECTIONS` constants everywhere | Toolkit: grid, point, direction, search |
| R3 | 234/236 iterate lines with `foreach`; `str_split` grid parsing in 91; `preg_match` in 17; `getFullLine()` in 4 (leading whitespace matters) | Toolkit `Input` helpers: lines, grid, blocks, ints — without losing leading whitespace |
| R4 | Gold re-implements Silver's parsing and logic; only 1 Gold references Silver | One Solution per Day; both Parts share private methods |
| R5 | 76 resolvers with live `echo`/`var_dump`/`print_r`/`var_export`, 32 with commented-out ones | Debug channel gated by `-v`; no raw output in Solutions |
| R6 | 18 files `ini_set('memory_limit', '200G')` | Memory limit set by the Harness, overridable per run |
| R7 | `test` always exits 0 | Non-zero exit on any failure |
| R8 | `Fixtures.php` needs ~7 lines of setter boilerplate per Test Case | Declarative Test Cases |
| R9 | A shared Toolkit change can silently break other Days | Accepted Answers recorded and re-checked; whole-Year sweep |

## Layout

```
run                                  registers Harness commands only (no Frozen Year commands)
src/
  Harness/       AdventOfCode\Harness
    Command/       HarnessCommand (base: --memory), MakeCommand, DayCommand, TestCommand
    AbstractSolution.php
    Part.php       enum Part { Silver, Gold }
    Params.php
    Debug.php
    Day.php        Year + Day number → directory, namespace, Solution class; Day::allIn(year)
    SolutionSpec.php  reads #[Defaults] / #[TestCase] / #[Answer] from a Solution
    PartRun.php    runs and times one Part
    Attribute/     Defaults, TestCase, Answer
    Template/      Solution.php.tpl (make also creates empty Fixture01.txt and Data.txt)
  Toolkit/       AdventOfCode\Toolkit
    Input.php  Grid.php  Point.php  Direction.php  Search.php  Path.php
  Year2025/
    Day01/       AdventOfCode\Year2025\Day01
      Solution.php  Fixture01.txt  Data.txt (gitignored)
```

- A Solution is found by convention: `AdventOfCode\YearYYYY\DayNN\Solution` (day zero-padded to 2). No registry.
- `src/YearYYYY/` for 2025+ contains only `DayNN/` directories — no harness files.

## Solution contract

```php
<?php

declare(strict_types=1);

namespace AdventOfCode\Year2025\Day18;

use AdventOfCode\Harness\AbstractSolution;
use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\Defaults;
use AdventOfCode\Harness\Attribute\TestCase;
use AdventOfCode\Harness\Params;
use AdventOfCode\Harness\Part;
use AdventOfCode\Toolkit\Input;

#[Defaults(size: 71, limit: 1024)]
#[TestCase(Part::Silver, 'Fixture01.txt', 22, params: ['size' => 7, 'limit' => 12])]
#[TestCase(Part::Gold, 'Fixture01.txt', '6,1', params: ['size' => 7, 'limit' => 12])]
#[Answer(Part::Silver, '1928')]
final class Solution extends AbstractSolution
{
    public function silver(Input $input, Params $params): int|string|null
    {
        $bytes = $this->parse($input);
        $this->debug->line('bytes: ' . count($bytes));
        // ...
    }

    public function gold(Input $input, Params $params): int|string|null
    {
        return null; // pending
    }

    /** @return list<array{int, int}> */
    private function parse(Input $input): array
    {
        // ...
    }
}
```

- `silver()` / `gold()` are the whole contract. Parsing is a private method, so its types stay precise (a `parse(): mixed` in the contract would force `mixed` on every Day — PHP forbids narrowing parameter types in a child).
- The Harness gives each Part a fresh `Input` **and a fresh Solution instance**, so Gold never sees state Silver left in properties, and each Part's timing includes its own parsing.
- Returning `null` = Part pending: shown as `—` by `day`, reported as pending (not failed) by `test`.
- `AbstractSolution` exposes `protected readonly Debug $debug`; its constructor is final (the Harness creates Solutions).

### Attributes

| Attribute | Target | Repeatable | Signature |
|---|---|---|---|
| `#[Defaults]` | class | no | named arguments = default Parameters for the Puzzle Input |
| `#[TestCase]` | class | yes | `(Part $part, string $fixture, int\|string\|null $expected, array $params = [])` — `null` expected = not filled in yet (pending); `$params` overrides defaults |
| `#[Answer]` | class | yes | `(Part $part, int\|string $answer)` — at most one per Part; recorded only after AoC accepted it |

Answers are compared as strings (`(string) $actual === (string) $expected`).

### `Params`

- Built from `#[Defaults]` merged with the Test Case's overrides (Puzzle Input runs use defaults only).
- Typed getters: `int('size')`, `string('mode')`, `get('name')`, plus `has()` and `all()`.
- `#[Defaults]` and Test Case `params` must use names (`size: 7`, `['size' => 7]`); positional values are rejected.
- A missing key throws, naming the key and the Day — no silent fallback.

## Toolkit v1

Only these, each backed by repeated use in Frozen Years. Everything else follows the rule of two (`AGENTS.md`).

| Class | Provides | Replaces |
|---|---|---|
| `Input` | `foreach ($input as $n => $line)` (1-based), `raw()`, `lines()` (keeps leading/trailing spaces, handles CRLF, drops trailing empty lines), `blocks()` (blank-line separated groups), `ints()` / `Input::intsIn($line)` (signed integers), `grid()` → `Grid`, `isEmpty()` | `foreach` + `str_split`, `preg_match`, `getFullLine()` |
| `Grid` | `fromLines()` (pads ragged lines), `filled(w, h, '.')`, `width`/`height`, `contains()`, `get()` (null outside), `set()`, `neighbours($p, diagonal: false)` (in-bounds only, keyed by direction: `'N' => Point`, …), `find()`, `findFirst()`, `foreach ($grid as $point => $cell)`, `(string) $grid` | `printMap`, `"x;y"` string keys |
| `Point` | readonly `x`, `y` (y grows down); `move(Direction, steps)`, `add()`, `neighbours4()`, `neighbours8()`, `manhattan()`, `key()` / `fromKey()` ("x,y"), `equals()` | `getKey`, `getNeighbors` |
| `Direction` | enum N, NE, E, SE, S, SW, W, NW (clockwise); `cardinals()`, `fromChar()` (`^>v<`, `URDL`, `NESW`), `delta()`, `turnLeft()`, `turnRight()`, `opposite()` | `DIRECTIONS` constants |
| `Search` | `bfs($start, $neighbours, $isGoal)`, `distances($start, $neighbours)` (flood fill), `dijkstra($start, $neighbours, $isGoal, $heuristic = null)` — A* when a heuristic is given; any state type, optional `$key` callable | 12 hand-rolled `aStar` (none use a heap) |
| `Path` | `cost`, `states` (start → goal), `goal()` — returned by `bfs` / `dijkstra`, `null` when unreachable | `reconstructPath` |

`dijkstra` neighbours yield `[nextState, stepCost]` pairs, e.g. a reindeer state `[Point, Direction]` with a turn costing 1000. States are keyed by `Point::key()`, the scalar value, or `serialize()`; pass a `$key` callable for compound states in hot loops.

## Debug

- `$this->debug->line(string)`, `$this->debug->grid(Grid|string)`, `$this->debug->dump(mixed)`, `$this->debug->enabled()` (guard expensive debug work).
- Written only at `-v` or higher, to stderr; silent otherwise. Never mixed into the result table on stdout.

## CLI

| Command | Does | Exit code |
|---|---|---|
| `./run make YEAR DAY` | Creates `src/YearYYYY/DayNN/` with `Solution.php` (from `Harness/Template/`, two pending Test Cases), empty `Fixture01.txt`, empty `Data.txt`; refuses if the Day directory exists | 1 if it exists |
| `./run day YEAR DAY [-d FILE]` | Runs Silver then Gold on `Data.txt` (or `FILE`: a name in the Day dir, else a path) with default Parameters; table of Part / answer / time; `-v` also input path, memory peak and debug | 1 on exception, missing or empty input |
| `./run test YEAR DAY` | Runs every Test Case, then every Accepted Answer if `Data.txt` exists and is non-empty locally (else skipped); table of Part / source / expected / actual / status / time | 1 if any fail |
| `./run test YEAR` | Same for every `DayNN` with a `Solution.php`, plus a summary line | 1 if any fail |

- All commands: `--memory=2G` default (applied via `ini_set` in the Harness), `-1` = unlimited.
- `YEAR` is required and must be ≥ 2025; `DAY` 1–25 (AoC 2025 had 12 Days — don't assume 25).
- No download from adventofcode.com — the owner pastes Puzzle Input and Fixtures.
- No `--force` on `make` (the 2024 version deleted the whole Day directory, Solution included).
- `test` statuses: **pass**; **FAIL** (wrong answer, exception, missing Parameter, or an Accepted Answer the Part no longer produces — including `null`); **pending** (Test Case expected is `null`, or the Part returns `null`); **skipped** (Accepted Answer without local Puzzle Input).

## Versions and setup

- `composer.json`: `php: ^8.6`, `symfony/console: ^8.1` (bump to `^8.2` once 8.2 is GA). `symfony/finder` dropped. No other dependencies.
- `composer.lock` stays gitignored.
- `run` registers only the three Harness commands via `Application::addCommand()` (`add()` no longer exists in Symfony 8).
- 2025+ code: `declare(strict_types=1);`, `final` classes, typed properties and returns, readonly value objects, enums.

## Verified (2026-11-24, scratch Year 2099, since deleted)

- Untouched template: `test` all pending, exit 0. Re-running `make` on an existing Day: exit 1. Frozen Year and Day 26 rejected.
- Wrong Test Case expected, Accepted Answer mismatch, Accepted Answer with a `null` Part, exception, missing Parameter, positional `#[Defaults]`, bad `--memory`: each exits 1 with a readable message.
- Parameter overrides: AoC 2024 Day 18 example (7×7, 12 bytes) → 22 / `6,1` under `test`; defaults (71×71, 1024) used by `day`.
- `Search::dijkstra` on AoC 2024 Day 16 (state `[Point, Direction]`) matches both examples and the Frozen 2024 Puzzle Resolver's answer on the same Puzzle Input.
- Debug appears only with `-v`, on stderr.
