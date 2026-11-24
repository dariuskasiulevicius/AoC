<?php

declare(strict_types=1);

namespace AdventOfCode\Toolkit;

/**
 * Graph search over any state type (Point, string, array of Point + Direction, …).
 *
 * States are identified by a key: Point::key() for Points, the value itself for scalars,
 * serialize() otherwise — pass your own $key callable when states are large or hot.
 */
final class Search
{
    /**
     * Breadth-first search with unit step cost.
     *
     * @template TState
     *
     * @param TState $start
     * @param callable(TState): iterable<TState> $neighbours
     * @param callable(TState): bool $isGoal
     * @param (callable(TState): string)|null $key
     *
     * @return Path<TState>|null null when the goal is unreachable
     */
    public static function bfs(mixed $start, callable $neighbours, callable $isGoal, ?callable $key = null): ?Path
    {
        $key ??= self::defaultKey(...);
        $startKey = $key($start);
        $states = [$startKey => $start];
        $parents = [$startKey => null];
        $depth = [$startKey => 0];
        $queue = new \SplQueue();
        $queue->enqueue($startKey);

        while (!$queue->isEmpty()) {
            $currentKey = $queue->dequeue();
            $current = $states[$currentKey];
            if ($isGoal($current)) {
                return self::path($currentKey, $depth[$currentKey], $states, $parents);
            }
            foreach ($neighbours($current) as $next) {
                $nextKey = $key($next);
                if (\array_key_exists($nextKey, $parents)) {
                    continue;
                }
                $states[$nextKey] = $next;
                $parents[$nextKey] = $currentKey;
                $depth[$nextKey] = $depth[$currentKey] + 1;
                $queue->enqueue($nextKey);
            }
        }

        return null;
    }

    /**
     * Breadth-first flood fill: step count to every reachable state.
     *
     * @template TState
     *
     * @param TState $start
     * @param callable(TState): iterable<TState> $neighbours
     * @param (callable(TState): string)|null $key
     *
     * @return array<string, int> state key => steps from start
     */
    public static function distances(mixed $start, callable $neighbours, ?callable $key = null): array
    {
        $key ??= self::defaultKey(...);
        $distances = [$key($start) => 0];
        $queue = new \SplQueue();
        $queue->enqueue($start);

        while (!$queue->isEmpty()) {
            $current = $queue->dequeue();
            $steps = $distances[$key($current)] + 1;
            foreach ($neighbours($current) as $next) {
                $nextKey = $key($next);
                if (!isset($distances[$nextKey])) {
                    $distances[$nextKey] = $steps;
                    $queue->enqueue($next);
                }
            }
        }

        return $distances;
    }

    /**
     * Dijkstra on a binary heap; becomes A* when an admissible $heuristic is given.
     *
     * @template TState
     *
     * @param TState $start
     * @param callable(TState): iterable<array{TState, int}> $neighbours yields [nextState, stepCost] pairs, stepCost >= 0
     * @param callable(TState): bool $isGoal
     * @param (callable(TState): int)|null $heuristic estimated remaining cost, never over-estimating
     * @param (callable(TState): string)|null $key
     *
     * @return Path<TState>|null null when the goal is unreachable
     */
    public static function dijkstra(
        mixed $start,
        callable $neighbours,
        callable $isGoal,
        ?callable $heuristic = null,
        ?callable $key = null,
    ): ?Path {
        $key ??= self::defaultKey(...);
        $heuristic ??= static fn (mixed $state): int => 0;
        $startKey = $key($start);
        $states = [$startKey => $start];
        $parents = [$startKey => null];
        $costs = [$startKey => 0];
        $closed = [];

        $queue = new \SplPriorityQueue();
        $queue->setExtractFlags(\SplPriorityQueue::EXTR_DATA);
        $queue->insert($startKey, -$heuristic($start));

        while (!$queue->isEmpty()) {
            $currentKey = $queue->extract();
            if (isset($closed[$currentKey])) {
                continue;
            }
            $closed[$currentKey] = true;
            $current = $states[$currentKey];
            if ($isGoal($current)) {
                return self::path($currentKey, $costs[$currentKey], $states, $parents);
            }
            foreach ($neighbours($current) as [$next, $stepCost]) {
                $nextKey = $key($next);
                $cost = $costs[$currentKey] + $stepCost;
                if (isset($closed[$nextKey]) || (isset($costs[$nextKey]) && $costs[$nextKey] <= $cost)) {
                    continue;
                }
                $states[$nextKey] = $next;
                $parents[$nextKey] = $currentKey;
                $costs[$nextKey] = $cost;
                $queue->insert($nextKey, -($cost + $heuristic($next)));
            }
        }

        return null;
    }

    private static function defaultKey(mixed $state): string
    {
        return match (true) {
            $state instanceof Point => $state->key(),
            \is_scalar($state) => (string) $state,
            default => serialize($state),
        };
    }

    /**
     * @param array<string, mixed> $states
     * @param array<string, string|null> $parents
     */
    private static function path(string $goalKey, int $cost, array $states, array $parents): Path
    {
        $path = [];
        for ($key = $goalKey; null !== $key; $key = $parents[$key]) {
            $path[] = $states[$key];
        }

        return new Path($cost, array_reverse($path));
    }
}
