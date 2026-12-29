<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

final class Inventario extends Model
{
    private const MAX_STOCK = 4294967295;

    public function resumen(array $filtros = []): array
    {
        $sql = "SELECT p.id AS producto_id, p.nombre, p.estado AS estado_producto, c.nombre AS categoria, p.precio, "
            . "i.cantidad, i.stock_minimo, i.actualizado_en, lm.fecha AS ultimo_movimiento, "
            . "CASE WHEN i.producto_id IS NULL THEN 'SIN REGISTRO' "
            . "WHEN i.cantidad = 0 THEN 'AGOTADO' "
            . "WHEN i.cantidad <= i.stock_minimo THEN 'BAJO' ELSE 'SUFICIENTE' END AS estado_stock "
            . 'FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id '
            . 'LEFT JOIN inventario i ON i.producto_id = p.id '
            . 'LEFT JOIN (SELECT producto_id, MAX(fecha) AS fecha FROM movimientos_inventario GROUP BY producto_id) lm '
            . 'ON lm.producto_id = p.id WHERE 1=1';
        $params = [];
        if (!empty($filtros['busqueda'])) {
            $sql .= ' AND p.nombre LIKE :busqueda';
            $params['busqueda'] = '%' . $filtros['busqueda'] . '%';
        }
        if (!empty($filtros['categoria_id'])) {
            $sql .= ' AND p.categoria_id = :categoria_id';
            $params['categoria_id'] = $filtros['categoria_id'];
        }
        if (!empty($filtros['estado']) && in_array($filtros['estado'], ['SUFICIENTE', 'BAJO', 'AGOTADO', 'SIN REGISTRO'], true)) {
            $sql .= " AND CASE WHEN i.producto_id IS NULL THEN 'SIN REGISTRO' WHEN i.cantidad = 0 THEN 'AGOTADO' "
                . "WHEN i.cantidad <= i.stock_minimo THEN 'BAJO' ELSE 'SUFICIENTE' END = :estado";
            $params['estado'] = $filtros['estado'];
        }
        $ordenes = [
            'producto' => 'p.nombre',
            'categoria' => 'c.nombre, p.nombre',
            'cantidad' => 'i.cantidad IS NULL, i.cantidad',
            'estado' => 'estado_stock, p.nombre',
            'actualizado' => 'i.actualizado_en IS NULL, i.actualizado_en DESC',
        ];
        $orden = $ordenes[$filtros['orden'] ?? 'producto'] ?? $ordenes['producto'];
        $sql .= ' ORDER BY ' . $orden;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function categorias(): array
    {
        return $this->db->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
    }

    public function productosParaMovimiento(): array
    {
        return $this->db->query(
            'SELECT p.id, p.nombre, p.estado, i.cantidad, i.stock_minimo '
            . 'FROM productos p LEFT JOIN inventario i ON i.producto_id = p.id ORDER BY p.nombre'
        )->fetchAll();
    }

    public function movimientos(array $filtros = []): array
    {
        $sql = 'SELECT m.id, m.producto_id, p.nombre AS producto, m.administrador_id, a.nombre AS administrador, '
            . 'm.tipo, m.cantidad, m.motivo, m.fecha FROM movimientos_inventario m '
            . 'INNER JOIN productos p ON p.id = m.producto_id '
            . 'INNER JOIN administradores a ON a.id = m.administrador_id WHERE 1=1';
        $params = [];
        if (!empty($filtros['producto_id'])) {
            $sql .= ' AND m.producto_id = :producto_id';
            $params['producto_id'] = $filtros['producto_id'];
        }
        if (!empty($filtros['tipo']) && in_array($filtros['tipo'], ['ENTRADA', 'SALIDA', 'AJUSTE'], true)) {
            $sql .= ' AND m.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }
        if (!empty($filtros['desde']) && $this->fechaValida((string) $filtros['desde'])) {
            $sql .= ' AND m.fecha >= :desde';
            $params['desde'] = $filtros['desde'] . ' 00:00:00';
        }
        if (!empty($filtros['hasta']) && $this->fechaValida((string) $filtros['hasta'])) {
            $sql .= ' AND m.fecha < DATE_ADD(:hasta, INTERVAL 1 DAY)';
            $params['hasta'] = $filtros['hasta'];
        }
        $sql .= ' ORDER BY m.fecha DESC, m.id DESC LIMIT 500';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function registrarEntrada(int $productoId, int $cantidad, string $motivo, int $administradorId, ?int $stockMinimo = null): void
    {
        $this->validarMovimiento($productoId, $cantidad, $motivo, $administradorId);
        if ($stockMinimo !== null && ($stockMinimo < 0 || $stockMinimo > self::MAX_STOCK)) {
            throw new InvalidArgumentException('El stock mínimo no es válido.');
        }

        $this->db->beginTransaction();
        try {
            $producto = $this->bloquearProducto($productoId);
            $inventario = $this->bloquearInventario($productoId);
            if ($inventario === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO inventario (producto_id, cantidad, stock_minimo) VALUES (:producto_id, :cantidad, :stock_minimo)'
                );
                $stmt->execute([
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'stock_minimo' => $stockMinimo ?? 0,
                ]);
            } else {
                $nuevoStock = (int) $inventario['cantidad'] + $cantidad;
                if ($nuevoStock > self::MAX_STOCK) {
                    throw new InvalidArgumentException('La cantidad supera el máximo permitido por el inventario.');
                }
                $sql = 'UPDATE inventario SET cantidad = :cantidad';
                $params = ['cantidad' => $nuevoStock, 'producto_id' => $productoId];
                if ($stockMinimo !== null) {
                    $sql .= ', stock_minimo = :stock_minimo';
                    $params['stock_minimo'] = $stockMinimo;
                }
                $sql .= ' WHERE producto_id = :producto_id';
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
            }
            if ($producto['estado'] === 'AGOTADO') {
                $stmt = $this->db->prepare("UPDATE productos SET estado = 'DISPONIBLE' WHERE id = :id AND estado = 'AGOTADO'");
                $stmt->execute(['id' => $productoId]);
            }
            $this->insertarMovimiento($productoId, $administradorId, 'ENTRADA', $cantidad, $motivo);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function registrarSalida(int $productoId, int $cantidad, string $motivo, int $administradorId): void
    {
        $this->validarMovimiento($productoId, $cantidad, $motivo, $administradorId);
        $this->db->beginTransaction();
        try {
            $producto = $this->bloquearProducto($productoId);
            $inventario = $this->bloquearInventario($productoId);
            if ($inventario === null || (int) $inventario['cantidad'] < $cantidad) {
                throw new InvalidArgumentException('No hay existencias suficientes para registrar la salida.');
            }
            $nuevoStock = (int) $inventario['cantidad'] - $cantidad;
            $stmt = $this->db->prepare('UPDATE inventario SET cantidad = :cantidad WHERE producto_id = :producto_id');
            $stmt->execute(['cantidad' => $nuevoStock, 'producto_id' => $productoId]);
            if ($nuevoStock === 0 && $producto['estado'] === 'DISPONIBLE') {
                $stmt = $this->db->prepare("UPDATE productos SET estado = 'AGOTADO' WHERE id = :id AND estado = 'DISPONIBLE'");
                $stmt->execute(['id' => $productoId]);
            }
            $this->insertarMovimiento($productoId, $administradorId, 'SALIDA', $cantidad, $motivo);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function actualizarMinimo(int $productoId, int $stockMinimo): void
    {
        if ($productoId < 1 || $stockMinimo < 0 || $stockMinimo > self::MAX_STOCK) {
            throw new InvalidArgumentException('El producto o el stock mínimo no es válido.');
        }
        $this->db->beginTransaction();
        try {
            $this->bloquearProducto($productoId);
            $inventario = $this->bloquearInventario($productoId);
            if ($inventario === null) {
                throw new InvalidArgumentException('Registra una entrada inicial antes de configurar el stock mínimo.');
            }
            $stmt = $this->db->prepare('UPDATE inventario SET stock_minimo = :stock_minimo WHERE producto_id = :producto_id');
            $stmt->execute(['stock_minimo' => $stockMinimo, 'producto_id' => $productoId]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function bloquearProducto(int $productoId): array
    {
        $stmt = $this->db->prepare('SELECT id, estado FROM productos WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $productoId]);
        $producto = $stmt->fetch();
        if ($producto === false) {
            throw new InvalidArgumentException('El producto seleccionado no existe.');
        }
        return $producto;
    }

    private function bloquearInventario(int $productoId): ?array
    {
        $stmt = $this->db->prepare('SELECT cantidad, stock_minimo FROM inventario WHERE producto_id = :id FOR UPDATE');
        $stmt->execute(['id' => $productoId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    private function insertarMovimiento(int $productoId, int $administradorId, string $tipo, int $cantidad, string $motivo): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO movimientos_inventario (producto_id, administrador_id, tipo, cantidad, motivo) '
            . 'VALUES (:producto_id, :administrador_id, :tipo, :cantidad, :motivo)'
        );
        $stmt->execute([
            'producto_id' => $productoId,
            'administrador_id' => $administradorId,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'motivo' => $motivo,
        ]);
    }

    private function validarMovimiento(int $productoId, int $cantidad, string $motivo, int $administradorId): void
    {
        if ($productoId < 1 || $administradorId < 1 || $cantidad < 1 || $cantidad > self::MAX_STOCK) {
            throw new InvalidArgumentException('El producto, la cantidad o el administrador no son válidos.');
        }
        if (trim($motivo) === '' || mb_strlen($motivo) > 255) {
            throw new InvalidArgumentException('El motivo es obligatorio y debe tener máximo 255 caracteres.');
        }
    }

    private function fechaValida(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
