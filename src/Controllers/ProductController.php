<?php
/**
 * Product Controller
 */

namespace App\Controllers;

use App\Models\Product;
use App\Core\Session;

class ProductController extends BaseController
{
    private Product $productModel;

    public function __construct()
    {
        $this->init();
        $this->productModel = new Product();
    }

    public function index(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 12;
        $products = $this->productModel->findAll($perPage, ($page - 1) * $perPage);
        $this->view('products/index', [
            'title' => 'Produtos - Dreams',
            'products' => $products,
            'page' => $page,
        ]);
    }

    public function show(int $id): void
    {
        $product = $this->productModel->findById($id);
        if (!$product) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Produto não encontrado']);
            return;
        }
        $images = $this->productModel->findImages($id);
        $this->view('products/show', [
            'title' => $product['NomeProduto'] . ' - Dreams',
            'product' => $product,
            'images' => $images,
        ]);
    }

    public function ajaxSubcategories(): void
    {
        $catId = (int)($_GET['categoria_id'] ?? 0);
        $subs = $this->productModel->getSubcategories($catId > 0 ? $catId : null);
        $this->json($subs);
    }
}