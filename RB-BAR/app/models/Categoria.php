<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

class Categoria extends Model
{
    public function todas(): array
    {
        return $this->db->query(
            'SELECT id, nombre, descripcion, estado FROM categorias ORDER BY nombre, id'
        )->fetchAll();
    }

    public function activas(): array
    {
        return $this->db->query(
            "SELECT id, nombre, descripcion, estado FROM categorias WHERE estado = 'ACTIVA' ORDER BY nombre, id"
        )->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, descripcion, estado FROM categorias WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $categoria = $stmt->fetch();

        return $categoria === false ? null : $categoria;
    }

    public function crear(string $nombre, ?string $descripcion, string $estado): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categorias (nombre, descripcion, estado) VALUES (:nombre, :descripcion, :estado)'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'estado' => $estado,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $descripcion, string $estado): void
    {
        $stmt = $this->db->prepare(
            'UPDATE categorias SET nombre = :nombre, descripcion = :descripcion, estado = :estado WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'estado' => $estado,
        ]);
    }

    public function cambiarEstado(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE categorias SET estado = IF(estado = 'ACTIVA', 'INACTIVA', 'ACTIVA') WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categorias WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
