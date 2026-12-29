document.addEventListener('DOMContentLoaded', () => {
    const filters = [...document.querySelectorAll('[data-filter]')];
    const products = [...document.querySelectorAll('.product-card')];
    const empty = document.querySelector('.menu-filter-empty');
    const requested = new URLSearchParams(window.location.search).get('categoria_id') || '0';

    const applyFilter = (id) => {
        filters.forEach((button) => button.classList.toggle('is-active', button.dataset.filter === id));
        let visible = 0;
        products.forEach((product) => {
            const hidden = id !== '0' && product.dataset.category !== id;
            product.classList.toggle('is-hidden', hidden);
            if (!hidden) visible += 1;
        });
        if (empty) empty.hidden = visible > 0 || products.length === 0;
    };

    applyFilter(filters.some((button) => button.dataset.filter === requested) ? requested : '0');
    filters.forEach((button) => button.addEventListener('click', () => applyFilter(button.dataset.filter)));
});
