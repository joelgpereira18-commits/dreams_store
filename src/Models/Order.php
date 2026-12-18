<?php
/**
 * Order Model
 */

namespace App\Models;

use App\Core\Database;

class Order
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO pedidos (cliente_id, numero_pedido, total, estado, metodo_pagamento, metodo_pagamento_id, endereco_entrega_id)
            VALUES (?, ?, ?, 'pendente', ?, ?, ?)
        ");
        $stmt->execute([
            $data['cliente_id'], $data['numero_pedido'], $data['total'],
            $data['metodo_pagamento'], $data['metodo_pagamento_id'] ?? null, $data['endereco_entrega_id']
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function addItems(int $orderId, array $items): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($items as $item) {
            $stmt->execute([$orderId, $item['produto_id'], $item['quantidade'], $item['preco_unitario'], $item['subtotal']]);
        }
        return true;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome as cliente_nome, c.email as cliente_email
            FROM pedidos p
            LEFT JOIN clientes c ON p.cliente_id = c.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByNumero(string $numero): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome as cliente_nome, c.email as cliente_email
            FROM pedidos p
            LEFT JOIN clientes c ON p.cliente_id = c.id
            WHERE p.numero_pedido = ?
        ");
        $stmt->execute([$numero]);
        return $stmt->fetch() ?: null;
    }

    public function findByClient(int $clientId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM pedidos WHERE cliente_id = ? ORDER BY data_criacao DESC");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    public function findAll(int $limit = 50, int $offset = 0, string $status = null): array
    {
        $sql = "
            SELECT p.*, c.nome as cliente_nome, c.email as cliente_email
            FROM pedidos p
            LEFT JOIN clientes c ON p.cliente_id = c.id
        ";
        $params = [];
        if ($status) {
            $sql .= " WHERE p.estado = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY p.data_criacao DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getItems(int $orderId): array
    {
        $stmt = $this->db->prepare("
            SELECT i.*, pr.NomeProduto, pr.imagem
            FROM itens_pedido i
            LEFT JOIN produtos pr ON i.produto_id = pr.IdProduto
            WHERE i.pedido_id = ?
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $allowed = ['pendente', 'processando', 'pago', 'enviado', 'entregue', 'cancelado'];
        if (!in_array($status, $allowed)) return false;
        $stmt = $this->db->prepare("UPDATE pedidos SET estado = ?, data_atualizacao = NOW() WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function markPaid(int $id): bool
    {
        return $this->updateStatus($id, 'pago');
    }

    public function markCancelled(int $id): bool
    {
        return $this->updateStatus($id, 'cancelado');
    }
}