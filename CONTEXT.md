# Advent of Code solutions

Personal solutions to Advent of Code puzzles, organised per event year. Years up to 2024 each carry their own frozen harness; from 2025 on, one shared harness and toolkit create, run and check every Day.

## Language

### Structure

**Year**:
One Advent of Code event and everything for it, living in `src/YearNNNN/`.
_Avoid_: component, module, season

**Harness**:
The scaffolding that creates, runs and checks Days; one shared Harness serves every Year from 2025 on (ADR-0002).
_Avoid_: framework, core, component

**Frozen Year**:
A Year from 2015–2024 that carries its own private copy of an older Harness and is no longer run or maintained (ADR-0001).
_Avoid_: legacy year, old year, archived year

**Toolkit**:
Reusable puzzle helpers (grids, directions, pathfinding, input parsing) shared by every Day on the shared Harness.
_Avoid_: utils, helpers, lib, common

### Solving

**Day**:
One daily puzzle of a Year, living in `src/YearNNNN/DayNN/`.
_Avoid_: task, problem, challenge

**Part**:
One of the two questions a Day asks, each with its own answer.
_Avoid_: variation, star type, star, part one/two

**Silver**:
The first Part of a Day.
_Avoid_: part 1, part one, first star

**Gold**:
The second Part of a Day.
_Avoid_: part 2, part two, second star

**Solution**:
The one class per Day that answers both Parts on the shared Harness (`DayNN/Solution.php`).
_Avoid_: solver, resolver, day class

**Puzzle Resolver**:
A Frozen Year class that answers a single Part (`SilverPuzzle` or `GoldPuzzle`); replaced by **Solution** from 2025 on.
_Avoid_: resolver for any 2025+ code — say Solution

### Inputs and checking

**Puzzle Input**:
The personal input AoC gives for a Day, stored as `Data.txt`.
_Avoid_: data, real input, input file

**Fixture**:
A small input file with a known answer — either an example from the puzzle text or a handmade edge case (`FixtureNN.txt`).
_Avoid_: demo, example, sample

**Test Case**:
A Fixture paired with a Part, the expected answer and any Parameter overrides; declared as an attribute on the Solution (Frozen Years: listed in `Fixtures.php`).
_Avoid_: case, check, assertion

**Parameter**:
A value stated in the puzzle text that differs between a Fixture and the Puzzle Input, such as grid size, step count or threshold.
_Avoid_: config, setting, option, constant

**Pending**:
A Test Case that cannot be checked yet, because its expected answer is not filled in or its Part is not attempted; pending is not failing.
_Avoid_: skipped, todo, incomplete

**Accepted Answer**:
The answer AoC accepted for a Part on the Puzzle Input, recorded on the Solution.
_Avoid_: result, expected value, correct answer

**Solved**:
A Day that has a Gold Accepted Answer; passing Test Cases alone does not make a Day Solved.
_Avoid_: done, finished, complete

## Relationships

- Every **Year** from 2025 on runs through the one shared **Harness** and may use the **Toolkit**
- A **Frozen Year** owns its own **Harness** copy and never uses the **Toolkit**
- A **Year** contains up to 25 **Days**
- A **Day** has exactly two **Parts**: **Silver** and **Gold**
- From 2025 on, a **Day** has exactly one **Solution**, which answers both **Parts**
- In a **Frozen Year**, each **Part** is answered by its own **Puzzle Resolver**
- A **Day** has one **Puzzle Input** and zero or more **Fixtures**
- A **Test Case** references one **Fixture** and one **Part**; one **Fixture** can back several **Test Cases**
- A **Solution** declares default **Parameters** for the **Puzzle Input**; a **Test Case** may override them for its **Fixture**
- A **Part** has at most one **Accepted Answer**; it is recorded only after AoC has accepted it
- A **Day** is **Solved** once its **Gold** **Accepted Answer** is recorded; from then on its **Test Cases** and **Accepted Answers** guard against regressions
- **Frozen Year** Days have no recorded **Accepted Answers**, so whether they are **Solved** is not tracked

## Example dialogue

> **Dev:** "Day 14's **Test Case** fails but `day` gives the right number — is the **Solution** broken?"
> **Owner:** "Check the **Parameters**. The **Fixture** uses an 11×7 grid, the **Puzzle Input** 101×103. The **Test Case** must override `size`; never comment code to switch."
> **Dev:** "Fixed — all **Test Cases** pass for **Silver** and **Gold**. Is the **Day** **Solved**?"
> **Owner:** "Not until AoC accepts **Gold**. I'll tell you the answer was accepted; then record it as an **Accepted Answer**."
> **Dev:** "I also wrote a Dijkstra here that Day 10 already has privately — second use, so I'll move it into the **Toolkit** and run `test 2025` across the whole **Year**."
> **Owner:** "Good. And leave 2024 alone — it's a **Frozen Year**."

## Flagged ambiguities

- "component" was used to mean Symfony Console (a library), not a project concept — resolved: not a domain term; the per-year unit is a **Year**.
- The two halves of a Day were called "variation" (`TestCase`), "star type" (command output) and "part one/two" (AoC site) — resolved: they are **Parts**, named **Silver** and **Gold**.
- Small known-answer inputs were called "Demo" (2021) and "example" (AoC site) — resolved: they are **Fixtures**, which may also be handmade.
- Values like grid size were switched between Fixture and Puzzle Input by commenting code (2024 Day 14, Day 18) — resolved: they are **Parameters**, declared on the **Solution** and overridden per **Test Case**.
