<?php
declare(strict_types=1);

class TreeNode
{
    /** @var int */
    public $id;

    /** @var string */
    public $nama;

    /** @var int|null */
    public $parentId;

    /** @var int */
    public $porsi;

    /** @var int */
    public $totalPorsi = 0;

    /** @var TreeNode[] */
    public $children = [];

    public function __construct(int $id, string $nama, ?int $parentId = null, int $porsi = 0)
    {
        $this->id = $id;
        $this->nama = $nama;
        $this->parentId = $parentId;
        $this->porsi = $porsi;
    }

    public function addChild(TreeNode $child): void
    {
        $child->parentId = $this->id;
        $this->children[] = $child;
    }

    /**
     * Rekursif bottom-up: total porsi = porsi sendiri + total seluruh anak.
     */
    public function hitungTotalPorsiRekursif(): int
    {
        $total = $this->porsi;

        foreach ($this->children as $child) {
            $total += $child->hitungTotalPorsiRekursif();
        }

        $this->totalPorsi = $total;

        return $total;
    }

    /**
     * @param string|int $keyword
     */
    public function cariNodeRekursif($keyword): ?TreeNode
    {
        $keyword = (string) $keyword;

        if ((string) $this->id === $keyword || strcasecmp($this->nama, $keyword) === 0) {
            return $this;
        }

        foreach ($this->children as $child) {
            $result = $child->cariNodeRekursif($keyword);

            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    public function cariNodeByIdRekursif(int $id): ?TreeNode
    {
        if ($this->id === $id) {
            return $this;
        }

        foreach ($this->children as $child) {
            $found = $child->cariNodeByIdRekursif($id);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Rekursif: cari node dengan $id, lalu kembalikan seluruh ID turunannya.
     */
    public function getDescendantIdsRekursif(int $id): array
    {
        $node = $this->cariNodeByIdRekursif($id);

        return $node === null ? [] : $node->kumpulkanIdTurunanRekursif();
    }

    /**
     * @return int[]
     */
    private function kumpulkanIdTurunanRekursif(): array
    {
        $ids = [];

        foreach ($this->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $child->kumpulkanIdTurunanRekursif());
        }

        return $ids;
    }

    /**
     * Render menu pohon kategori secara rekursif.
     * Jika $urlPrefix diisi, nama kategori menjadi link (mis. "?kategori=").
     */
    public function renderHtmlTreeRekursif(?string $urlPrefix = null, ?int $selectedId = null): string
    {
        $nama = htmlspecialchars($this->nama);

        if ($urlPrefix !== null) {
            $activeClass = ($selectedId === $this->id) ? 'fw-bold text-success' : 'text-decoration-none';
            $label = '<a class="' . $activeClass . '" href="'
                . htmlspecialchars($urlPrefix . $this->id) . '">' . $nama . '</a>';
        } else {
            $label = '<strong>' . $nama . '</strong>';
        }

        $html = '<li class="mb-1">';
        $html .= $label;
        $html .= ' <span class="badge bg-success">' . $this->totalPorsi . ' porsi</span>';

        if (count($this->children) > 0) {
            $html .= '<ul class="list-unstyled ms-3 mt-1">';

            foreach ($this->children as $child) {
                $html .= $child->renderHtmlTreeRekursif($urlPrefix, $selectedId);
            }

            $html .= '</ul>';
        }

        $html .= '</li>';

        return $html;
    }
}

class Tree
{
    /** @var TreeNode[] */
    private $nodes = [];

    /** @var array<int, TreeNode> */
    private $byId = [];

    public function buildFromArray(array $rows): void
    {
        $this->nodes = [];
        $this->byId = [];

        foreach ($rows as $row) {
            $node = new TreeNode(
                (int) $row['id'],
                (string) $row['nama'],
                isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
                (int) ($row['porsi'] ?? 0)
            );

            $this->nodes[] = $node;
            $this->byId[$node->id] = $node;
        }

        foreach ($this->nodes as $node) {
            if ($node->parentId !== null && isset($this->byId[$node->parentId])) {
                $this->byId[$node->parentId]->addChild($node);
            }
        }

        foreach ($this->getReker() as $root) {
            $root->hitungTotalPorsiRekursif();
        }
    }

    /**
     * @return TreeNode[]
     */
    public function getReker(): array
    {
        $roots = [];

        foreach ($this->nodes as $node) {
            if ($node->parentId === null) {
                $roots[] = $node;
            }
        }

        return $roots;
    }

    /**
     * @return TreeNode[]
     */
    public function getAllNodes(): array
    {
        return $this->nodes;
    }

    public function getNodeById(int $id): ?TreeNode
    {
        return isset($this->byId[$id]) ? $this->byId[$id] : null;
    }

    /**
     * @param string|int $keyword
     */
    public function cariNodeRekursif($keyword): ?TreeNode
    {
        foreach ($this->getReker() as $root) {
            $found = $root->cariNodeRekursif($keyword);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    public function getDescendantIdsRekursif(int $id): array
    {
        $node = $this->getNodeById($id);

        return $node === null ? [] : $node->getDescendantIdsRekursif($id);
    }

    public function hitungTotalSemua(): int
    {
        $total = 0;

        foreach ($this->getReker() as $root) {
            $total += $root->hitungTotalPorsiRekursif();
        }

        return $total;
    }
}
