<?php

declare(strict_types=1);

return [
    '/admin/login' => ['AdminAuthController', 'login'],

    '/admin/logout' => ['AdminAuthController', 'logout'],

    '/' => ['HomeController', 'index'],

    '/menu' => ['MenuController', 'index'],

    '/eventos' => ['PublicInfoController', 'eventos'],

    '/promociones' => ['PublicInfoController', 'promociones'],

    '/pedido' => ['PedidoController', 'index'],

    '/admin/categorias' => ['CategoriaController', 'index'],

    '/admin/categorias/crear' => ['CategoriaController', 'crear'],

    '/admin/categorias/editar' => ['CategoriaController', 'editar'],

    '/admin/categorias/estado' => ['CategoriaController', 'cambiarEstado'],

    '/admin/categorias/eliminar' => ['CategoriaController', 'eliminar'],

    
    


     '/admin/productos' => ['ProductoController', 'index'],

    '/admin/productos/crear' => ['ProductoController', 'crear'],

    '/admin/productos/editar' => ['ProductoController', 'editar'],

    '/admin/productos/estado' => ['ProductoController', 'cambiarEstado'],

    '/admin/productos/eliminar' => ['ProductoController', 'eliminar'],

    '/admin/inventario' => ['InventarioController', 'index'],

    '/admin/inventario/entrada' => ['InventarioController', 'entrada'],

    '/admin/inventario/salida' => ['InventarioController', 'salida'],

    '/admin/inventario/minimo' => ['InventarioController', 'minimo'],

    '/admin/inventario/movimientos' => ['InventarioController', 'movimientos'],
];
