<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Store
{
    private PDO $db;
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    public function findByShop(string $shop): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM stores WHERE shop = ?');
        $stmt->execute([$shop]);
        $result = $stmt->fetch();
        
        return $result ? $this->formatRow($result) : null;
    }
    
    public function findById(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM stores WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        return $result ? $this->formatRow($result) : null;
    }
    
    public function upsert(string $shop, string $accessToken): string
    {
        $existing = $this->findByShop($shop);
        
        if ($existing) {
            $stmt = $this->db->prepare(
                'UPDATE stores SET access_token = ?, is_active = true, updated_at = CURRENT_TIMESTAMP WHERE shop = ? RETURNING id'
            );
            $stmt->execute([$accessToken, $shop]);
            $result = $stmt->fetch();
            return $result['id'];
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO stores (shop, access_token, is_active) VALUES (?, ?, true) RETURNING id'
            );
            $stmt->execute([$shop, $accessToken]);
            $result = $stmt->fetch();
            return $result['id'];
        }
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
        
        $sql = 'UPDATE stores SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    public function delete(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM stores WHERE id = ?');
        return $stmt->execute([$id]);
    }
    
    public function markUninstalled(string $shop): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE stores SET is_active = false, uninstalled_at = CURRENT_TIMESTAMP WHERE shop = ?'
        );
        
        return $stmt->execute([$shop]);
    }
    
    public function updateShopInfo(string $shop, array $data): bool
    {
        $fields = [];
        $values = [];
        
        if (isset($data['name'])) {
            $fields[] = 'name = ?';
            $values[] = $data['name'];
        }
        if (isset($data['email'])) {
            $fields[] = 'email = ?';
            $values[] = $data['email'];
        }
        if (isset($data['domain'])) {
            $fields[] = 'domain = ?';
            $values[] = $data['domain'];
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $values[] = $shop;
        
        $sql = 'UPDATE stores SET ' . implode(', ', $fields) . ' WHERE shop = ?';
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    public function getStats(): array
    {
        $stmt = $this->db->query('SELECT COUNT(*) as total FROM stores');
        $total = $stmt->fetch()['total'];
        
        $stmt = $this->db->query('SELECT COUNT(*) as active FROM stores WHERE is_active = true');
        $active = $stmt->fetch()['active'];
        
        return [
            'total_stores' => (int)$total,
            'active_stores' => (int)$active,
            'inactive_stores' => (int)($total - $active)
        ];
    }
    
    private function formatRow(array $row): array
    {
        unset($row['access_token']);
        return $row;
    }
}
