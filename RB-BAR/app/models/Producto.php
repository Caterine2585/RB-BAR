<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

class Producto extends Model
{
    public function todos(): array
    {
        return $this->db->query(
            'SELECT p.id, p.categoria_id, c.nombre AS categoria_nombre, p.nombre, p.descripcion, p.precio, p.imagen, p.estado '
            . 'FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id ORDER BY p.id DESC'
        )->fetchAll();
    }

    public function disponiblesParaMenu(): array
    {
        return $this->db->query(
            "SELECT p.id, p.categoria_id, c.nombre AS categoria_nombre, p.nombre, p.descripcion, p.precio, p.imagen, p.estado, COALESCE(i.cantidad, 0) AS stock "
            . "FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id "
            . 'LEFT JOIN inventario i ON i.producto_id = p.id '
            . "WHERE p.estado = 'DISPONIBLE' AND c.estado = 'ACTIVA' AND i.cantidad > 0 ORDER BY c.nombre, p.nombre"
        )->fetchAll();
    }

    public function porCategoriaDisponible(int $categoriaId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.categoria_id, c.nombre AS categoria_nombre, p.nombre, p.descripcion, p.precio, p.imagen, p.estado, COALESCE(i.cantidad, 0) AS stock "
            . "FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id "
            . 'LEFT JOIN inventario i ON i.producto_id = p.id '
            . "WHERE p.estado = 'DISPONIBLE' AND c.estado = 'ACTIVA' AND c.id = :categoria_id AND i.cantidad > 0 "
            . 'ORDER BY p.nombre'
        );
        $stmt->execute(['categoria_id' => $categoriaId]);

        return $stmt->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, categoria_id, nombre, descripcion, precio, imagen, estado FROM productos WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $producto = $stmt->fetch();

        return $producto === false ? null : $producto;
    }

    public function crear(int $categoriaId, string $nombre, ?string $descripcion, float $precio, string $estado): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO productos (categoria_id, nombre, descripcion, precio, estado) '
            . 'VALUES (:categoria_id, :nombre, :descripcion, :precio, :estado)'
        );
        $stmt->execute([
            'categoria_id' => $categoriaId,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'estado' => $estado,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, int $categoriaId, string $nombre, ?string $descripcion, float $precio, string $estado): void
    {
        $stmt = $this->db->prepare(
            'UPDATE productos SET categoria_id = :categoria_id, nombre = :nombre, descripcion = :descripcion, '
            . 'precio = :precio, estado = :estado WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'categoria_id' => $categoriaId,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'estado' => $estado,
        ]);
    }

    public function cambiarEstado(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE productos SET estado = IF(estado = 'INACTIVO', 'DISPONIBLE', 'INACTIVO') WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM productos WHERE id = :id AND estado = \'INACTIVO\'');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
