<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Inventario.php';

final class InventarioController extends Controller
{
    private Inventario $inventario;

    public function __construct()
    {
        $this->inventario = new Inventario();
    }

    public function index(): void
    {
        $mensaje = match ($_GET['mensaje'] ?? '') {
            'entrada_ok' => 'Entrada registrada correctamente.',
            'salida_ok' => 'Salida registrada correctamente.',
            'minimo_ok' => 'Stock mínimo actualizado.',
            default => null,
        };
        $filtros = [
            'busqueda' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 150),
            'categoria_id' => $this->enteroQuery('categoria_id'),
            'estado' => (string) ($_GET['estado'] ?? ''),
            'orden' => (string) ($_GET['orden'] ?? 'producto'),
        ];
        $this->view('inventario/index', [
            'filas' => $this->inventario->resumen($filtros),
            'productos' => $this->inventario->productosParaMovimiento(),
            'categorias' => $this->inventario->categorias(),
            'filtros' => $filtros,
            'mensaje' => $mensaje,
            'error' => null,
        ]);
    }

    public function entrada(): void
    {
        $this->requirePost();
        try {
            $id = $this->enteroPost('producto_id');
            $cantidad = $this->enteroPost('cantidad');
            $minimoRaw = trim((string) ($_POST['stock_minimo'] ?? ''));
            $minimo = $minimoRaw === '' ? null : $this->enteroPost('stock_minimo');
            $motivo = trim((string) ($_POST['motivo'] ?? ''));
            $this->inventario->registrarEntrada($id, $cantidad, $motivo, $this->adminId(), $minimo);
            $this->redirect('/admin/inventario?mensaje=entrada_ok');
        } catch (InvalidArgumentException $e) {
            $this->mostrarError($e->getMessage());
        } catch (PDOException $e) {
            error_log('Fallo al registrar entrada de inventario: ' . $e->getMessage());
            $this->mostrarError('No fue posible registrar la entrada. Revisa los datos e inténtalo de nuevo.');
        }
    }

    public function salida(): void
    {
        $this->requirePost();
        try {
            $this->inventario->registrarSalida(
                $this->enteroPost('producto_id'),
                $this->enteroPost('cantidad'),
                trim((string) ($_POST['motivo'] ?? '')),
                $this->adminId()
            );
            $this->redirect('/admin/inventario?mensaje=salida_ok');
        } catch (InvalidArgumentException $e) {
            $this->mostrarError($e->getMessage());
        } catch (PDOException $e) {
            error_log('Fallo al registrar salida de inventario: ' . $e->getMessage());
            $this->mostrarError('No fue posible registrar la salida. Revisa los datos e inténtalo de nuevo.');
        }
    }

    public function minimo(): void
    {
        $this->requirePost();
        try {
            $this->inventario->actualizarMinimo(
                $this->enteroPost('producto_id'),
                $this->enteroPost('stock_minimo')
            );
            $this->redirect('/admin/inventario?mensaje=minimo_ok');
        } catch (InvalidArgumentException $e) {
            $this->mostrarError($e->getMessage());
        } catch (PDOException $e) {
            error_log('Fallo al actualizar stock mínimo: ' . $e->getMessage());
            $this->mostrarError('No fue posible actualizar el stock mínimo.');
        }
    }

    public function movimientos(): void
    {
        $tipo = (string) ($_GET['tipo'] ?? '');
        $productoId = filter_var($_GET['producto_id'] ?? null, FILTER_VALIDATE_INT);
        $this->view('inventario/movimientos', [
            'movimientos' => $this->inventario->movimientos([
                'tipo' => $tipo,
                'producto_id' => $productoId !== false && $productoId > 0 ? $productoId : null,
                'desde' => (string) ($_GET['desde'] ?? ''),
                'hasta' => (string) ($_GET['hasta'] ?? ''),
            ]),
            'productos' => $this->inventario->productosParaMovimiento(),
            'tipo' => $tipo,
            'productoId' => $productoId !== false && $productoId > 0 ? $productoId : null,
            'desde' => (string) ($_GET['desde'] ?? ''),
            'hasta' => (string) ($_GET['hasta'] ?? ''),
        ]);
    }

    private function enteroQuery(string $key): ?int
    {
        $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
        return $value !== false && $value > 0 ? $value : null;
    }

    private function enteroPost(string $key): int
    {
        $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false) {
            throw new InvalidArgumentException('Completa los campos numéricos con enteros válidos.');
        }
        return $value;
    }

    private function adminId(): int
    {
        require_once __DIR__ . '/../core/AdminAuth.php';
        $admin = AdminAuth::admin();
        if ($admin === null) {
            http_response_code(401);
            exit('La sesión administrativa no está activa.');
        }
        return (int) $admin['id'];
    }

    private function mostrarError(string $error): void
    {
        http_response_code(422);
        $this->view('inventario/index', [
            'filas' => $this->inventario->resumen(),
            'productos' => $this->inventario->productosParaMovimiento(),
            'categorias' => $this->inventario->categorias(),
            'filtros' => ['busqueda' => '', 'categoria_id' => null, 'estado' => '', 'orden' => 'producto'],
            'mensaje' => null,
            'error' => $error,
        ]);
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }
    }
}
