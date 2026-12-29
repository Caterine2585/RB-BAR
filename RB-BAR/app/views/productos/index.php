<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - RB-BAR</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f5f5;color:#222;font-family:Arial,sans-serif}.container{max-width:1100px;margin:35px auto;padding:20px}.heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}h1{margin:0}.table-wrap{overflow-x:auto;background:white;border-radius:10px;box-shadow:0 2px 10px #0001}table{width:100%;border-collapse:collapse;min-width:760px}th,td{text-align:left;padding:14px;border-bottom:1px solid #eee}th{background:#fafafa}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.btn{display:inline-block;border:0;border-radius:6px;padding:9px 12px;background:#e9e9e9;color:#222;text-decoration:none;cursor:pointer}.primary{background:#222;color:white}.danger{background:#f4d8d8;color:#8e2222}.state{border:0;border-radius:16px;padding:7px 10px;background:#e1f2e3;color:#246b2d}.state.AGOTADO{background:#fff0c9;color:#795a00}.state.INACTIVO{background:#f8dede;color:#842020}.notice{padding:12px;background:#f8dede;color:#842020;border-radius:6px}.muted{color:#666}.empty{text-align:center;padding:28px}@media(max-width:650px){.container{margin:15px auto;padding:14px}.heading{align-items:stretch;flex-direction:column}}
    </style>
</head>
<body><?php require __DIR__ . '/../layouts/admin-nav.php'; ?>
<main class="container">
    <div class="heading"><h1>Productos</h1><a class="btn primary" href="/admin/productos/crear">+ Nuevo producto</a></div>
    <?php if (!empty($mensaje)): ?><p class="notice" role="alert"><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php if (empty($productos)): ?><tr><td colspan="6" class="empty">No hay productos registrados.</td></tr><?php endif; ?>
        <?php foreach ($productos as $producto): ?>
            <tr>
                <td><?php echo (int) $producto['id']; ?></td>
                <td><strong><?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?></strong><?php if (!empty($producto['descripcion'])): ?><div class="muted"><?php echo htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?></td>
                <td><?php echo htmlspecialchars($producto['categoria_nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>$<?php echo number_format((float) $producto['precio'], 2, ',', '.'); ?></td>
                <td><span class="state <?php echo htmlspecialchars($producto['estado'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($producto['estado'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                <td><div class="actions">
                    <a class="btn" href="/admin/productos/editar?id=<?php echo (int) $producto['id']; ?>">Editar</a>
                    <form method="post" action="/admin/productos/estado"><?php echo AdminAuth::csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $producto['id']; ?>"><button class="btn" type="submit"><?php echo $producto['estado'] === 'INACTIVO' ? 'Activar' : 'Inactivar'; ?></button></form>
                    <?php if ($producto['estado'] === 'INACTIVO'): ?><form method="post" action="/admin/productos/eliminar" onsubmit="return confirm('¿Eliminar este producto?');"><?php echo AdminAuth::csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $producto['id']; ?>"><button class="btn danger" type="submit">Eliminar</button></form><?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</main>
</body>
</html>
