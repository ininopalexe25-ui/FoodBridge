<?php
declare(strict_types=1);

class Queue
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
    public function enqueue($item): void
    {
        $this->items[] = $item;
    }

    /**
     * @return mixed|null null berarti Queue Underflow.
     */
    public function dequeue()
    {
        if ($this->isEmpty()) {
            return null; // Queue Underflow
        }

        return array_shift($this->items);
    }

    /**
     * @return mixed|null null berarti Queue Underflow.
     */
    public function peek()
    {
        if ($this->isEmpty()) {
            return null; // Queue Underflow
        }

        return $this->items[0];
    }

    public function getAll(): array
    {
        return array_values($this->items);
    }
}
