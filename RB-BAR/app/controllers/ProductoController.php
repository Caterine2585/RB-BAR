<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Categoria.php';
require_once __DIR__ . '/../models/Producto.php';

class ProductoController extends Controller
{
    private Producto $productos;
    private Categoria $categorias;

    public function __construct()
    {
        $this->productos = new Producto();
        $this->categorias = new Categoria();
    }

    public function index(): void
    {
        $mensaje = match ($_GET['mensaje'] ?? '') {
            'producto_referenciado' => 'No se puede eliminar: el producto está asociado a pedidos o promociones.',
            'error' => 'No se pudo completar la operación. Inténtalo de nuevo.',
            default => null,
        };
        $this->view('productos/index', [
            'productos' => $this->productos->todos(),
            'categorias' => $this->categorias->todas(),
            'mensaje' => $mensaje,
        ]);
    }

    public function crear(): void
    {
        $error = null;
        $producto = $this->valoresFormulario();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $error = $this->validar($producto);
            if ($error === null) {
                try {
                    $this->productos->crear(
                        $producto['categoria_id'],
                        $producto['nombre'],
                        $producto['descripcion'] === '' ? null : $producto['descripcion'],
                        $producto['precio'],
                        $producto['estado']
                    );
                    $this->redirect('/admin/productos');
                } catch (PDOException) {
                    $error = 'No se pudo guardar el producto. Verifica la categoría seleccionada.';
                }
            }
        }

        $this->view('productos/crear', [
            'categorias' => $this->categorias->activas(),
            'producto' => $producto,
            'error' => $error,
        ]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $producto = $id > 0 ? $this->productos->buscar($id) : null;
        if ($producto === null) {
            http_response_code(404);
            exit('Producto no encontrado.');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $producto = array_merge($producto, $this->valoresFormulario());
            $error = $this->validar($producto, false);
            if ($error === null) {
                try {
                    $this->productos->actualizar(
                        $id,
                        $producto['categoria_id'],
                        $producto['nombre'],
                        $producto['descripcion'] === '' ? null : $producto['descripcion'],
                        $producto['precio'],
                        $producto['estado']
                    );
                    $this->redirect('/admin/productos');
                } catch (PDOException) {
                    $error = 'No se pudo actualizar el producto. Verifica la categoría seleccionada.';
                }
            }
        }

        $this->view('productos/editar', [
            'producto' => $producto,
            'categorias' => $this->categorias->todas(),
            'error' => $error,
        ]);
    }

    public function cambiarEstado(): void
    {
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0 || !$this->productos->cambiarEstado($id)) {
            http_response_code(404);
            exit('Producto no encontrado.');
        }
        $this->redirect('/admin/productos');
    }

    public function eliminar(): void
    {
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            exit('ID de producto no válido.');
        }

        try {
            if (!$this->productos->eliminar($id)) {
                http_response_code(409);
                exit('Solo se pueden eliminar productos inactivos.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->redirect('/admin/productos?mensaje=producto_referenciado');
            }
            $this->redirect('/admin/productos?mensaje=error');
        }
        $this->redirect('/admin/productos');
    }

    private function valoresFormulario(): array
    {
        return [
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'descripcion' => trim((string) ($_POST['descripcion'] ?? '')),
            'categoria_id' => filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            'precio' => is_numeric($_POST['precio'] ?? null) ? (float) $_POST['precio'] : -1,
            'estado' => in_array($_POST['estado'] ?? '', ['DISPONIBLE', 'AGOTADO', 'INACTIVO'], true)
                ? $_POST['estado']
                : 'DISPONIBLE',
        ];
    }

    private function validar(array $producto, bool $exigirCategoriaActiva = true): ?string
    {
        if ($producto['nombre'] === '' || mb_strlen($producto['nombre']) > 150) {
            return 'El nombre es obligatorio y debe tener máximo 150 caracteres.';
        }
        if (!is_finite($producto['precio']) || $producto['precio'] < 0 || $producto['precio'] > 99999999.99) {
            return 'El precio debe ser un número válido entre 0 y 99.999.999,99.';
        }
        $categoria = $this->categorias->buscar((int) $producto['categoria_id']);
        if ($categoria === null || ($exigirCategoriaActiva && $categoria['estado'] !== 'ACTIVA')) {
            return 'Selecciona una categoría existente y activa.';
        }

        return null;
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }
    }
}
