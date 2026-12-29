<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Categoria.php';

class CategoriaController extends Controller
{
    private Categoria $categorias;

    public function __construct()
    {
        $this->categorias = new Categoria();
    }

    public function index(): void
    {
        $mensaje = match ($_GET['mensaje'] ?? '') {
            'categoria_referenciada' => 'No se puede eliminar: hay productos asociados a esta categoría.',
            'error' => 'No se pudo completar la operación. Verifica los datos e inténtalo de nuevo.',
            default => null,
        };

        $this->view('categorias/index', [
            'categorias' => $this->categorias->todas(),
            'mensaje' => $mensaje,
        ]);
    }

    public function crear(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $estado = ($_POST['estado'] ?? 'ACTIVA') === 'INACTIVA' ? 'INACTIVA' : 'ACTIVA';

            if ($nombre === '' || mb_strlen($nombre) > 100) {
                $error = 'El nombre es obligatorio y debe tener máximo 100 caracteres.';
            } else {
                try {
                    $this->categorias->crear($nombre, $descripcion === '' ? null : $descripcion, $estado);
                    $this->redirect('/admin/categorias');
                } catch (PDOException $exception) {
                    $error = $exception->getCode() === '23000'
                        ? 'Ya existe una categoría con ese nombre.'
                        : 'No se pudo guardar la categoría.';
                }
            }
        }

        $this->view('categorias/crear', ['error' => $error]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $categoria = $id > 0 ? $this->categorias->buscar($id) : null;
        if ($categoria === null) {
            http_response_code(404);
            exit('Categoría no encontrada.');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
            $estado = ($_POST['estado'] ?? 'ACTIVA') === 'INACTIVA' ? 'INACTIVA' : 'ACTIVA';

            if ($nombre === '' || mb_strlen($nombre) > 100) {
                $error = 'El nombre es obligatorio y debe tener máximo 100 caracteres.';
                $categoria = array_merge($categoria, [
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'estado' => $estado,
                ]);
            } else {
                try {
                    $this->categorias->actualizar($id, $nombre, $descripcion === '' ? null : $descripcion, $estado);
                    $this->redirect('/admin/categorias');
                } catch (PDOException $exception) {
                    $error = $exception->getCode() === '23000'
                        ? 'Ya existe una categoría con ese nombre.'
                        : 'No se pudo actualizar la categoría.';
                }
            }
        }

        $this->view('categorias/editar', ['categoria' => $categoria, 'error' => $error]);
    }

    public function cambiarEstado(): void
    {
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0 || !$this->categorias->cambiarEstado($id)) {
            http_response_code(404);
            exit('Categoría no encontrada.');
        }
        $this->redirect('/admin/categorias');
    }

    public function eliminar(): void
    {
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            exit('ID de categoría no válido.');
        }

        try {
            if (!$this->categorias->eliminar($id)) {
                http_response_code(404);
                exit('Categoría no encontrada.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->redirect('/admin/categorias?mensaje=categoria_referenciada');
            }
            $this->redirect('/admin/categorias?mensaje=error');
        }

        $this->redirect('/admin/categorias');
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
