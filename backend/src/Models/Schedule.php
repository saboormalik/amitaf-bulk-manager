<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Schedule
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): string
    {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = 'INSERT INTO schedules (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ') RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));
        
        $result = $stmt->fetch();
        return $result['id'];
    }

    public function findById(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM schedules WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        return $result ? $this->formatRow($result) : null;
    }

    public function findByShop(string $shop): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM schedules WHERE shop = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$shop]);
        
        $schedules = [];
        while ($row = $stmt->fetch()) {
            $schedules[] = $this->formatRow($row);
        }
        
        return $schedules;
    }

    public function findDueSchedules(): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM schedules WHERE enabled = true AND next_run <= CURRENT_TIMESTAMP'
        );
        $stmt->execute();
        
        $schedules = [];
        while ($row = $stmt->fetch()) {
            $schedules[] = $this->formatRow($row);
        }
        
        return $schedules;
    }

    public function update(string $id, array $data): bool
    {
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
        
        $values[] = $id;
        
        $sql = 'UPDATE schedules SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }

    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM schedules WHERE id = ?');
        return $stmt->execute([$id]);
    }
    
    private function formatRow(array $row): array
    {
        if (isset($row['config']) && is_string($row['config'])) {
            $row['config'] = json_decode($row['config'], true);
        }
        
        return $row;
    }
}
