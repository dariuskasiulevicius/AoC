<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

/**
 * Parameters a Part runs with: the Solution's #[Defaults], overridden by a Test Case.
 */
final readonly class Params
{
    /**
     * @param array<string, mixed> $values
     * @param string $context where these Parameters come from, used in error messages
     */
    public function __construct(
        private array $values = [],
        private string $context = '',
    ) {
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->values);
    }

    public function get(string $name): mixed
    {
        if (!$this->has($name)) {
            throw new \OutOfBoundsException(\sprintf(
                'Parameter "%s" is not defined%s. Add it to #[Defaults] or to the Test Case\'s params.',
                $name,
                '' === $this->context ? '' : ' for ' . $this->context,
            ));
        }

        return $this->values[$name];
    }

    public function int(string $name): int
    {
        $value = $this->get($name);
        if (!\is_int($value)) {
            throw new \UnexpectedValueException(\sprintf('Parameter "%s" must be int, got %s.', $name, get_debug_type($value)));
        }

        return $value;
    }

    public function string(string $name): string
    {
        $value = $this->get($name);
        if (!\is_string($value)) {
            throw new \UnexpectedValueException(\sprintf('Parameter "%s" must be string, got %s.', $name, get_debug_type($value)));
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }
}
