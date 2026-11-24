---
status: superseded by ADR-0002 for Years 2025 onward; still applies to 2015–2024
---

# Each Year owns a frozen copy of the harness

Every `src/YearNNNN/` holds its own copy of the harness (`Base`, `DataInput`, `PuzzleResolver`, `Fixture`, `TestCase`, the `day`/`test`/`make` commands and `Template/`), namespaced to that year. A new AoC event starts by copying the previous Year's harness and bumping the year; earlier Years are then frozen as an archive — not maintained, not registered in `run`, and not expected to work on current Symfony versions. We chose duplication over a shared harness so each event's harness can evolve freely without touching or re-testing past solutions.

## Consequences

- Do not edit harness files of past Years, and do not extract a shared base across Years.
- Only the current Year is registered in `run` (older Years are listed in its `exclude`).
- Harness differences between Years (e.g. 2020/2021 have no `test` command, and 2021 uses `Demo.txt` instead of fixtures) are expected, not bugs.
