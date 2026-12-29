(() => {
    const cartKey = 'rbbar_cart';
    const noteKey = 'rbbar_cart_note';
    const money = (value) => new Intl.NumberFormat('es-CO', {
        style: 'currency', currency: 'COP', maximumFractionDigits: 0,
    }).format(Number(value) || 0);
    const read = () => {
        try {
            const value = JSON.parse(localStorage.getItem(cartKey) || '[]');
            return Array.isArray(value) ? value : [];
        } catch {
            return [];
        }
    };
    const save = (items) => localStorage.setItem(cartKey, JSON.stringify(items));
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    const message = (value) => {
        const target = document.querySelector('[data-cart-notice]');
        if (target) target.textContent = value;
    };
    const render = () => {
        const items = read();
        const total = items.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
        document.querySelectorAll('[data-cart-count]').forEach((element) => {
            element.textContent = items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        });
        document.querySelectorAll('[data-cart-total]').forEach((element) => { element.textContent = money(total); });
        const list = document.querySelector('[data-cart-items]');
        if (list) {
            list.innerHTML = items.length ? items.map((item) => `
                <div class="cart-item"><div><strong>${escapeHtml(item.name)}</strong><p>${money(item.price)} c/u</p>
                    <div class="cart-quantity"><button type="button" data-a="-" data-i="${escapeHtml(item.id)}">−</button>
                    <span>${Number(item.quantity)}</span><button type="button" data-a="+" data-i="${escapeHtml(item.id)}">+</button>
                    <button type="button" data-a="x" data-i="${escapeHtml(item.id)}" aria-label="Quitar ${escapeHtml(item.name)}">×</button></div>
                </div><strong>${money(Number(item.price) * Number(item.quantity))}</strong></div>`).join('') : '<p class="cart-empty">Aún no has elegido nada.</p>';
        }
        const note = document.querySelector('[data-cart-note]');
        if (note) note.value = localStorage.getItem(noteKey) || '';
    };
    const syncWithAvailableProducts = () => {
        if (!document.querySelector('[data-product-menu]')) return;
        const buttons = [...document.querySelectorAll('[data-add-product]')];
        const available = new Map(buttons.map((button) => [String(button.dataset.id), button]));
        const synced = read().flatMap((item) => {
            const button = available.get(String(item.id));
            if (!button) return [];
            const stock = Number(button.dataset.stock) || 0;
            const quantity = Math.min(Math.max(0, Math.floor(Number(item.quantity) || 0)), stock);
            if (quantity === 0) return [];
            return [{
                ...item,
                id: String(button.dataset.id),
                name: button.dataset.name,
                price: Number(button.dataset.price),
                stock,
                quantity,
            }];
        });
        save(synced);
    };
    const change = (id, delta) => {
        const items = read();
        const item = items.find((entry) => String(entry.id) === String(id));
        if (!item) return;
        if (delta > 0 && Number(item.quantity) >= Number(item.stock)) {
            message('No hay más unidades disponibles.');
            return;
        }
        item.quantity += delta;
        if (item.quantity < 1) items.splice(items.indexOf(item), 1);
        save(items);
        message('');
        render();
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-product]');
        if (button) {
            const stock = Number(button.dataset.stock) || 0;
            if (stock < 1) {
                message('Este producto no tiene unidades disponibles.');
                return;
            }
            const items = read();
            const item = items.find((entry) => String(entry.id) === String(button.dataset.id));
            if (item) {
                item.stock = stock;
                item.price = Number(button.dataset.price);
                item.name = button.dataset.name;
                if (Number(item.quantity) >= stock) {
                    message('No hay más unidades disponibles.');
                    return;
                }
                item.quantity += 1;
            } else {
                items.push({
                    id: String(button.dataset.id), name: button.dataset.name,
                    price: Number(button.dataset.price), stock, quantity: 1,
                });
            }
            save(items);
            message('Producto agregado al carrito.');
            render();
            return;
        }

        const action = event.target.closest('[data-a]');
        if (action) change(action.dataset.i, action.dataset.a === '+' ? 1 : (action.dataset.a === '-' ? -1 : -999));
        if (event.target.matches('[data-empty-cart]')) {
            save([]);
            render();
        }
    });
    document.addEventListener('input', (event) => {
        if (event.target.matches('[data-cart-note]')) localStorage.setItem(noteKey, event.target.value);
    });

    window.RBBarCart = { read, money, count: () => read().reduce((sum, item) => sum + Number(item.quantity || 0), 0) };
    document.addEventListener('DOMContentLoaded', () => {
        syncWithAvailableProducts();
        render();
    });
})();
