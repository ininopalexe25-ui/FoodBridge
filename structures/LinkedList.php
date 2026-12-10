<?php
declare(strict_types=1);

class LinkedListNode
{
    /** @var mixed */
    public $data;

    /** @var LinkedListNode|null */
    public $next;

    /**
     * @param mixed $data
     */
    public function __construct($data)
    {
        $this->data = $data;
        $this->next = null;
    }
}

class LinkedList
{
    /** @var LinkedListNode|null */
    private $head = null;

    /** @var LinkedListNode|null */
    private $tail = null;

    /** @var int */
    private $size = 0;

    public function isEmpty(): bool
    {
        return $this->size === 0;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    /**
     * @param mixed $data
     */
    public function insertAkhir($data): void
    {
        $node = new LinkedListNode($data);

        if ($this->head === null) {
            $this->head = $node;
            $this->tail = $node;
        } else {
            $this->tail->next = $node;
            $this->tail = $node;
        }

        $this->size++;
    }

    /**
     * @param mixed $data
     */
    public function insertAwal($data): void
    {
        $node = new LinkedListNode($data);

        if ($this->head === null) {
            $this->head = $node;
            $this->tail = $node;
        } else {
            $node->next = $this->head;
            $this->head = $node;
        }

        $this->size++;
    }

    /**
     * @return mixed|null Data node yang dihapus, atau null jika tidak ditemukan.
     */
    public function hapusById(int $id)
    {
        $current = $this->head;
        $prev = null;
        $foundNode = null;

        while ($current !== null) {
            $data = $current->data;

            if (is_array($data) && (int) ($data['id'] ?? 0) === $id) {
                $foundNode = $current;
                break;
            }

            $prev = $current;
            $current = $current->next;
        }

        if ($foundNode === null) {
            return null;
        }

        if ($prev === null) {
            $this->head = $foundNode->next;

            if ($this->head === null) {
                $this->tail = null;
            }
        } else {
            $prev->next = $foundNode->next;

            if ($foundNode->next === null) {
                $this->tail = $prev;
            }
        }

        $this->size--;

        return $foundNode->data;
    }

    /**
     * @param string|int $keyword
     * @return array|null
     */
    public function cariPaket($keyword): ?array
    {
        $keywordString = strtolower(trim((string) $keyword));
        $current = $this->head;

        while ($current !== null) {
            $data = $current->data;

            if (is_array($data)) {
                $id = (int) ($data['id'] ?? 0);
                $nama = strtolower(trim((string) ($data['nama'] ?? '')));

                if ($id === (int) $keyword || strpos($nama, $keywordString) !== false) {
                    return $data;
                }
            }

            $current = $current->next;
        }

        return null;
    }

    public function tampilkanSemua(): array
    {
        $result = [];
        $current = $this->head;

        while ($current !== null) {
            $result[] = $current->data;
            $current = $current->next;
        }

        return $result;
    }

    public function getPointerTrace(): string
    {
        if ($this->head === null) {
            return 'HEAD -> NULL';
        }

        $parts = [];
        $current = $this->head;

        while ($current !== null) {
            $data = is_array($current->data) ? $current->data : [];
            $id = (int) ($data['id'] ?? 0);
            $nama = (string) ($data['nama'] ?? 'Node-' . $id);
            $parts[] = '-> [#' . $id . ': ' . $nama . ']';
            $current = $current->next;
        }

        return 'HEAD' . implode('', $parts) . ' -> NULL';
    }
}
