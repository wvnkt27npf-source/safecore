<?php

class CsvDatabase {
    private string $dataDir;

    public function __construct(string $dataDir) {
        $this->dataDir = rtrim($dataDir, '/');
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }

    private function getFilePath(string $table): string {
        return $this->dataDir . '/' . $table . '.csv';
    }

    public function getAll(string $table): array {
        $file = $this->getFilePath($table);
        if (!file_exists($file)) {
            return [];
        }

        $handle = fopen($file, 'r');
        if ($handle === false) {
            return [];
        }

        flock($handle, LOCK_SH);

        $headers = fgetcsv($handle);
        if ($headers === false || empty($headers)) {
            flock($handle, LOCK_UN);
            fclose($handle);
            return [];
        }

        $headers = array_map('trim', $headers);
        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }
            if (count($row) >= count($headers)) {
                $rows[] = array_combine($headers, array_slice($row, 0, count($headers)));
            }
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        return $rows;
    }

    public function getById(string $table, string $id): ?array {
        $rows = $this->getAll($table);
        foreach ($rows as $row) {
            if (isset($row['id']) && $row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    public function where(string $table, string $column, string $value): array {
        $rows = $this->getAll($table);
        return array_values(array_filter($rows, function ($row) use ($column, $value) {
            return isset($row[$column]) && $row[$column] === $value;
        }));
    }

    public function whereIn(string $table, string $column, array $values): array {
        $rows = $this->getAll($table);
        return array_values(array_filter($rows, function ($row) use ($column, $values) {
            return isset($row[$column]) && in_array($row[$column], $values);
        }));
    }

    public function insert(string $table, array $data): ?array {
        $file = $this->getFilePath($table);

        if (!isset($data['id'])) {
            $data['id'] = $this->generateId();
        }
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        $handle = fopen($file, file_exists($file) ? 'r+' : 'w');
        if ($handle === false) {
            return null;
        }

        flock($handle, LOCK_EX);

        $headers = [];
        if (filesize($file) > 0) {
            $headers = fgetcsv($handle);
            if ($headers === false) {
                $headers = [];
            } else {
                $headers = array_map('trim', $headers);
            }
        }

        if (empty($headers)) {
            $headers = array_keys($data);
            rewind($handle);
            fputcsv($handle, $headers);
        }

        foreach ($headers as $header) {
            if (!array_key_exists($header, $data)) {
                $data[$header] = '';
            }
        }

        fseek($handle, 0, SEEK_END);
        $orderedData = [];
        foreach ($headers as $header) {
            $orderedData[] = $data[$header] ?? '';
        }
        fputcsv($handle, $orderedData);

        flock($handle, LOCK_UN);
        fclose($handle);

        return array_combine($headers, $orderedData);
    }

    public function update(string $table, string $id, array $data): bool {
        $file = $this->getFilePath($table);
        if (!file_exists($file)) {
            return false;
        }

        $handle = fopen($file, 'r');
        if ($handle === false) {
            return false;
        }

        flock($handle, LOCK_SH);

        $headers = fgetcsv($handle);
        if ($headers === false) {
            flock($handle, LOCK_UN);
            fclose($handle);
            return false;
        }
        $headers = array_map('trim', $headers);

        $rows = [];
        $found = false;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }
            if (count($row) >= count($headers)) {
                $assoc = array_combine($headers, array_slice($row, 0, count($headers)));
                if (isset($assoc['id']) && $assoc['id'] === $id) {
                    foreach ($data as $key => $value) {
                        if (in_array($key, $headers)) {
                            $assoc[$key] = $value;
                        }
                    }
                    $found = true;
                }
                $rows[] = $assoc;
            }
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        if (!$found) {
            return false;
        }

        $handle = fopen($file, 'w');
        if ($handle === false) {
            return false;
        }

        flock($handle, LOCK_EX);
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            $orderedRow = [];
            foreach ($headers as $header) {
                $orderedRow[] = $row[$header] ?? '';
            }
            fputcsv($handle, $orderedRow);
        }
        flock($handle, LOCK_UN);
        fclose($handle);

        return true;
    }

    public function delete(string $table, string $id): bool {
        $file = $this->getFilePath($table);
        if (!file_exists($file)) {
            return false;
        }

        $handle = fopen($file, 'r');
        if ($handle === false) {
            return false;
        }

        flock($handle, LOCK_SH);

        $headers = fgetcsv($handle);
        if ($headers === false) {
            flock($handle, LOCK_UN);
            fclose($handle);
            return false;
        }
        $headers = array_map('trim', $headers);

        $rows = [];
        $found = false;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($headers)) {
                $row = array_pad($row, count($headers), '');
            }
            if (count($row) >= count($headers)) {
                $assoc = array_combine($headers, array_slice($row, 0, count($headers)));
                if (isset($assoc['id']) && $assoc['id'] === $id) {
                    $found = true;
                    continue;
                }
                $rows[] = $assoc;
            }
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        if (!$found) {
            return false;
        }

        $handle = fopen($file, 'w');
        if ($handle === false) {
            return false;
        }

        flock($handle, LOCK_EX);
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            $orderedRow = [];
            foreach ($headers as $header) {
                $orderedRow[] = $row[$header] ?? '';
            }
            fputcsv($handle, $orderedRow);
        }
        flock($handle, LOCK_UN);
        fclose($handle);

        return true;
    }

    public function count(string $table, array $filters = []): int {
        $rows = $this->getAll($table);
        if (empty($filters)) {
            return count($rows);
        }

        return count(array_filter($rows, function ($row) use ($filters) {
            foreach ($filters as $column => $value) {
                if (!isset($row[$column]) || $row[$column] !== $value) {
                    return false;
                }
            }
            return true;
        }));
    }

    public function orderBy(array $results, string $column, string $direction = 'asc'): array {
        usort($results, function ($a, $b) use ($column, $direction) {
            $valA = $a[$column] ?? '';
            $valB = $b[$column] ?? '';

            if (is_numeric($valA) && is_numeric($valB)) {
                $cmp = $valA <=> $valB;
            } else {
                $cmp = strcmp($valA, $valB);
            }

            return $direction === 'desc' ? -$cmp : $cmp;
        });

        return $results;
    }

    public function paginate(array $results, int $page, int $perPage): array {
        $total = count($results);
        $totalPages = (int) ceil($total / $perPage);
        $page = max(1, min($page, $totalPages ?: 1));
        $offset = ($page - 1) * $perPage;

        return [
            'data' => array_slice($results, $offset, $perPage),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    public function search(string $table, array $columns, string $query): array {
        $rows = $this->getAll($table);
        $query = mb_strtolower(trim($query));

        if (empty($query)) {
            return $rows;
        }

        return array_values(array_filter($rows, function ($row) use ($columns, $query) {
            foreach ($columns as $column) {
                if (isset($row[$column]) && str_contains(mb_strtolower($row[$column]), $query)) {
                    return true;
                }
            }
            return false;
        }));
    }

    private function generateId(): string {
        return substr(bin2hex(random_bytes(4)), 0, 8);
    }
}
