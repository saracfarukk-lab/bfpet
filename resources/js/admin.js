/**
 * Yonetim paneli etkilesimleri. Cerceve kullanmadan, kucuk ve bagimsiz.
 */

function initSidebar() {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');

    if (!toggle || !sidebar || !overlay) {
        return;
    }

    const setOpen = (open) => {
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => {
        setOpen(sidebar.classList.contains('-translate-x-full'));
    });

    overlay.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
}

function initUserMenu() {
    const trigger = document.querySelector('[data-user-menu-trigger]');
    const menu = document.querySelector('[data-user-menu]');

    if (!trigger || !menu) {
        return;
    }

    trigger.addEventListener('click', (event) => {
        event.stopPropagation();
        menu.classList.toggle('hidden');
        trigger.setAttribute('aria-expanded', String(!menu.classList.contains('hidden')));
    });

    document.addEventListener('click', () => {
        menu.classList.add('hidden');
        trigger.setAttribute('aria-expanded', 'false');
    });
}

function initConfirmActions() {
    document.querySelectorAll('[data-confirm]').forEach((element) => {
        const handler = (event) => {
            if (!window.confirm(element.dataset.confirm)) {
                event.preventDefault();
            }
        };

        element.addEventListener('submit', handler);

        if (element.matches('button, a')) {
            element.addEventListener('click', handler);
        }
    });
}

function initCheckAll() {
    document.querySelectorAll('[data-check-all]').forEach((master) => {
        master.addEventListener('change', () => {
            const table = master.closest('table');
            const sample = table?.querySelector('input[name="product_ids[]"]');
            const formId = sample?.getAttribute('form');
            const boxes = formId
                ? document.querySelectorAll(`input[form="${formId}"][name="product_ids[]"]`)
                : table?.querySelectorAll('tbody input[type="checkbox"]');

            boxes?.forEach((box) => {
                box.checked = master.checked;
            });
        });
    });
}

function initPermissionGroupToggles() {
    document.querySelectorAll('[data-toggle-group]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const group = document.querySelector(`[data-permission-group="${toggle.dataset.toggleGroup}"]`);

            group?.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
                checkbox.checked = toggle.checked;
            });
        });
    });
}

/**
 * Gorsel secici. Medya listesini JSON okur ve secilen gorselleri forma
 * gizli alan olarak ekler; ayri bir yukleme adimi gerekmez.
 */
function initMediaPickers() {
    const pickers = document.querySelectorAll('[data-media-picker]');

    if (pickers.length === 0) {
        return;
    }

    const dialog = createMediaDialog();
    let activePicker = null;

    const renderSelection = (picker) => {
        const empty = picker.querySelector('[data-media-empty]');

        if (empty) {
            empty.disabled = picker.querySelectorAll('[data-media-item]').length > 0;
        }
    };

    const addSelection = (picker, item) => {
        const multiple = picker.dataset.multiple === '1';
        const container = picker.querySelector('[data-media-selection]');
        const field = multiple ? `${picker.dataset.field}[]` : picker.dataset.field;

        if (container.querySelector(`[data-media-item="${item.id}"]`)) {
            return;
        }

        if (!multiple) {
            container.replaceChildren();
        }

        const figure = document.createElement('figure');
        figure.dataset.mediaItem = item.id;
        figure.className = 'relative h-24 w-24 overflow-hidden rounded-lg border border-ink-200 bg-ink-50';
        figure.innerHTML = `
            <img src="${item.url}" alt="" class="h-full w-full object-cover">
            <input type="hidden" name="${field}" value="${item.id}">
            <button type="button" data-media-remove aria-label="Görseli kaldır"
                    class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-xs text-red-600 shadow-xs">×</button>`;

        container.append(figure);
        renderSelection(picker);
    };

    pickers.forEach((picker) => {
        picker.addEventListener('click', (event) => {
            if (event.target.closest('[data-media-open]')) {
                activePicker = picker;
                openMediaDialog(dialog);
            }

            if (event.target.closest('[data-media-remove]')) {
                event.target.closest('[data-media-item]').remove();
                renderSelection(picker);
            }
        });
    });

    dialog.addEventListener('media:selected', (event) => {
        if (activePicker) {
            addSelection(activePicker, event.detail);

            if (activePicker.dataset.multiple !== '1') {
                dialog.close();
            }
        }
    });
}

function createMediaDialog() {
    const dialog = document.createElement('dialog');
    dialog.className = 'w-full max-w-4xl rounded-xl p-0 backdrop:bg-ink-900/50';
    dialog.innerHTML = `
        <div class="flex items-center gap-3 border-b border-ink-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Medya kütüphanesi</h2>
            <input type="search" data-media-search placeholder="Ara" class="kg-field ml-auto max-w-xs">
            <button type="button" data-media-close class="kg-btn-secondary px-3 py-1.5 text-xs">Kapat</button>
        </div>
        <div data-media-grid class="grid max-h-[60vh] grid-cols-3 gap-3 overflow-y-auto p-5 sm:grid-cols-5"></div>
        <div class="border-t border-ink-200 px-5 py-3 text-right">
            <button type="button" data-media-more class="kg-btn-secondary hidden px-3 py-1.5 text-xs">Daha fazla</button>
        </div>`;

    document.body.append(dialog);

    dialog.querySelector('[data-media-close]').addEventListener('click', () => dialog.close());

    const search = dialog.querySelector('[data-media-search]');
    let debounce;

    search.addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => loadMedia(dialog, 1), 250);
    });

    dialog.querySelector('[data-media-more]').addEventListener('click', () => {
        loadMedia(dialog, Number(dialog.dataset.nextPage || 2), true);
    });

    dialog.querySelector('[data-media-grid]').addEventListener('click', (event) => {
        const button = event.target.closest('[data-media-choose]');

        if (button) {
            dialog.dispatchEvent(new CustomEvent('media:selected', { detail: JSON.parse(button.dataset.mediaChoose) }));
        }
    });

    return dialog;
}

function openMediaDialog(dialog) {
    dialog.showModal();

    if (!dialog.dataset.loaded) {
        loadMedia(dialog, 1);
    }
}

async function loadMedia(dialog, page, append = false) {
    const grid = dialog.querySelector('[data-media-grid]');
    const term = dialog.querySelector('[data-media-search]').value;
    const url = `${window.kosarMediaUrl}?picker=1&page=${page}&q=${encodeURIComponent(term)}`;

    const response = await fetch(url, { headers: { Accept: 'application/json' } });

    if (!response.ok) {
        grid.innerHTML = '<p class="col-span-full text-sm text-red-600">Medya listesi yüklenemedi.</p>';

        return;
    }

    const data = await response.json();

    if (!append) {
        grid.replaceChildren();
    }

    data.items.forEach((item) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.mediaChoose = JSON.stringify(item);
        button.title = item.filename;
        button.className =
            'aspect-square overflow-hidden rounded-lg border border-ink-200 bg-ink-50 hover:ring-2 hover:ring-brand-500';
        button.innerHTML = `<img src="${item.url}" alt="" loading="lazy" class="h-full w-full object-cover">`;
        grid.append(button);
    });

    if (data.items.length === 0 && !append) {
        grid.innerHTML = '<p class="col-span-full py-8 text-center text-sm text-ink-500">Medya bulunamadı.</p>';
    }

    dialog.dataset.loaded = '1';
    dialog.dataset.nextPage = data.next_page;
    dialog.querySelector('[data-media-more]').classList.toggle('hidden', !data.has_more);
}

/**
 * Tekrarlanan form satirlari (urun ozellikleri, SSS, menu ogeleri).
 */
function initRepeaters() {
    document.querySelectorAll('[data-repeater]').forEach((repeater) => {
        const list = repeater.querySelector('[data-repeater-list]');
        const template = repeater.querySelector('template');

        repeater.querySelector('[data-repeater-add]')?.addEventListener('click', () => {
            const index = Number(repeater.dataset.nextIndex || list.children.length);
            const markup = template.innerHTML.replaceAll('__INDEX__', String(index));
            const wrapper = document.createElement('div');

            wrapper.innerHTML = markup.trim();
            list.append(wrapper.firstElementChild);
            repeater.dataset.nextIndex = String(index + 1);
        });

        list.addEventListener('click', (event) => {
            if (event.target.closest('[data-repeater-remove]')) {
                event.target.closest('[data-repeater-row]').remove();
            }
        });
    });
}

function initBulkProductPreview() {
    const form = document.querySelector('[data-bulk-form]');
    const button = document.querySelector('[data-bulk-preview]');
    const output = document.querySelector('[data-bulk-count]');
    const previewUrl = form?.getAttribute('data-preview-url');

    if (! form || ! button || ! output || ! previewUrl) {
        return;
    }

    button.addEventListener('click', async () => {
        output.textContent = 'Sayılıyor…';

        const body = new FormData(form);
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });
            const data = await response.json();
            output.textContent = `${data.count ?? 0} ürün eşleşiyor.`;
        } catch (error) {
            output.textContent = 'Sayım başarısız.';
        }
    });
}

function initSettingsTabs() {
    const tabs = [...document.querySelectorAll('[data-settings-tab]')];
    const panels = [...document.querySelectorAll('[data-settings-panel]')];

    if (tabs.length === 0) {
        return;
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const id = tab.getAttribute('data-settings-tab');

            tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
            panels.forEach((panel) => {
                panel.toggleAttribute('hidden', panel.getAttribute('data-settings-panel') !== id);
            });
        });
    });
}

function initOrderCreate() {
    const form = document.querySelector('[data-order-create]');
    const lines = form?.querySelector('[data-order-lines]');
    const template = document.getElementById('order-line-template');
    const addButton = form?.querySelector('[data-add-line]');

    if (! form || ! lines || ! template || ! addButton) {
        return;
    }

    const bindLine = (line) => {
        const select = line.querySelector('[data-product-select]');
        const price = line.querySelector('[data-unit-price]');
        const remove = line.querySelector('[data-remove-line]');

        select?.addEventListener('change', () => {
            const option = select.selectedOptions[0];
            const nextPrice = option?.getAttribute('data-price');

            if (price && nextPrice && (! price.value || Number(price.value) === 0)) {
                price.value = nextPrice;
            }
        });

        remove?.addEventListener('click', () => {
            if (lines.querySelectorAll('[data-order-line]').length > 1) {
                line.remove();
            }
        });
    };

    lines.querySelectorAll('[data-order-line]').forEach(bindLine);

    addButton.addEventListener('click', () => {
        const index = lines.querySelectorAll('[data-order-line]').length;
        const html = template.innerHTML.replaceAll('__INDEX__', String(index));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const line = wrapper.firstElementChild;

        if (line) {
            lines.appendChild(line);
            bindLine(line);
        }
    });
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function collectAiContext(form) {
    const context = {};
    const name = form.querySelector('[name="name"], [name="title"]');
    const shortDescription = form.querySelector('[name="short_description"], [name="excerpt"]');
    const description = form.querySelector('[name="description"], [name="content"]');
    const brand = form.querySelector('[name="brand_id"]');

    if (name?.value) context.name = name.value;
    if (name?.value) context.title = name.value;
    if (shortDescription?.value) context.short_description = shortDescription.value;
    if (description?.value) context.description = description.value;
    if (brand?.value) context.brand_id = brand.value;

    return context;
}

function initAiAssist() {
    document.querySelectorAll('[data-ai-form]').forEach((form) => {
        const type = form.getAttribute('data-ai-type') || 'product';
        const entity = form.getAttribute('data-ai-entity') || 'products';
        const excludeId = form.getAttribute('data-ai-id') || null;

        form.querySelector('[data-ai-slug]')?.addEventListener('click', async () => {
            const text = form.querySelector('[name="name"], [name="title"]')?.value || '';
            if (!text) {
                window.alert('Önce ad / başlık girin.');
                return;
            }

            const response = await fetch(window.kosarAi?.slug || '/yonetim/ai/slug', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ text, entity, exclude_id: excludeId ? Number(excludeId) : null }),
            });
            const data = await response.json();
            if (!response.ok) {
                window.alert(data.message || 'Slug üretilemedi.');
                return;
            }
            const slugInput = form.querySelector('[name="slug"]');
            if (slugInput) slugInput.value = data.slug;
        });

        const fillMeta = async (useAi) => {
            const response = await fetch(window.kosarAi?.meta || '/yonetim/ai/meta', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    type,
                    use_ai: useAi,
                    context: collectAiContext(form),
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                window.alert(data.message || 'Meta önerisi alınamadı.');
                return;
            }
            const title = form.querySelector('[name="seo[title]"]');
            const description = form.querySelector('[name="seo[description]"]');
            if (title && data.meta_title) title.value = data.meta_title;
            if (description && data.meta_description) description.value = data.meta_description;
        };

        form.querySelector('[data-ai-meta]')?.addEventListener('click', () => fillMeta(false));
        form.querySelector('[data-ai-meta-ai]')?.addEventListener('click', () => fillMeta(true));

        form.querySelectorAll('[data-ai-generate]').forEach((button) => {
            button.addEventListener('click', async () => {
                const field = button.getAttribute('data-ai-generate');
                const response = await fetch(window.kosarAi?.generate || '/yonetim/ai/generate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        type,
                        field,
                        context: collectAiContext(form),
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    window.alert(data.message || 'İçerik üretilemedi.');
                    return;
                }
                const target = form.querySelector(`[name="${field}"]`);
                if (target) target.value = data.content || '';
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initUserMenu();
    initConfirmActions();
    initCheckAll();
    initPermissionGroupToggles();
    initMediaPickers();
    initRepeaters();
    initBulkProductPreview();
    initSettingsTabs();
    initOrderCreate();
    initAiAssist();
});
