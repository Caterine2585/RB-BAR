<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Categoria.php';

class MenuController extends Controller
{
    public function index(): void
    {
        $pageTitle = 'Menú | RB-BAR';
        $pageScript = 'menu.js';
        $categorias = (new Categoria())->activas();
        $productosDb = (new Producto())->disponiblesParaMenu();
        $categories = [['id' => 0, 'name' => 'Todos']];
        $products = [];

        foreach ($categorias as $categoria) {
            $categories[] = ['id' => (int) $categoria['id'], 'name' => $categoria['nombre']];
        }

        foreach ($productosDb as $producto) {
            $products[] = [
                'id' => (int) $producto['id'],
                'category_id' => (int) $producto['categoria_id'],
                'category' => $producto['categoria_nombre'],
                'name' => $producto['nombre'],
                'description' => $producto['descripcion'] ?? '',
                'price' => (float) $producto['precio'],
                'image' => $producto['imagen'] ?? '',
                'stock' => (int) $producto['stock'],
            ];
        }

        $selectedCategoryId = max(0, (int) ($_GET['categoria_id'] ?? 0));
        require __DIR__ . '/../views/menu/menu.php';
    }
}
