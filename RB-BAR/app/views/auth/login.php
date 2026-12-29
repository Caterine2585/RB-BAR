<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso administrativo | RB-BAR</title>
    <style>
        *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 80% 20%,#422738,transparent 35%),#111012;color:#f4f0e8;font-family:Inter,system-ui,sans-serif}.card{width:min(100%,430px);padding:clamp(24px,6vw,42px);background:#1d1a1e;border:1px solid rgba(244,240,232,.15);box-shadow:0 20px 55px #0005}.brand{color:#d9a441;font-size:1rem;font-weight:800;letter-spacing:.16em}.eyebrow{margin:28px 0 8px;color:#d9a441;font-size:.72rem;font-weight:800;letter-spacing:.15em;text-transform:uppercase}h1{margin:0;font:clamp(2.2rem,8vw,3rem)/1.05 Georgia,serif}p{color:#bdb6bd;line-height:1.5}label{display:block;margin:18px 0 7px;font-weight:650}input{width:100%;min-height:48px;padding:12px;background:#111012;border:1px solid rgba(244,240,232,.22);border-radius:4px;color:#f4f0e8;font:inherit}input:focus{outline:2px solid #d9a441;outline-offset:2px}.error{padding:12px;background:#4a252a;color:#ffdfe0;border-left:3px solid #dc7272}.button{width:100%;min-height:48px;margin-top:24px;border:0;border-radius:4px;background:#d9a441;color:#17120c;font:700 1rem inherit;cursor:pointer}.back{display:inline-block;margin-top:20px;color:#d9a441;text-decoration:none}.back:hover{text-decoration:underline}
    </style>
</head>
<body>
<main class="card">
    <a class="brand" href="/">RB-BAR</a>
    <p class="eyebrow">Panel privado</p>
    <h1>Acceso administrador</h1>
    <p>Ingresa con las credenciales administrativas de RB-BAR.</p>
    <?php if (!empty($error)): ?><p class="error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <form method="post" action="/admin/login">
        <?php echo AdminAuth::csrfField(); ?>
        <label for="usuario">Usuario</label>
        <input id="usuario" name="usuario" type="text" maxlength="60" autocomplete="username" required>
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button" type="submit">Iniciar sesión</button>
    </form>
    <a class="back" href="/">Volver al sitio</a>
</main>
</body>
</html>
