<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

use AdventOfCode\Toolkit\Input;

/**
 * Base of every Day's Solution (2025+). One Solution answers both Parts.
 *
 * Each Part receives a fresh Input, so Gold never sees state Silver mutated.
 * Return null from a Part that is not attempted yet (reported as pending).
 */
abstract class AbstractSolution
{
    protected readonly Debug $debug;

    final public function __construct(?Debug $debug = null)
    {
        $this->debug = $debug ?? Debug::silent();
    }

    abstract public function silver(Input $input, Params $params): int|string|null;

    abstract public function gold(Input $input, Params $params): int|string|null;
}
