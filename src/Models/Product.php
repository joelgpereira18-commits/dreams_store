<?php
/**
 * Product Model
 */

namespace App\Models;

use App\Core\Database;

class Product
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome as categoria_nome, sc.nome as subcategoria_nome
            FROM produtos p
            LEFT JOIN categorias c ON p.id_categoria = c.id
            LEFT JOIN subcategorias sc ON p.id_subcategoria = sc.id
            ORDER BY p.data_submissao DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nome as categoria_nome, sc.nome as subcategoria_nome
            FROM produtos p
            LEFT JOIN categorias c ON p.id_categoria = c.id
            LEFT JOIN subcategorias sc ON p.id_subcategoria = sc.id
            WHERE p.IdProduto = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findImages(int $productId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM produto_imagens WHERE IdProduto = ? ORDER BY ordem");
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO produtos (NomeProduto, Modelo, Preco, Estoque, id_subcategoria, cor, Descricao, material, tamanho, peso)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['nome'], $data['modelo'] ?? '', $data['preco'], $data['estoque'],
            $data['id_subcategoria'] ?? null, $data['cor'] ?? '', $data['descricao'] ?? '',
            $data['material'] ?? '', $data['tamanho'] ?? '', $data['peso'] ?? 0
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function addImage(int $productId, string $path, int $principal = 0, int $ordem = 1): int
    {
        $stmt = $this->db->prepare("INSERT INTO produto_imagens (IdProduto, caminho, principal, ordem) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $path, $principal, $ordem]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];
        foreach (['nome', 'modelo', 'preco', 'estoque', 'id_subcategoria', 'cor', 'descricao', 'material', 'tamanho', 'peso'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        $stmt = $this->db->prepare("UPDATE produtos SET " . implode(', ', $fields) . " WHERE IdProduto = ?");
        return $stmt->execute($values);
    }

    public function delete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM produto_imagens WHERE IdProduto = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM carrinho WHERE produto_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM listadesejos WHERE produto_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM itens_pedido WHERE produto_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM produtos WHERE IdProduto = ?")->execute([$id]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getCategories(): array
    {
        return $this->db->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
    }

    public function getSubcategories(int $categoryId = null): array
    {
        if ($categoryId) {
            $stmt = $this->db->prepare("SELECT * FROM subcategorias WHERE id_categoria = ? ORDER BY nome");
            $stmt->execute([$categoryId]);
        } else {
            $stmt = $this->db->query("SELECT sc.*, c.nome as categoria_nome FROM subcategorias sc LEFT JOIN categorias c ON sc.id_categoria = c.id ORDER BY c.nome, sc.nome");
        }
        return $stmt->fetchAll();
    }
}