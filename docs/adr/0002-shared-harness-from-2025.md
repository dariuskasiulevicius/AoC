# One shared harness for 2025 onward

From Year 2025 on, all Years run through a single shared harness and toolkit instead of a per-Year copy; the Year becomes a command argument (`./run day 2025 5`). Five years of copies (2020–2024) showed the cost of duplication — `aStar` re-implemented 12 times, `printMap` 19, grid key/neighbour helpers 12–15 — and a shared harness lets that toolkit grow across years. Years 2015–2024 stay frozen with their own copies (ADR-0001).

## Consequences

- A harness or toolkit change now affects every Year from 2025 on, so accepted answers must be recorded and re-checked to catch regressions.
- The shared harness tracks the newest PHP and Symfony releases; frozen Years are not upgraded and are not expected to run on them.
