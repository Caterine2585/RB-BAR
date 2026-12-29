<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

class Evento extends Model
{
    public function proximosActivos(?int $limite = null): array
    {
        $sql = "SELECT id, nombre, descripcion, fecha, hora, imagen FROM eventos "
            . "WHERE estado = 'ACTIVO' AND fecha >= CURRENT_DATE ORDER BY fecha, hora";
        if ($limite !== null) {
            $sql .= ' LIMIT ' . max(1, min($limite, 50));
        }

        return $this->db->query($sql)->fetchAll();
    }
}
