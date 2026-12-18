<?php
/**
 * User Model
 */

namespace App\Models;

use App\Core\Database;

class User
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM clientes WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM clientes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO clientes (nome, email, senha, verificado, token_verificacao, token_expiracao)
            VALUES (?, ?, ?, 0, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))
        ");
        $token = bin2hex(random_bytes(32));
        $stmt->execute([$data['nome'], $data['email'], $data['senha'], $token]);
        return (int)$this->db->lastInsertId();
    }

    public function verifyEmail(string $token): bool
    {
        $stmt = $this->db->prepare("
            UPDATE clientes SET verificado = 1, token_verificacao = NULL, token_expiracao = NULL
            WHERE token_verificacao = ? AND token_expiracao > NOW()
        ");
        return $stmt->execute([$token]);
    }

    public function setResetToken(int $id, string $token): bool
    {
        $stmt = $this->db->prepare("
            UPDATE clientes SET token_recuperacao = ?, recuperacao_expiracao = DATE_ADD(NOW(), INTERVAL 1 HOUR)
            WHERE id = ?
        ");
        return $stmt->execute([$token, $id]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM clientes WHERE token_recuperacao = ? AND recuperacao_expiracao > NOW()");
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function resetPassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare("
            UPDATE clientes SET senha = ?, token_recuperacao = NULL, recuperacao_expiracao = NULL WHERE id = ?
        ");
        return $stmt->execute([$passwordHash, $id]);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['nome', 'email'] as $field) {
            if (!empty($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        $stmt = $this->db->prepare("UPDATE clientes SET " . implode(', ', $fields) . " WHERE id = ?");
        return $stmt->execute($values);
    }

    public function toggleBlock(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE clientes SET bloqueado = NOT bloqueado WHERE id = ?");
        return $stmt->execute([$id]);
    }
}