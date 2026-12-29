<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

class Administrador extends Model
{
    public function buscarPorUsuario(string $usuario): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, usuario, password FROM administradores WHERE usuario = :usuario LIMIT 1'
        );
        $stmt->execute(['usuario' => $usuario]);
        $admin = $stmt->fetch();

        return $admin === false ? null : $admin;
    }

    public function existeId(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM administradores WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }
}
