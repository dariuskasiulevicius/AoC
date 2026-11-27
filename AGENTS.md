# Agent guide — Advent of Code (PHP)

Personal [Advent of Code](https://adventofcode.com) solutions in PHP on Symfony Console.

- **Vocabulary:** `CONTEXT.md`. Use its terms exactly — Year, Frozen Year, Day, Part, Silver, Gold, Solution, Puzzle Input, Fixture, Test Case, Parameter, Pending, Accepted Answer, Solved, Harness, Toolkit.
- **Decisions:** `docs/adr/`. **Shared Harness reference:** `docs/harness-2025.md`.

## Your role: assistant

Solving puzzles is the owner's fun. By default:

- **Do:** scaffold Days, add Fixtures and Test Cases, run commands, debug, explain, review, optimise, build and extend the Harness and Toolkit.
- **Don't:** write a Solution (either Part) unless explicitly asked. Hints when asked are fine.
- **Never** fetch puzzle text or inputs from adventofcode.com, and never use the owner's AoC session cookie.

## Rules

1. **Frozen Years are read-only.** `src/Year2015`–`src/Year2024` keep their own harness copies (ADR-0001). Don't edit, refactor, upgrade or extract shared code from them. Harness differences between them (2020/2021: no `test` command; 2021 uses `Demo.txt` instead of Fixtures) are expected.
2. **No commits unless asked.** Commit message format: `YYYY Day N solution`, one commit per Day.
3. **Never commit a Puzzle Input.** New `Data.txt` files are gitignored. About 130 older ones are tracked from before that rule — leave them as they are; don't untrack them or rewrite history.
4. **Accepted Answers come only from the owner.** Record `#[Answer]` only after the owner says AoC accepted it — never from your own run output.
5. **Never call a Day Solved.** Report what you verified: "Test Cases pass", "Accepted Answers match". Solved = Gold Accepted Answer recorded.
6. **No raw debug output in Solutions.** Use `$this->debug->…` (shown only with `-v`). Remove any `echo`, `var_dump`, `print_r`, `var_export` you find in 2025+ code.
7. **No `ini_set` in Solutions.** Memory is set by `run` (`--memory`).
8. **Parameters, not commented code.** Values that differ between Fixture and Puzzle Input go in `#[Defaults]` (defaults) and `#[TestCase(..., params: [...])]` (overrides).
9. **Toolkit rule of two.** First use of a helper = private method in the Solution. When a second Day needs it, move it into `src/Toolkit/`. No speculative Toolkit additions.
10. **Regression sweep.** After any Harness or Toolkit change, run `./run test <year>` for every Year from 2025 on. Non-zero exit = failure.
11. **No test framework.** No PHPUnit or similar; Test Cases and Accepted Answers are the test suite.
12. **No new Composer dependencies** without asking.

## GitHub account

This repo belongs to the personal account `dariuskasiulevicius`. Commit as `Darius Kasiulevičius <1218606+dariuskasiulevicius@users.noreply.github.com>`. Never commit or push as the work account. If `.git/config` has no `user.email` or `core.sshCommand`, ask the owner to set them up before committing or pushing.

## Day workflow (shared Harness, 2025+)

1. `./run make 2025 5` — creates `src/Year2025/Day05/` with `Solution.php`, empty `Fixture01.txt`, empty `Data.txt`.
2. Owner pastes the Puzzle Input into `Data.txt` and the puzzle's example into `Fixture01.txt`; Test Cases and Parameters go on `Solution.php` as attributes.
3. `./run test 2025 5` until every Test Case passes.
4. `./run day 2025 5` — owner submits the answer on adventofcode.com.
5. Owner confirms acceptance → record `#[Answer(Part::Gold, '…')]` (and Silver).
6. Commit only when asked.

## Commands

```
./run make 2025 5             # scaffold a Day
./run day  2025 5 [-d FILE]   # run Silver + Gold on the Puzzle Input (or FILE); -v shows debug
./run test 2025 5             # Test Cases + Accepted Answers for one Day
./run test 2025               # whole-Year regression sweep
# all commands: --memory=2G (default), -v debug output
```

- `test` exits 1 when anything fails — a wrong answer, an exception, a missing Parameter, or an Accepted Answer the Solution no longer produces. Always check the exit code, not just the table.
- Pending (not failed): a Part returning `null`, or a Test Case whose expected answer is still `null`.
- Accepted Answers are skipped when `Data.txt` is missing or empty locally.
- Debug output goes to stderr, so the answer table on stdout stays clean.
- Frozen Year commands are no longer registered; Frozen Years cannot be run.

## Layout

```
run                          entry point (Symfony Console Application)
src/
  Harness/                   AdventOfCode\Harness — Command/, AbstractSolution, Attribute/{Defaults,TestCase,Answer}, Part, Params, Debug, Day, Template/
  Toolkit/                   AdventOfCode\Toolkit — Input, Grid, Point, Direction, Search, Path
  Year2025/DayNN/            Solution.php, FixtureNN.txt, Data.txt (gitignored)
  Year2015 … Year2024/       Frozen Years: own harness + DayNN/{SilverPuzzle,GoldPuzzle,Model,Fixtures}.php
docs/adr/                    decisions
docs/harness-2025.md         shared Harness reference
CONTEXT.md                   glossary
```

Untracked folders at the repo root outside `src/` and `docs/` are unrelated scratch — ignore them and never commit them.

## Stack and versions

- Always the newest PHP and Symfony Console for the shared Harness (local PHP: 8.6). When starting a new Year, bump the constraints in `composer.json` to the newest releases and run `composer update` — only when the owner asks.
- `composer.lock` is gitignored on purpose: every install resolves fresh.
- Frozen Years are not upgraded and are not expected to run on newer versions.
