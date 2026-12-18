<?php
/**
 * Admin Model
 */

namespace App\Models;

use App\Core\Database;

class Admin
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM administradores WHERE email = ? AND ativo = 1");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM administradores WHERE id = ? AND ativo = 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO administradores (nome, email, password_hash, nivel_acesso, ativo)
            VALUES (?, ?, ?, ?, 1)
        ");
        $stmt->execute([$data['nome'], $data['email'], $data['password_hash'], $data['nivel_acesso'] ?? 'admin']);
        return (int)$this->db->lastInsertId();
    }

    public function count(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM administradores")->fetchColumn();
    }
}