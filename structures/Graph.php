<?php
declare(strict_types=1);

class Graph
{
    /** @var array<string, array<string, mixed>> */
    private $nodes = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    private $edges = [];

    public function tambahVertex(string $id, string $nama, string $tipe = 'posko'): void
    {
        $this->nodes[$id] = [
            'id' => $id,
            'nama' => $nama,
            'tipe' => $tipe,
        ];

        if (!isset($this->edges[$id])) {
            $this->edges[$id] = [];
        }
    }

    /**
     * Tambah edge berbobot. Default dua arah (jalan dapat dilalui bolak-balik).
     */
    public function tambahEdge(string $dari, string $ke, float $jarakKm, bool $duaArah = true): void
    {
        if (!isset($this->nodes[$dari]) || !isset($this->nodes[$ke])) {
            return;
        }

        $this->edges[$dari][] = [
            'dari' => $dari,
            'ke' => $ke,
            'jarak' => $jarakKm,
        ];

        if ($duaArah && $dari !== $ke) {
            $this->edges[$ke][] = [
                'dari' => $ke,
                'ke' => $dari,
                'jarak' => $jarakKm,
            ];
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getAdjacencyList(): array
    {
        return $this->edges;
    }

    public function getNodeName(string $id): string
    {
        return isset($this->nodes[$id]['nama']) ? (string) $this->nodes[$id]['nama'] : $id;
    }

    /**
     * Dijkstra: cari rute dengan total jarak terkecil.
     */
    public function dijkstraShortestPath(string $startId, string $endId): array
    {
        if (!isset($this->nodes[$startId]) || !isset($this->nodes[$endId])) {
            return [
                'status' => 'gagal',
                'rute' => [],
                'jarak' => INF,
                'perjalanan' => [],
                'pesan' => 'Node tidak ditemukan.',
            ];
        }

        $dist = [$startId => 0.0];
        $prev = [];
        $visited = [];

        while (true) {
            $bestId = null;
            $bestDist = INF;

            foreach ($dist as $id => $nilai) {
                if (isset($visited[$id])) {
                    continue;
                }

                if ($nilai < $bestDist) {
                    $bestDist = $nilai;
                    $bestId = $id;
                }
            }

            if ($bestId === null) {
                break;
            }

            $visited[$bestId] = true;

            if ($bestId === $endId) {
                break;
            }

            foreach ($this->edges[$bestId] as $edge) {
                $nextId = (string) $edge['ke'];

                if (isset($visited[$nextId])) {
                    continue;
                }

                $newDist = $dist[$bestId] + (float) $edge['jarak'];

                if (!isset($dist[$nextId]) || $newDist < $dist[$nextId]) {
                    $dist[$nextId] = $newDist;
                    $prev[$nextId] = $bestId;
                }
            }
        }

        if (!isset($dist[$endId])) {
            return [
                'status' => 'gagal',
                'rute' => [],
                'jarak' => INF,
                'perjalanan' => [],
                'pesan' => 'Tidak ada rute yang menghubungkan kedua lokasi.',
            ];
        }

        $perjalanan = [];
        $current = $endId;

        while ($current !== $startId) {
            if (!isset($prev[$current])) {
                return [
                    'status' => 'gagal',
                    'rute' => [],
                    'jarak' => INF,
                    'perjalanan' => [],
                    'pesan' => 'Rute tidak dapat direkonstruksi.',
                ];
            }

            $perjalanan[] = $current;
            $current = $prev[$current];
        }

        $perjalanan[] = $startId;
        $perjalanan = array_reverse($perjalanan);

        $rute = [];

        foreach ($perjalanan as $id) {
            $rute[] = $this->getNodeName((string) $id);
        }

        return [
            'status' => 'berhasil',
            'rute' => $rute,
            'jarak' => (float) $dist[$endId],
            'perjalanan' => $perjalanan,
            'pesan' => 'Rute terpendek ditemukan.',
        ];
    }

    /**
     * BFS: telusuri seluruh node yang terhubung dari start (level per level).
     */
    public function bfsTraversal(string $startId): array
    {
        if (!isset($this->nodes[$startId])) {
            return [];
        }

        $visited = [$startId => true];
        $queue = [$startId];
        $hasil = [$startId];
        $head = 0;

        while ($head < count($queue)) {
            $current = $queue[$head];
            $head++;

            foreach ($this->edges[$current] as $edge) {
                $nextId = (string) $edge['ke'];

                if (isset($visited[$nextId])) {
                    continue;
                }

                $visited[$nextId] = true;
                $queue[] = $nextId;
                $hasil[] = $nextId;
            }
        }

        return $hasil;
    }
}
