<?php

namespace AdventOfCode\Year2026\Day06;

class Light
{
    private int $key;

    private array $connected = [];

    private array $coordinates = [];

    public function getKey(): int
    {
        return $this->key;
    }

    public function setKey(int $key): void
    {
        $this->key = $key;
    }

    public function getConnected(): array
    {
        return $this->connected;
    }

    public function setConnected(array $connected): void
    {
        $this->connected = $connected;
    }

    public function addConnection( self $light)
    {
        $this->connected[] = $light;
    }

    public function connectionCount()
    {
        return count($this->connected);
    }

    public function getCoordinates(): array
    {
        return $this->coordinates;
    }

    public function setCoordinates(array $coordinates): void
    {
        $this->coordinates = $coordinates;
    }
}