<?php
declare(strict_types=1);

class Stack
{
    /** @var array<int, mixed> */
    private $items = [];

    public function isEmpty(): bool
    {
        return count($this->items) === 0;
    }

    public function size(): int
    {
        return count($this->items);
    }

    /**
     * @param mixed $item
     */
    public function push($item): void
    {
        $this->items[] = $item;
    }

    /**
     * @return mixed|null null berarti Stack Underflow.
     */
    public function pop()
    {
        if ($this->isEmpty()) {
            return null; // Stack Underflow
        }

        return array_pop($this->items);
    }

    /**
     * @return mixed|null null berarti Stack Underflow.
     */
    public function peek()
    {
        if ($this->isEmpty()) {
            return null; // Stack Underflow
        }

        return $this->items[count($this->items) - 1];
    }

    /**
     * Urutan dari item teratas (TOP) ke bawah (BOTTOM).
     */
    public function getAllFromTop(): array
    {
        return array_reverse($this->items);
    }
}
