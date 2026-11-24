<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * A path found by Search: the states from start to goal and the total cost.
 *
 * @template TState
 */
final readonly class Path
{
    /**
     * @param list<TState> $states start first, goal last
     */
    public function __construct(
        public int $cost,
        public array $states,
    ) {
    }

    /**
     * @return TState
     */
    public function goal(): mixed
    {
        return $this->states[array_key_last($this->states)];
    }
}
