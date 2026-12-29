<?php
$adminNavUser = AdminAuth::admin();
?>
<style>
    .admin-nav{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px max(16px,calc((100% - 1100px)/2));background:#171316;color:#f4f0e8;border-bottom:2px solid #d9a441;font:14px Arial,sans-serif}.admin-nav__links,.admin-nav__session{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.admin-nav a{color:#d9a441;text-decoration:none}.admin-nav a:hover{text-decoration:underline}.admin-nav button{padding:8px 12px;border:1px solid #d9a441;background:transparent;color:#f4f0e8;cursor:pointer}@media(max-width:600px){.admin-nav{align-items:flex-start;flex-direction:column}}
</style>
<nav class="admin-nav" aria-label="NavegaciÃ³n administrativa">
    <div class="admin-nav__links"><strong>RB-BAR ADMIN</strong><a href="/admin/categorias">CategorÃ­as</a><a href="/admin/productos">Productos</a><a href="/admin/inventario">Inventario</a></div>
    <div class="admin-nav__session"><span><?php echo htmlspecialchars($adminNavUser['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span><form method="post" action="/admin/logout"><?php echo AdminAuth::csrfField(); ?><button type="submit">Cerrar sesiÃ³n</button></form></div>
</nav>

