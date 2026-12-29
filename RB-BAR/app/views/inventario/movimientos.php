<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Movimientos de inventario - RB-BAR</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f5f5;color:#222;font:15px Arial,sans-serif}.wrap{max-width:1100px;margin:28px auto;padding:16px}.panel{background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 10px #0001;margin-top:18px}.heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.filters{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.filters label{display:flex;flex-direction:column;gap:5px}.filters select{min-height:42px;min-width:180px;padding:8px;border:1px solid #aaa;border-radius:5px}.btn{min-height:42px;padding:10px 14px;border:0;border-radius:5px;background:#211d20;color:#fff;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:750px}th,td{text-align:left;padding:12px;border-bottom:1px solid #eee}th{background:#fafafa}.empty{text-align:center;padding:30px;color:#555}@media(max-width:650px){.wrap{padding:12px;margin:10px auto}.filters{align-items:stretch;flex-direction:column}.filters select,.filters .btn{width:100%}}
    </style>
</head>
<body><?php require __DIR__ . '/../layouts/admin-nav.php'; ?>
<main class="wrap">
    <header class="heading"><h1>Movimientos de inventario</h1><a class="btn" href="/admin/inventario">Volver al inventario</a></header>
    <section class="panel"><form class="filters" method="get" action="/admin/inventario/movimientos">
        <label>Producto<select name="producto_id"><option value="">Todos</option><?php foreach ($productos as $p): ?><option value="<?php echo (int) $p['id']; ?>" <?php echo $productoId === (int) $p['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select></label>
        <label>Tipo<select name="tipo"><option value="">Todos</option><?php foreach (['ENTRADA', 'SALIDA', 'AJUSTE'] as $opcion): ?><option value="<?php echo $opcion; ?>" <?php echo $tipo === $opcion ? 'selected' : ''; ?>><?php echo $opcion; ?></option><?php endforeach; ?></select></label>
        <label>Desde<input type="date" name="desde" value="<?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?>"></label>
        <label>Hasta<input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?>"></label>
        <button class="btn" type="submit">Filtrar</button>
    </form></section>
    <section class="panel"><div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Cantidad</th><th>Motivo</th><th>Administrador</th></tr></thead><tbody>
        <?php if (empty($movimientos)): ?><tr><td colspan="6" class="empty">No hay movimientos registrados para estos filtros.</td></tr><?php endif; ?>
        <?php foreach ($movimientos as $m): ?><tr><td><?php echo htmlspecialchars($m['fecha'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($m['producto'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($m['tipo'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo (int) $m['cantidad']; ?></td><td><?php echo htmlspecialchars($m['motivo'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($m['administrador'], ENT_QUOTES, 'UTF-8'); ?></td></tr><?php endforeach; ?>
    </tbody></table></div><p>Se muestran como máximo los 500 movimientos más recientes.</p></section>
</main></body></html>
