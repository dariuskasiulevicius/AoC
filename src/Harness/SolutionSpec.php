<?php

declare(strict_types=1);

namespace AdventOfCode\Harness;

use AdventOfCode\Harness\Attribute\Answer;
use AdventOfCode\Harness\Attribute\Defaults;
use AdventOfCode\Harness\Attribute\TestCase;

/**
 * What a Solution declares through attributes: default Parameters, Test Cases, Accepted Answers.
 */
final readonly class SolutionSpec
{
    /**
     * @param array<string, mixed> $defaults
     * @param list<TestCase> $testCases
     * @param array<string, Answer> $answers keyed by Part value
     */
    private function __construct(
        public array $defaults,
        public array $testCases,
        private array $answers,
    ) {
    }

    /**
     * @param class-string<AbstractSolution> $class
     */
    public static function of(string $class): self
    {
        $reflection = new \ReflectionClass($class);

        $defaults = [];
        foreach ($reflection->getAttributes(Defaults::class) as $attribute) {
            $defaults = $attribute->newInstance()->params;
        }
        self::assertNamed($defaults, $class . ' #[Defaults]');

        $testCases = [];
        foreach ($reflection->getAttributes(TestCase::class) as $attribute) {
            $testCase = $attribute->newInstance();
            self::assertNamed($testCase->params, $class . ' #[TestCase] params');
            $testCases[] = $testCase;
        }

        $answers = [];
        foreach ($reflection->getAttributes(Answer::class) as $attribute) {
            $answer = $attribute->newInstance();
            if (isset($answers[$answer->part->value])) {
                throw new \LogicException(\sprintf('%s has more than one #[Answer] for %s.', $class, $answer->part->value));
            }
            $answers[$answer->part->value] = $answer;
        }

        return new self($defaults, $testCases, $answers);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    public function params(array $overrides, string $context): Params
    {
        return new Params(array_replace($this->defaults, $overrides), $context);
    }

    public function answer(Part $part): ?Answer
    {
        return $this->answers[$part->value] ?? null;
    }

    /**
     * @param array<array-key, mixed> $params
     */
    private static function assertNamed(array $params, string $where): void
    {
        foreach (array_keys($params) as $key) {
            if (!\is_string($key)) {
                throw new \LogicException(\sprintf('%s must use named Parameters, e.g. size: 7.', $where));
            }
        }
    }
}
