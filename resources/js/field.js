// Saha sipariş ekranı. Katalog sayfayla birlikte gelir; arama ve adet girişi
// sunucuya gitmeden çalışır. Girilen adetler telefonda saklanır, sayfa kapansa
// ya da bağlantı kopsa da sipariş kaybolmaz.

const money = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const price = (value) => `${money.format(value)} ₺`;
const draftKey = (customer) => `bfpet-saha:${customer}`;

function readDraft(customer) {
    try {
        return JSON.parse(localStorage.getItem(draftKey(customer))) ?? {};
    } catch {
        return {};
    }
}

function writeDraft(customer, draft) {
    try {
        if (draft === null) {
            localStorage.removeItem(draftKey(customer));
        } else {
            localStorage.setItem(draftKey(customer), JSON.stringify(draft));
        }
    } catch {
        // Depolama kapalıysa ekran taslaksız çalışmaya devam eder.
    }
}

// crypto.randomUUID yalnızca https'te var; yerel ağda http kullanılıyor.
function uuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

    return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;

    return node;
}

const fold = (text) =>
    String(text ?? '')
        .toLocaleLowerCase('tr')
        .replace(/ı/g, 'i')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

function startOrder(root) {
    const $ = (name) => root.querySelector(`[data-${name}]`);
    const catalog = JSON.parse($('catalog').textContent);
    const customer = root.dataset.customer;
    const credit = root.dataset.credit === '' ? null : Number(root.dataset.credit);
    const max = Number(root.dataset.max);

    const options = new Map();
    catalog.products.forEach((product) => {
        product.search = fold([product.name, product.brand, ...product.options.flatMap((o) => [o.sku, o.barcode, o.label])].join(' '));
        product.options.forEach((option) => options.set(option.key, { ...option, product }));
    });

    const draft = readDraft(customer);
    const quantities = new Map(
        Object.entries(draft.quantities ?? {}).filter(([key, quantity]) => options.get(key)?.in_stock && quantity > 0),
    );
    let token = draft.token ?? root.dataset.token;
    $('note').value = draft.note ?? '';

    const steppers = new Set();
    const cards = new Map();
    let filter = 'all';

    const save = () =>
        writeDraft(customer, { quantities: Object.fromEntries(quantities), note: $('note').value, token });

    function setQuantity(key, value) {
        const quantity = Math.max(0, Math.min(max, Math.trunc(Number(value)) || 0));
        if (quantity === (quantities.get(key) ?? 0)) return refresh();

        if (quantity > 0) quantities.set(key, quantity);
        else quantities.delete(key);

        // Değişen sipariş yeni sipariştir; değişmeden tekrar gönderilen aynı kayda düşer.
        token = uuid();
        save();
        refresh();
    }

    function photo(src, alt, tag = 'span') {
        const box = el(tag, 'photo');
        if (src) {
            const image = el('img');
            image.src = src;
            image.alt = alt;
            image.loading = 'lazy';
            image.decoding = 'async';
            box.append(image);
        }

        return box;
    }

    function stepper(option, name) {
        if (!option.in_stock) return el('span', 'soldout', 'Stokta yok');

        const box = el('div', 'stepper');
        const minus = el('button', '', '−');
        const input = el('input');
        const plus = el('button', '', '+');
        minus.type = plus.type = 'button';
        minus.setAttribute('aria-label', `${name}: azalt`);
        plus.setAttribute('aria-label', `${name}: artır`);
        input.type = 'number';
        input.min = 0;
        input.max = max;
        input.inputMode = 'numeric';
        input.setAttribute('aria-label', `${name}: adet`);

        minus.addEventListener('click', () => setQuantity(option.key, (quantities.get(option.key) ?? 0) - 1));
        plus.addEventListener('click', () => setQuantity(option.key, (quantities.get(option.key) ?? 0) + 1));
        input.addEventListener('focus', () => input.select());
        input.addEventListener('change', () => setQuantity(option.key, input.value));
        box.append(minus, input, plus);
        steppers.add({ key: option.key, input, box });

        return box;
    }

    function optionRow(option, title) {
        const row = el('div', 'option');
        const text = el('div');
        text.append(el('b', '', title), el('small', '', option.sku ?? ''), el('span', '', price(option.price)));
        row.append(photo(option.image, ''), text, stepper(option, title));

        return row;
    }

    function openOptions(product) {
        $('options-title').textContent = product.name;
        $('options-list').replaceChildren(...product.options.map((option) => optionRow(option, option.label || product.name)));
        refresh();
        $('options').showModal();
        $('options-list').scrollTop = 0;
    }

    function card(product) {
        const single = product.options.length === 1;
        const node = el('article', 'card');
        const picture = photo(product.image, product.name, single ? 'span' : 'button');
        const badge = el('span', 'card__qty');
        badge.hidden = true;
        picture.append(badge);

        const body = el('div', 'card__body');
        const prices = product.options.map((option) => option.price);
        const lowest = Math.min(...prices);
        const priceLine = el('p', 'card__price', price(lowest));
        if (Math.max(...prices) > lowest) priceLine.append(el('small', '', ' ve üzeri'));
        body.append(el('h2', 'card__name', product.name), priceLine);

        if (single) {
            const [option] = product.options;
            if (option.label) body.insertBefore(el('small', '', option.label), priceLine);
            body.append(stepper(option, product.name));
        } else {
            const button = el('button', 'btn', `${product.options.length} çeşit, seç`);
            button.type = 'button';
            picture.type = 'button';
            picture.setAttribute('aria-label', `${product.name}: çeşitleri aç`);
            [button, picture].forEach((target) => target.addEventListener('click', () => openOptions(product)));
            body.append(button);
        }

        node.append(picture, body);
        cards.set(product.id, { node, badge, product });

        return node;
    }

    function total() {
        let sum = 0;
        quantities.forEach((quantity, key) => {
            sum += Math.round(options.get(key).price * quantity * 100);
        });

        return sum / 100;
    }

    function refresh() {
        steppers.forEach((entry) => {
            if (!entry.box.isConnected) return steppers.delete(entry);
            entry.input.value = quantities.get(entry.key) ?? 0;
        });

        cards.forEach(({ node, badge, product }) => {
            const count = product.options.reduce((sum, option) => sum + (quantities.get(option.key) ?? 0), 0);
            node.classList.toggle('is-picked', count > 0);
            badge.hidden = count === 0;
            badge.textContent = count;
        });

        const sum = total();
        const pieces = [...quantities.values()].reduce((a, b) => a + b, 0);
        $('total').textContent = $('summary-total').textContent = price(sum);
        $('count').textContent = pieces ? `${quantities.size} kalem, ${pieces} adet` : 'Henüz ürün seçilmedi';
        $('review').disabled = pieces === 0;
        $('submit').disabled = pieces === 0;

        const onAccount = $('on-account');
        if (onAccount) {
            const over = sum > credit;
            onAccount.disabled = over;
            if (over) onAccount.checked = false;
            $('credit-note').textContent = over
                ? `Limit yetersiz. Kullanılabilir: ${price(credit)}`
                : `Kullanılabilir limit ${price(credit)}`;
        }
    }

    function applyFilter() {
        const words = fold($('search').value).split(/\s+/).filter(Boolean);
        let visible = 0;

        cards.forEach(({ node, product }) => {
            const inCategory =
                filter === 'all' || (filter === 'previous' ? product.previous : product.categories.includes(filter));
            const show = inCategory && words.every((word) => product.search.includes(word));
            node.hidden = !show;
            if (show) visible += 1;
        });

        $('empty').hidden = visible > 0;
    }

    const chips = [{ id: 'all', name: 'Tümü' }];
    if (catalog.products.some((product) => product.previous)) chips.push({ id: 'previous', name: 'Daha önce aldıkları' });
    chips.push(...catalog.categories);
    $('chips').append(
        ...chips.map((chip) => {
            const button = el('button', 'chip', chip.name);
            button.type = 'button';
            button.setAttribute('aria-pressed', String(chip.id === filter));
            button.addEventListener('click', () => {
                filter = chip.id;
                [...$('chips').children].forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
                applyFilter();
                window.scrollTo({ top: 0 });
            });

            return button;
        }),
    );

    $('search').addEventListener('input', applyFilter);
    $('note').addEventListener('input', save);

    $('review').addEventListener('click', () => {
        $('summary-list').replaceChildren(
            ...[...quantities.keys()].map((key) => {
                const option = options.get(key);

                return optionRow(option, option.label ? `${option.product.name} · ${option.label}` : option.product.name);
            }),
        );
        refresh();
        $('summary').showModal();
    });

    root.querySelectorAll('dialog').forEach((dialog) => {
        dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => event.target === dialog && dialog.close());
    });

    $('form').addEventListener('submit', (event) => {
        if (!navigator.onLine) {
            event.preventDefault();
            window.alert('İnternet bağlantısı yok. Sipariş telefonda saklandı, bağlantı gelince tekrar kaydedin.');

            return;
        }

        $('token-input').value = token;
        $('hidden').replaceChildren(
            ...[...quantities].map(([key, quantity]) => {
                const input = el('input');
                input.type = 'hidden';
                input.name = `items[${key}]`;
                input.value = quantity;

                return input;
            }),
        );
        save();
        $('submit').disabled = true;
        $('submit').textContent = 'Kaydediliyor';
    });

    // Tarayıcı geri tuşuyla dönünce düğme kilitli kalmasın.
    window.addEventListener('pageshow', () => {
        $('submit').textContent = 'Siparişi kaydet';
        refresh();
    });

    $('grid').append(...catalog.products.map(card));
    refresh();
    applyFilter();
}

const saved = document.querySelector('[data-order-saved]');
if (saved) writeDraft(saved.dataset.orderSaved, null);

document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => {
        form.querySelector('button:not([type="button"])').disabled = true;
    });
    window.addEventListener('pageshow', () => {
        form.querySelector('button:not([type="button"])').disabled = false;
    });
});

const order = document.querySelector('[data-order]');
if (order) startOrder(order);
