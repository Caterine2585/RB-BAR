<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar producto - RB-BAR</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f5f5;color:#222;font-family:Arial,sans-serif}.container{max-width:700px;margin:40px auto;padding:20px}.card{background:#fff;padding:30px;border-radius:10px;box-shadow:0 2px 10px #0001}h1{margin-top:0}.campo{margin-bottom:20px}label{display:block;margin-bottom:7px;font-weight:bold}input,textarea,select{width:100%;padding:11px;border:1px solid #ccc;border-radius:6px;font-size:15px}textarea{min-height:100px;resize:vertical}.acciones{display:flex;gap:10px;margin-top:25px}.btn{display:inline-block;padding:11px 18px;border:0;border-radius:6px;text-decoration:none;cursor:pointer}.btn-primary{background:#222;color:#fff}.btn-secondary{background:#ddd;color:#222}.error{padding:12px;background:#f8dede;color:#842020;border-radius:6px}@media(max-width:600px){.container{margin:20px auto;padding:15px}.card{padding:20px}.acciones{flex-direction:column}.acciones .btn{text-align:center}}
    </style>
</head>
<body><?php require __DIR__ . '/../layouts/admin-nav.php'; ?>
<?php $estado = $producto['estado'] ?? 'DISPONIBLE'; ?>
<main class="container"><section class="card">
    <h1>Editar producto</h1>
    <p>Modifica la información del producto.</p>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <form method="post" action="/admin/productos/editar?id=<?php echo (int) $producto['id']; ?>"><?php echo AdminAuth::csrfField(); ?>
        <div class="campo"><label for="nombre">Nombre del producto</label><input id="nombre" name="nombre" maxlength="150" required value="<?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="campo"><label for="descripcion">Descripción</label><textarea id="descripcion" name="descripcion"><?php echo htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div class="campo"><label for="categoria_id">Categoría</label><select id="categoria_id" name="categoria_id" required><?php foreach ($categorias as $categoria): ?><option value="<?php echo (int) $categoria['id']; ?>" <?php echo (int) $producto['categoria_id'] === (int) $categoria['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?><?php echo $categoria['estado'] !== 'ACTIVA' ? ' (inactiva)' : ''; ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="precio">Precio</label><input type="number" id="precio" name="precio" min="0" max="99999999.99" step="0.01" required value="<?php echo htmlspecialchars((string) $producto['precio'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="campo"><label for="estado">Estado</label><select id="estado" name="estado"><option value="DISPONIBLE" <?php echo $estado === 'DISPONIBLE' ? 'selected' : ''; ?>>Disponible</option><option value="AGOTADO" <?php echo $estado === 'AGOTADO' ? 'selected' : ''; ?>>Agotado</option><option value="INACTIVO" <?php echo $estado === 'INACTIVO' ? 'selected' : ''; ?>>Inactivo</option></select></div>
        <div class="acciones"><a href="/admin/productos" class="btn btn-secondary">Cancelar</a><button type="submit" class="btn btn-primary">Guardar cambios</button></div>
    </form>
</section></main>
</body>
</html>
