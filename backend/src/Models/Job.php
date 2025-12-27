<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Job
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
        
        $sql = 'INSERT INTO jobs (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ') RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));
        
        $result = $stmt->fetch();
        return $result['id'];
    }
    
    public function findById(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM jobs WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        return $result ? $this->formatRow($result) : null;
    }
    
    public function findByShop(string $shop, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;
        
        $stmt = $this->db->prepare(
            'SELECT * FROM jobs WHERE shop = ? ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$shop, $limit, $offset]);
        
        $jobs = [];
        while ($row = $stmt->fetch()) {
            $jobs[] = $this->formatRow($row);
        }
        
        return $jobs;
    }
    
    public function findAll(int $page = 1, int $limit = 50): array
    {
        $offset = ($page - 1) * $limit;
        
        $stmt = $this->db->prepare(
            'SELECT * FROM jobs ORDER BY created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([$limit, $offset]);
        
        $jobs = [];
        while ($row = $stmt->fetch()) {
            $jobs[] = $this->formatRow($row);
        }
        
        return $jobs;
    }
    
    public function countByShop(string $shop): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM jobs WHERE shop = ?');
        $stmt->execute([$shop]);
        $result = $stmt->fetch();
        
        return (int)$result['count'];
    }
    
    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) as count FROM jobs');
        $result = $stmt->fetch();
        
        return (int)$result['count'];
    }
    
    public function updateStatus(string $id, string $status, array $additionalData = []): bool
    {
        $fields = ['status = ?'];
        $values = [$status];
        
        if (isset($additionalData['completed_at'])) {
            $fields[] = 'completed_at = ?';
            $values[] = $additionalData['completed_at'];
            unset($additionalData['completed_at']);
        }
        
        if (isset($additionalData['error_message'])) {
            $fields[] = 'error_message = ?';
            $values[] = $additionalData['error_message'];
            unset($additionalData['error_message']);
        }
        
        if (isset($additionalData['file_url'])) {
            $fields[] = 'file_url = ?';
            $values[] = $additionalData['file_url'];
            unset($additionalData['file_url']);
        }
        
        if (!empty($additionalData)) {
            $fields[] = 'metadata = ?';
            $values[] = json_encode($additionalData);
        }
        
        $values[] = $id;
        
        $sql = 'UPDATE jobs SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    public function updateProgress(string $id, int $progress, string $message = ''): bool
    {
        $fields = ['progress = ?'];
        $values = [$progress];
        
        if (!empty($message)) {
            $fields[] = 'progress_message = ?';
            $values[] = $message;
        }
        
        $values[] = $id;
        
        $sql = 'UPDATE jobs SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    private function formatRow(array $row): array
    {
        if (isset($row['metadata']) && is_string($row['metadata'])) {
            $row['metadata'] = json_decode($row['metadata'], true);
        }
        
        return $row;
    }
}
