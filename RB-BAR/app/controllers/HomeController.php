<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Promocion.php';

class HomeController extends Controller
{
    public function index(): void
    {
        $pageTitle = 'RB-BAR | Donde empieza la noche';
        $pageScript = 'home.js';
        $categories = (new Categoria())->activas();
        $events = (new Evento())->proximosActivos(2);
        $promotions = (new Promocion())->vigentes(2);

        $plans = [
            ['label' => 'Quiero tomar algo', 'terms' => ['bebida', 'coctel', 'cerveza', 'licor', 'vino'], 'fallback' => 'No encontramos una categoría de bebidas disponible. Puedes revisar todo el menú.', 'href' => '/menu'],
            ['label' => 'Quiero compartir', 'terms' => ['compartir', 'entrada', 'picada', 'para compartir'], 'fallback' => 'Revisa las opciones de comida disponibles en el menú.', 'href' => '/menu'],
            ['label' => 'Tengo hambre', 'terms' => ['comida', 'plato', 'hamburguesa', 'pizza'], 'fallback' => 'Revisa las opciones de comida disponibles en el menú.', 'href' => '/menu'],
            ['label' => 'Quiero salir de fiesta', 'terms' => [], 'fallback' => 'Mira los próximos eventos del bar.', 'href' => '/eventos'],
        ];

        foreach ($plans as &$plan) {
            $plan['category_id'] = null;
            if ($plan['terms'] === []) {
                continue;
            }
            foreach ($categories as $category) {
                $name = strtolower(strtr($category['nombre'], [
                    'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u',
                    'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n',
                ]));
                foreach ($plan['terms'] as $term) {
                    if (str_contains($name, $term)) {
                        $plan['category_id'] = (int) $category['id'];
                        $plan['href'] = '/menu?categoria_id=' . (int) $category['id'];
                        break 2;
                    }
                }
            }
        }
        unset($plan);

        require __DIR__ . '/../views/home/home.php';
    }
}
