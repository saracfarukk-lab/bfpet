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

function initBulkOrders() {
    document.querySelectorAll('[data-bulk-orders]').forEach((form) => {
        const actionSelect = form.querySelector('[data-bulk-action]');
        const statusSelect = form.querySelector('[data-bulk-status]');

        const syncStatusVisibility = () => {
            if (!statusSelect || !actionSelect) {
                return;
            }

            const isStatus = actionSelect.value === 'status';
            statusSelect.disabled = !isStatus;
            statusSelect.classList.toggle('opacity-50', !isStatus);
        };

        actionSelect?.addEventListener('change', syncStatusVisibility);
        syncStatusVisibility();
        bindBulkSelection(form);

        form.addEventListener('submit', (event) => {
            const checked = form.querySelectorAll('tbody input[name="orders[]"]:checked');
            if (checked.length === 0) {
                event.preventDefault();
                window.alert('En az bir sipariş seçin.');
                return;
            }

            const action = actionSelect?.value;
            if (action === 'delete') {
                if (!window.confirm(`Seçili ${checked.length} sipariş silinsin mi?`)) {
                    event.preventDefault();
                }
                return;
            }

            if (action === 'status' && !statusSelect?.value) {
                event.preventDefault();
                window.alert('Uygulanacak durumu seçin.');
            }
        });
    });
}

function bindBulkSelection(root) {
    const sync = () => {
        const boxes = root.querySelectorAll('tbody input[type="checkbox"]:not([data-check-all])');
        const checked = root.querySelectorAll('tbody input[type="checkbox"]:not([data-check-all]):checked');
        const count = checked.length;

        root.querySelectorAll('[data-bulk-selected]').forEach((el) => {
            el.textContent = `${count} seçili`;
        });

        root.querySelectorAll('[data-bulk-bar]').forEach((bar) => {
            bar.classList.toggle('is-active', count > 0);
        });

        const master = root.querySelector('[data-check-all]');
        if (master && boxes.length > 0) {
            master.checked = count === boxes.length;
            master.indeterminate = count > 0 && count < boxes.length;
        }
    };

    root.addEventListener('change', (event) => {
        if (event.target.matches('tbody input[type="checkbox"], [data-check-all]')) {
            sync();
        }
    });

    sync();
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

            const bulkRoot = master.closest('[data-bulk-orders], [data-bulk-root]') || table?.closest('form');
            bulkRoot?.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    document.querySelectorAll('[data-bulk-root]').forEach((root) => {
        bindBulkSelection(root);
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
 * Gorsel secici. Medya listesini JSON okur; valueMode=url ayarlarda path kaydeder.
 * Dialog icinden bilgisayardan yukleme de desteklenir.
 */
function initMediaPickers() {
    const pickers = document.querySelectorAll('[data-media-picker]');

    if (pickers.length === 0 || ! window.kosarMediaUrl) {
        return;
    }

    const dialog = createMediaDialog();
    let activePicker = null;

    const renderSelection = (picker) => {
        const empty = picker.querySelector('[data-media-empty]');

        if (empty) {
            empty.disabled = picker.querySelectorAll('[data-media-item]').length > 0;
        }

        const openBtn = picker.querySelector('[data-media-open]');

        if (openBtn && picker.dataset.valueMode === 'url') {
            const has = picker.querySelectorAll('[data-media-item]').length > 0;
            openBtn.textContent = has ? 'Değiştir' : 'Görsel seç / yükle';
        }
    };

    const addSelection = (picker, item) => {
        const multiple = picker.dataset.multiple === '1';
        const valueMode = picker.dataset.valueMode || 'id';
        const container = picker.querySelector('[data-media-selection]');
        const field = multiple ? `${picker.dataset.field}[]` : picker.dataset.field;
        const value = valueMode === 'url' ? item.url : String(item.id);
        const itemKey = valueMode === 'url' ? 'url' : String(item.id);

        if (container.querySelector(`[data-media-item="${CSS.escape(itemKey)}"]`)) {
            return;
        }

        if (! multiple) {
            container.replaceChildren();
        }

        const figure = document.createElement('figure');
        figure.dataset.mediaItem = itemKey;
        figure.className = 'relative h-24 w-24 overflow-hidden rounded-lg border border-ink-200 bg-ink-50';
        const objectFit = valueMode === 'url' ? 'object-contain' : 'object-cover';
        const safeValue = String(value).replaceAll('&', '&amp;').replaceAll('"', '&quot;');
        figure.innerHTML = `
            <img src="${item.url}" alt="" class="h-full w-full ${objectFit}">
            <input type="hidden" name="${field}" value="${safeValue}">
            <button type="button" data-media-remove aria-label="Görseli kaldır"
                    class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-xs text-red-600 shadow-xs">×</button>`;

        container.append(figure);
        renderSelection(picker);
        picker.dispatchEvent(new Event('change', { bubbles: true }));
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
                picker.dispatchEvent(new Event('change', { bubbles: true }));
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
    dialog.className = 'admin-modal admin-modal--lg';
    const canUpload = Boolean(window.kosarMediaUploadUrl);
    dialog.innerHTML = `
        <div class="admin-modal__header">
            <h2 class="admin-modal__title">Medya kütüphanesi</h2>
            <input type="search" data-media-search placeholder="Ara" class="kg-field max-w-xs">
            ${canUpload ? `
            <label class="kg-btn-secondary cursor-pointer px-3 text-xs">
                Bilgisayardan yükle
                <input type="file" data-media-upload multiple accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml,image/avif,image/x-icon,.ico" class="sr-only">
            </label>` : ''}
            <button type="button" data-media-close class="kg-btn-ghost admin-modal__close px-3 text-xs" aria-label="Kapat">Kapat</button>
        </div>
        <p data-media-upload-status class="hidden border-b border-ink-100 px-5 py-2 text-xs text-ink-500"></p>
        <div class="admin-modal__body !p-0">
            <div data-media-grid class="grid grid-cols-3 gap-3 p-5 sm:grid-cols-5"></div>
        </div>
        <div class="admin-modal__footer">
            <button type="button" data-media-more class="kg-btn-secondary hidden px-3 text-xs">Daha fazla</button>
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

    const uploadInput = dialog.querySelector('[data-media-upload]');

    if (uploadInput) {
        uploadInput.addEventListener('change', async () => {
            const files = Array.from(uploadInput.files || []);
            uploadInput.value = '';

            if (files.length === 0) {
                return;
            }

            await uploadMediaFiles(dialog, files);
        });
    }

    return dialog;
}

async function uploadMediaFiles(dialog, files) {
    const status = dialog.querySelector('[data-media-upload-status]');

    if (status) {
        status.classList.remove('hidden', 'text-red-600');
        status.textContent = `${files.length} dosya yükleniyor…`;
    }

    const body = new FormData();
    files.forEach((file) => body.append('files[]', file));

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
        const response = await fetch(window.kosarMediaUploadUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': token || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        });

        const data = await response.json().catch(() => ({}));

        if (! response.ok) {
            const message = data.message
                || (data.errors && Object.values(data.errors).flat().join(' '))
                || 'Yükleme başarısız.';
            throw new Error(message);
        }

        if (status) {
            status.textContent = `${(data.items || []).length} dosya yüklendi — seçmek için tıklayın.`;
        }

        dialog.dataset.loaded = '';
        await loadMedia(dialog, 1);

        if (Array.isArray(data.items) && data.items.length === 1) {
            dialog.dispatchEvent(new CustomEvent('media:selected', { detail: data.items[0] }));
        }
    } catch (error) {
        if (status) {
            status.textContent = error instanceof Error ? error.message : 'Yükleme başarısız.';
            status.classList.add('text-red-600');
        }
    }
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
            form.dispatchEvent(new Event('input', { bubbles: true }));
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
                form.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });
}

function initProductSeoScore() {
    const form = document.querySelector('[data-product-seo-form]');
    const panel = document.querySelector('[data-product-seo-score]');
    if (!form || !panel) {
        return;
    }

    const val = (name) => {
        const nodes = form.querySelectorAll(`[name="${name}"]`);
        for (const node of nodes) {
            if (node.disabled) continue;
            const v = (node.value || '').trim();
            if (v !== '') return v;
        }
        return '';
    };
    const checkedCategories = () =>
        Array.from(form.querySelectorAll('input[name="categories[]"]:checked')).map((el) => el.value);

    const containsCi = (haystack, needle) => {
        if (!needle) return false;
        return haystack.toLocaleLowerCase('tr-TR').includes(needle.toLocaleLowerCase('tr-TR'));
    };

    const wordCount = (html) => {
        const text = (html || '')
            .replace(/<[^>]+>/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (!text) return 0;
        return text.split(/\s+/).length;
    };

    const analyze = () => {
        const name = val('name');
        const seoTitle = val('seo[title]');
        const title = seoTitle || name;
        const description = val('seo[description]');
        const focus = val('seo[focus_keyword]');
        const short = val('short_description');
        const body = val('description');
        const sku = val('sku');
        const barcode = val('barcode');
        const featured = Boolean(val('featured_media_id'));
        const ogImage = Boolean(val('seo[og_image_media_id]'));
        const hasCategory = checkedCategories().length > 0;
        const indexableEl = form.querySelector('input[name="seo[is_indexable]"][type="checkbox"]');
        const indexable = indexableEl ? indexableEl.checked : true;

        const titleLen = [...title].length;
        const descLen = [...description].length;
        const bodyWords = wordCount(body);
        const titleLower = title.toLocaleLowerCase('tr-TR');
        const descLower = `${description} ${short}`.toLocaleLowerCase('tr-TR');

        const checks = [
            {
                id: 'title',
                label: 'Meta / ürün başlığı',
                ok: title !== '' && titleLen >= 20 && titleLen <= 70,
                weight: 12,
                hint:
                    title === ''
                        ? 'Başlık girin'
                        : titleLen < 20
                          ? 'Başlık çok kısa (20–70 karakter)'
                          : titleLen > 70
                            ? 'Başlık uzun (≤70 önerilir)'
                            : 'Tamam',
            },
            {
                id: 'description',
                label: 'Meta açıklama',
                ok: description !== '' && descLen >= 70 && descLen <= 165,
                weight: 15,
                hint:
                    description === ''
                        ? 'Meta açıklama eksik'
                        : descLen < 70
                          ? 'Açıklama kısa (70–165 karakter)'
                          : descLen > 165
                            ? 'Açıklama uzun'
                            : 'Tamam',
            },
            {
                id: 'focus',
                label: 'Odak anahtar kelime',
                ok: focus !== '',
                weight: 10,
                hint: focus === '' ? 'Odak kelime ekleyin' : 'Tamam',
            },
            {
                id: 'focus_title',
                label: 'Anahtar kelime başlıkta',
                ok: focus !== '' && containsCi(titleLower, focus),
                weight: 8,
                hint:
                    focus === ''
                        ? 'Önce odak kelime'
                        : containsCi(titleLower, focus)
                          ? 'Tamam'
                          : 'Odak kelimeyi başlığa ekleyin',
            },
            {
                id: 'focus_desc',
                label: 'Anahtar kelime açıklamada',
                ok: focus !== '' && containsCi(descLower, focus),
                weight: 8,
                hint:
                    focus === ''
                        ? 'Önce odak kelime'
                        : containsCi(descLower, focus)
                          ? 'Tamam'
                          : 'Odak kelimeyi açıklamaya ekleyin',
            },
            {
                id: 'image',
                label: 'Ürün / paylaşım görseli',
                ok: featured || ogImage,
                weight: 12,
                hint: featured || ogImage ? 'Tamam' : 'Öne çıkan veya OG görseli ekleyin',
            },
            {
                id: 'short',
                label: 'Kısa açıklama',
                ok: [...short].length >= 40,
                weight: 8,
                hint: [...short].length >= 40 ? 'Tamam' : 'Kısa açıklama zayıf / eksik',
            },
            {
                id: 'content',
                label: 'Ürün içeriği',
                ok: bodyWords >= 80,
                weight: 12,
                hint: bodyWords >= 80 ? 'Tamam' : `İçerik kısa (~${bodyWords}/80 kelime)`,
            },
            {
                id: 'category',
                label: 'Kategori',
                ok: hasCategory,
                weight: 8,
                hint: hasCategory ? 'Tamam' : 'En az bir kategori seçin',
            },
            {
                id: 'sku',
                label: 'SKU',
                ok: sku !== '',
                weight: 4,
                hint: sku !== '' ? 'Tamam' : 'SKU önerilir',
            },
            {
                id: 'barcode',
                label: 'Barkod (GTIN)',
                ok: barcode !== '',
                weight: 3,
                hint: barcode !== '' ? 'Tamam' : 'Barkod Merchant için faydalı',
            },
        ];

        if (!indexable) {
            checks.push({
                id: 'indexable',
                label: 'İndekslenebilir',
                ok: false,
                weight: 0,
                hint: 'noindex açık — arama dışı',
            });
        }

        let earned = 0;
        let max = 0;
        checks.forEach((check) => {
            max += check.weight;
            if (check.ok) earned += check.weight;
        });
        const score = max > 0 ? Math.round((earned / max) * 100) : 0;
        const tone = score >= 85 ? 'ok' : score >= 60 ? 'warn' : 'bad';
        const grade = score >= 85 ? 'İyi' : score >= 60 ? 'Orta' : 'Zayıf';

        return { score, tone, grade, checks };
    };

    const render = () => {
        const data = analyze();
        const ring = panel.querySelector('[data-seo-score-ring]');
        const valueEl = panel.querySelector('[data-seo-score-value]');
        const gradeEl = panel.querySelector('[data-seo-score-grade]');
        const list = panel.querySelector('[data-seo-score-list]');
        const badge = form.querySelector('[data-seo-score-badge]');

        if (valueEl) valueEl.textContent = String(data.score);
        if (gradeEl) gradeEl.textContent = data.grade;
        if (ring) {
            ring.classList.remove('admin-seo-score__ring--ok', 'admin-seo-score__ring--warn', 'admin-seo-score__ring--bad');
            ring.classList.add(`admin-seo-score__ring--${data.tone}`);
        }
        if (badge) {
            badge.textContent = `SEO ${data.score}/100 · ${data.grade}`;
            badge.className = `kg-badge ${
                data.tone === 'ok'
                    ? 'bg-emerald-100 text-emerald-800'
                    : data.tone === 'warn'
                      ? 'bg-amber-100 text-amber-800'
                      : 'bg-red-100 text-red-700'
            }`;
        }
        if (list) {
            list.innerHTML = data.checks
                .map(
                    (check) => `
                <li class="admin-seo-check ${check.ok ? 'is-ok' : 'is-miss'}" data-seo-check="${check.id}">
                    <span class="admin-seo-check__mark" aria-hidden="true">${check.ok ? '✓' : '!'}</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-medium text-ink-800">${check.label}</span>
                        <span class="block text-xs text-ink-500" data-seo-check-hint>${check.hint}</span>
                    </span>
                </li>`,
                )
                .join('');
        }
    };

    let timer = null;
    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(render, 120);
    };

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    render();
}

function initNavGroups() {
    const storageKey = 'kg-admin-nav-collapsed';
    const groups = document.querySelectorAll('[data-nav-group]');

    if (!groups.length) {
        return;
    }

    let collapsed = {};
    try {
        collapsed = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
    } catch {
        collapsed = {};
    }

    const setCollapsed = (group, isCollapsed) => {
        const toggle = group.querySelector('[data-nav-group-toggle]');
        group.classList.toggle('is-collapsed', isCollapsed);
        if (toggle) {
            toggle.setAttribute('aria-expanded', String(!isCollapsed));
        }
    };

    groups.forEach((group) => {
        const id = group.getAttribute('data-nav-group-id');
        const forceOpen = group.getAttribute('data-nav-force-open') === '1';
        const toggle = group.querySelector('[data-nav-group-toggle]');

        if (!id || !toggle) {
            return;
        }

        const startCollapsed = forceOpen ? false : Boolean(collapsed[id]);
        setCollapsed(group, startCollapsed);

        toggle.addEventListener('click', () => {
            const next = !group.classList.contains('is-collapsed');
            setCollapsed(group, next);
            try {
                const current = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
                if (next) {
                    current[id] = true;
                } else {
                    delete current[id];
                }
                localStorage.setItem(storageKey, JSON.stringify(current));
            } catch {
                // ignore storage errors
            }
        });
    });
}

function initAdminSearch() {
    const dialog = document.querySelector('[data-admin-search]');
    const openBtn = document.querySelector('[data-admin-search-open]');
    const input = document.querySelector('[data-admin-search-input]');
    const results = document.querySelector('[data-admin-search-results]');
    const url = window.kosarAdminSearchUrl;

    if (!dialog || !openBtn || !input || !results || !url) {
        return;
    }

    let timer = null;
    let activeIndex = -1;
    let links = [];

    const open = () => {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        input.value = '';
        results.innerHTML = '<p class="admin-search-dialog__hint">En az 2 karakter yazın. Ctrl+K ile açılır.</p>';
        activeIndex = -1;
        links = [];
        requestAnimationFrame(() => input.focus());
    };

    const close = () => {
        if (dialog.open) {
            dialog.close();
        }
    };

    const render = (groups) => {
        if (!groups.length) {
            results.innerHTML = '<p class="admin-search-dialog__empty">Sonuç bulunamadı.</p>';
            links = [];
            activeIndex = -1;
            return;
        }

        results.innerHTML = groups.map((group) => `
            <div class="admin-search-group">
                <div class="admin-search-group__label">${escapeHtml(group.label)}</div>
                ${group.items.map((item) => `
                    <a href="${escapeAttr(item.url)}" class="admin-search-item" role="option">
                        <div class="admin-search-item__title">${escapeHtml(item.title)}</div>
                        <div class="admin-search-item__sub">${escapeHtml(item.subtitle || '')}</div>
                    </a>
                `).join('')}
            </div>
        `).join('');

        links = Array.from(results.querySelectorAll('.admin-search-item'));
        activeIndex = links.length ? 0 : -1;
        updateActive();
    };

    const updateActive = () => {
        links.forEach((el, i) => el.classList.toggle('is-active', i === activeIndex));
        if (activeIndex >= 0 && links[activeIndex]) {
            links[activeIndex].scrollIntoView({ block: 'nearest' });
        }
    };

    const runSearch = async (q) => {
        if (q.trim().length < 2) {
            results.innerHTML = '<p class="admin-search-dialog__hint">En az 2 karakter yazın. Ctrl+K ile açılır.</p>';
            links = [];
            activeIndex = -1;
            return;
        }

        results.innerHTML = '<p class="admin-search-dialog__hint">Aranıyor…</p>';

        try {
            const response = await fetch(`${url}?q=${encodeURIComponent(q.trim())}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            render(data.groups || []);
        } catch {
            results.innerHTML = '<p class="admin-search-dialog__empty">Arama başarısız.</p>';
        }
    };

    openBtn.addEventListener('click', open);

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (dialog.open) {
                close();
            } else {
                open();
            }
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => runSearch(input.value), 220);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (!links.length) return;
            activeIndex = (activeIndex + 1) % links.length;
            updateActive();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (!links.length) return;
            activeIndex = (activeIndex - 1 + links.length) % links.length;
            updateActive();
        } else if (event.key === 'Enter' && activeIndex >= 0 && links[activeIndex]) {
            event.preventDefault();
            window.location.href = links[activeIndex].href;
        }
    });
}

function initShortcutsHelp() {
    const dialog = document.querySelector('[data-shortcuts-dialog]');
    const openBtn = document.querySelector('[data-shortcuts-open]');

    if (! dialog || ! openBtn) {
        return;
    }

    const open = () => {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    };

    openBtn.addEventListener('click', open);

    document.addEventListener('keydown', (event) => {
        if (event.key !== '?' && !(event.shiftKey && event.key === '/')) {
            return;
        }

        const tag = (event.target instanceof HTMLElement ? event.target.tagName : '').toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || event.target?.isContentEditable) {
            return;
        }

        event.preventDefault();
        if (dialog.open) {
            dialog.close();
        } else {
            open();
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}

function initToastCenter() {
    const host = document.querySelector('[data-toast-host]');

    if (! host) {
        return;
    }

    const show = ({ type = 'ok', message = '', timeout = 4500 } = {}) => {
        const text = String(message || '').trim();
        if (! text) {
            return;
        }

        const toast = document.createElement('div');
        toast.className = `admin-toast admin-toast--${type === 'err' || type === 'error' ? 'err' : (type === 'warn' ? 'warn' : 'ok')}`;
        toast.setAttribute('role', type === 'err' || type === 'error' ? 'alert' : 'status');

        const body = document.createElement('div');
        body.className = 'admin-toast__body';
        body.textContent = text;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'admin-toast__close';
        close.setAttribute('aria-label', 'Kapat');
        close.textContent = '×';

        const remove = () => {
            toast.remove();
        };

        close.addEventListener('click', remove);
        toast.append(body, close);
        host.append(toast);

        if (timeout > 0) {
            window.setTimeout(remove, timeout);
        }
    };

    window.kosarToast = { show };

    document.querySelectorAll('[data-toast-source]').forEach((el) => {
        const message = el.textContent?.trim();
        if (! message) {
            return;
        }
        show({ type: el.dataset.toastSource || 'ok', message });
    });
}

function escapeAttr(value) {
    return escapeHtml(value).replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initUserMenu();
    initConfirmActions();
    initBulkOrders();
    initCheckAll();
    initPermissionGroupToggles();
    initMediaPickers();
    initRepeaters();
    initBulkProductPreview();
    initSettingsTabs();
    initOrderCreate();
    initAiAssist();
    initProductSeoScore();
    initAdminSearch();
    initNavGroups();
    initToastCenter();
    initShortcutsHelp();
});
