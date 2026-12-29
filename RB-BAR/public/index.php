<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Permitir que el servidor entregue directamente CSS, JS e imágenes.
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

$staticExtensions = [
    'css', 'js', 'png', 'jpg', 'jpeg', 'webp',
    'gif', 'svg', 'ico', 'woff', 'woff2'
];

if (
    in_array($extension, $staticExtensions, true)
    && is_file(__DIR__ . $path)
) {
    return false;
}

// Enrutar las páginas de RB-BAR.
$routes = require __DIR__ . '/../routes/routes.php';

$route = $routes[$path] ?? null;

if ($route === null) {
    http_response_code(404);
    exit('Página no encontrada.');
}

if (str_starts_with($path, '/admin/')) {
    require_once __DIR__ . '/../app/core/AdminAuth.php';
    AdminAuth::start();

    if ($path !== '/admin/login' && !AdminAuth::isAuthenticated()) {
        header('Location: /admin/login', true, 303);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !AdminAuth::verifyCsrf()) {
        http_response_code(403);
        exit('La solicitud no es válida o el formulario expiró. Recarga la página e inténtalo de nuevo.');
    }
}

require_once __DIR__ . '/../app/controllers/' . $route[0] . '.php';

$controllerClass = $route[0];
$controller = new $controllerClass();
$controller->{$route[1]}();
