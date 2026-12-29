<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Model.php';

class Promocion extends Model
{
    public function vigentes(?int $limite = null): array
    {
        $sql = "SELECT id, nombre, descripcion, tipo, valor, fecha_inicio, fecha_fin FROM promociones "
            . "WHERE estado = 'ACTIVA' AND fecha_inicio <= CURRENT_DATE AND fecha_fin >= CURRENT_DATE "
            . 'ORDER BY fecha_fin, nombre';
        if ($limite !== null) {
            $sql .= ' LIMIT ' . max(1, min($limite, 50));
        }

        return $this->db->query($sql)->fetchAll();
    }
}
