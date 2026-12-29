<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías - RB-BAR</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f5f5;color:#222;font-family:Arial,sans-serif}.container{max-width:1000px;margin:35px auto;padding:20px}.heading{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:22px}h1{margin:0}.list{background:white;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px #0001}.row{display:grid;grid-template-columns:80px 1fr 150px 180px;align-items:center;gap:15px;padding:17px 20px;border-bottom:1px solid #eee}.row:last-child{border-bottom:0}.muted{color:#777}.name{font-weight:bold;color:#222}.actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.btn{display:inline-block;padding:9px 13px;border:0;border-radius:6px;background:#e9e9e9;color:#222;text-decoration:none;cursor:pointer}.primary{background:#222;color:#fff}.danger{background:#f4d8d8;color:#8e2222}.state{padding:7px 12px;border:0;border-radius:18px;cursor:pointer}.active{background:#dff3e3;color:#218739}.inactive{background:#f8dede;color:#a62929}.notice{padding:12px;background:#f8dede;color:#842020;border-radius:6px}.empty{padding:30px;text-align:center;color:#777}@media(max-width:750px){.container{margin:15px auto;padding:15px}.heading{align-items:stretch;flex-direction:column}.row{grid-template-columns:1fr;gap:10px;padding:16px}.actions{align-items:flex-start}}
    </style>
</head>
<body><?php require __DIR__ . '/../layouts/admin-nav.php'; ?>
<main class="container">
    <div class="heading"><h1>Categorías</h1><a class="btn primary" href="/admin/categorias/crear">+ Nueva categoría</a></div>
    <?php if (!empty($mensaje)): ?><p class="notice" role="alert"><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <section class="list">
        <?php if (empty($categorias)): ?><div class="empty">No hay categorías registradas.</div><?php endif; ?>
        <?php foreach ($categorias as $categoria): $activa = $categoria['estado'] === 'ACTIVA'; ?>
            <article class="row">
                <span class="muted">#<?php echo (int) $categoria['id']; ?></span>
                <a class="name" href="/admin/categorias/editar?id=<?php echo (int) $categoria['id']; ?>"><?php echo htmlspecialchars($categoria['nombre'], ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($categoria['descripcion'])): ?><div class="muted"><?php echo htmlspecialchars($categoria['descripcion'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?></a>
                <form method="post" action="/admin/categorias/estado"><?php echo AdminAuth::csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $categoria['id']; ?>"><button class="state <?php echo $activa ? 'active' : 'inactive'; ?>" type="submit"><?php echo $activa ? 'Activa' : 'Inactiva'; ?></button></form>
                <div class="actions"><a class="btn" href="/admin/categorias/editar?id=<?php echo (int) $categoria['id']; ?>">Editar</a><?php if (!$activa): ?><form method="post" action="/admin/categorias/eliminar" onsubmit="return confirm('¿Eliminar esta categoría?');"><?php echo AdminAuth::csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $categoria['id']; ?>"><button class="btn danger" type="submit">Eliminar</button></form><?php endif; ?></div>
            </article>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
