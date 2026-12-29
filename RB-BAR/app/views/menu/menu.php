<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">
    <section class="menu-intro"><div class="container"><p class="eyebrow">Nuestra carta</p><h1>Menú RB-BAR</h1><p>Explora las categorías y productos disponibles.</p></div></section>
    <section class="section" data-product-menu><div class="container">
        <div class="category-filter" aria-label="Filtrar por categoría">
            <?php foreach ($categories as $category): ?><button type="button" class="filter-button <?php echo (int) $category['id'] === $selectedCategoryId ? 'is-active' : ''; ?>" data-filter="<?php echo (int) $category['id']; ?>"><?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?></button><?php endforeach; ?>
        </div>
        <?php if (empty($products)): ?>
            <div class="menu-empty"><h2>Próximamente habrá productos disponibles</h2><p>Estamos preparando la carta de RB-BAR. Vuelve pronto para descubrirla.</p></div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="product-card" data-category="<?php echo (int) $product['category_id']; ?>">
                        <?php if ($product['image'] !== ''): ?><div class="product-card__visual"><img src="<?php echo htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"></div><?php else: ?><div class="product-card__visual"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                        <div class="product-card__body"><p class="product-card__category"><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?></p><h2><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                            <?php if ($product['description'] !== ''): ?><p><?php echo htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                            <div class="product-card__bottom"><strong><?php echo '$' . number_format($product['price'], 0, ',', '.'); ?></strong><button class="add-button" type="button" data-add-product data-id="<?php echo $product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo $product['price']; ?>" data-stock="<?php echo $product['stock']; ?>">Agregar</button></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="menu-empty menu-filter-empty" hidden>No hay productos disponibles en esta categoría.</p>
    </div></section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
