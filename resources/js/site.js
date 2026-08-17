/**
 * Vitrin etkilesimleri: mobil menu, arama paneli, urun galeri.
 */

function togglePanel(name, open) {
    const panel = document.querySelector(`[data-panel="${name}"]`);
    const overlay = document.querySelector('[data-panel-overlay]');

    if (!panel) {
        return;
    }

    const shouldOpen = open ?? panel.hasAttribute('hidden');

    document.querySelectorAll('[data-panel]').forEach((el) => {
        if (el !== panel) {
            el.setAttribute('hidden', '');
        }
    });

    if (shouldOpen) {
        panel.removeAttribute('hidden');
        overlay?.removeAttribute('hidden');
        document.body.classList.add('overflow-hidden');

        const focusable = panel.querySelector('input[type="search"], input:not([type="hidden"]), textarea, button, a');
        focusable?.focus();
    } else {
        panel.setAttribute('hidden', '');
        overlay?.setAttribute('hidden', '');
        document.body.classList.remove('overflow-hidden');
    }
}

function initPanels() {
    const overlay = document.querySelector('[data-panel-overlay]');

    document.querySelectorAll('[data-panel-open]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            togglePanel(button.getAttribute('data-panel-open'), true);
        });
    });

    document.querySelectorAll('[data-panel-close]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            togglePanel(button.getAttribute('data-panel-close') || button.closest('[data-panel]')?.getAttribute('data-panel'), false);
        });
    });

    overlay?.addEventListener('click', () => {
        document.querySelectorAll('[data-panel]').forEach((panel) => panel.setAttribute('hidden', ''));
        overlay.setAttribute('hidden', '');
        document.body.classList.remove('overflow-hidden');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (! document.querySelector('[data-lightbox]:not([hidden])')) {
            overlay?.click();
        }
    });
}

function initAnnouncement() {
    const root = document.querySelector('[data-announcement]');
    const items = [...document.querySelectorAll('[data-announcement-item]')];

    if (! root || items.length < 2) {
        return;
    }

    let index = 0;
    let timer = null;

    const show = (nextIndex) => {
        items[index].setAttribute('hidden', '');
        index = (nextIndex + items.length) % items.length;
        items[index].removeAttribute('hidden');
    };

    const start = () => {
        timer = window.setInterval(() => show(index + 1), 5000);
    };

    const restart = () => {
        if (timer) {
            window.clearInterval(timer);
        }
        start();
    };

    root.querySelector('[data-announcement-prev]')?.addEventListener('click', () => {
        show(index - 1);
        restart();
    });

    root.querySelector('[data-announcement-next]')?.addEventListener('click', () => {
        show(index + 1);
        restart();
    });

    start();
}

function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach((root) => {
        const buttons = [...root.querySelectorAll('[data-tab]')];
        const panels = [...root.querySelectorAll('[data-tab-panel]')];

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const name = button.getAttribute('data-tab');

                buttons.forEach((el) => {
                    const active = el === button;
                    el.classList.toggle('is-active', active);
                    el.classList.toggle('border-gray-950', active);
                    el.classList.toggle('text-gray-950', active);
                    el.classList.toggle('border-transparent', ! active);
                    el.classList.toggle('text-gray-500', ! active);
                    el.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                panels.forEach((panel) => {
                    panel.toggleAttribute('hidden', panel.getAttribute('data-tab-panel') !== name);
                });
            });
        });
    });
}

function initGallery() {
    const root = document.querySelector('[data-product-gallery]');

    if (! root) {
        return;
    }

    const stageImage = root.querySelector('[data-gallery-stage-image]');
    const thumbs = [...root.querySelectorAll('[data-gallery-thumb]')];
    const lightbox = document.querySelector('[data-lightbox]');
    const lightboxImage = lightbox?.querySelector('[data-lightbox-image]');
    let index = 0;

    const slides = thumbs.map((thumb) => ({
        src: thumb.getAttribute('data-gallery-src') || '',
        srcset: thumb.getAttribute('data-gallery-srcset') || '',
        sizes: thumb.getAttribute('data-gallery-sizes') || '',
        alt: thumb.getAttribute('data-gallery-alt') || '',
    })).filter((slide) => slide.src !== '');

    if (slides.length === 0 && stageImage?.getAttribute('src')) {
        slides.push({
            src: stageImage.getAttribute('src') || '',
            srcset: stageImage.getAttribute('srcset') || '',
            sizes: stageImage.getAttribute('sizes') || '',
            alt: stageImage.getAttribute('alt') || '',
        });
    }

    const paintThumbState = () => {
        thumbs.forEach((thumb, thumbIndex) => {
            const active = thumbIndex === index;
            thumb.classList.toggle('border-gray-900', active);
            thumb.classList.toggle('ring-2', active);
            thumb.classList.toggle('ring-gray-900', active);
            thumb.classList.toggle('border-gray-100', ! active);
        });
    };

    const applySlide = (target, slide) => {
        if (! target || ! slide) {
            return;
        }

        target.removeAttribute('srcset');
        target.removeAttribute('sizes');
        target.src = slide.src;
        target.alt = slide.alt;

        if (slide.srcset) {
            target.setAttribute('srcset', slide.srcset);
        }

        if (slide.sizes) {
            target.setAttribute('sizes', slide.sizes);
        }
    };

    const show = (nextIndex) => {
        if (slides.length === 0) {
            return;
        }

        index = (nextIndex + slides.length) % slides.length;
        applySlide(stageImage, slides[index]);
        paintThumbState();
    };

    const openLightbox = () => {
        if (! lightbox || ! lightboxImage || slides.length === 0) {
            return;
        }

        applySlide(lightboxImage, {
            ...slides[index],
            sizes: '',
            srcset: '',
        });
        lightbox.removeAttribute('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeLightbox = () => {
        lightbox?.setAttribute('hidden', '');
        document.body.classList.remove('overflow-hidden');
    };

    thumbs.forEach((thumb, thumbIndex) => {
        thumb.addEventListener('click', () => {
            show(thumbIndex);
        });
    });

    root.querySelector('[data-gallery-open]')?.addEventListener('click', (event) => {
        event.preventDefault();
        openLightbox();
    });

    lightbox?.querySelector('[data-lightbox-close]')?.addEventListener('click', closeLightbox);
    lightbox?.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => {
        show(index - 1);
        applySlide(lightboxImage, { ...slides[index], sizes: '', srcset: '' });
    });
    lightbox?.querySelector('[data-lightbox-next]')?.addEventListener('click', () => {
        show(index + 1);
        applySlide(lightboxImage, { ...slides[index], sizes: '', srcset: '' });
    });
    lightbox?.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            closeLightbox();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (lightbox?.hasAttribute('hidden')) {
            return;
        }

        if (event.key === 'Escape') {
            closeLightbox();
        }

        if (event.key === 'ArrowLeft') {
            show(index - 1);
            applySlide(lightboxImage, { ...slides[index], sizes: '', srcset: '' });
        }

        if (event.key === 'ArrowRight') {
            show(index + 1);
            applySlide(lightboxImage, { ...slides[index], sizes: '', srcset: '' });
        }
    });
}

function initReveal() {
    document.querySelectorAll('[data-reveal]').forEach((checkbox) => {
        const target = document.getElementById(checkbox.getAttribute('data-reveal') || '');

        if (! target) {
            return;
        }

        const sync = () => {
            const open = checkbox.checked;
            target.toggleAttribute('hidden', ! open);

            // Gizli bölümdeki required alanlar submit'i sessizce engellemesin.
            target.querySelectorAll('input, select, textarea').forEach((el) => {
                if (open) {
                    if (el.dataset.wasDisabled === '1') {
                        el.disabled = false;
                    }
                    delete el.dataset.wasDisabled;
                } else {
                    if (! el.disabled) {
                        el.dataset.wasDisabled = '1';
                    }
                    el.disabled = true;
                }
            });
        };

        checkbox.addEventListener('change', sync);
        sync();
    });
}

function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((root) => {
        const track = root.querySelector('[data-carousel-track]');

        if (! track) {
            return;
        }

        const step = () => Math.max(track.clientWidth * 0.85, 260);

        root.querySelector('[data-carousel-prev]')?.addEventListener('click', () => {
            track.scrollBy({ left: -step(), behavior: 'smooth' });
        });

        root.querySelector('[data-carousel-next]')?.addEventListener('click', () => {
            track.scrollBy({ left: step(), behavior: 'smooth' });
        });
    });
}

function initImageRotators() {
    document.querySelectorAll('[data-image-rotate]').forEach((root) => {
        const slides = [...root.querySelectorAll('[data-image-rotate-slide]')];

        if (slides.length < 2) {
            return;
        }

        let index = 0;

        setInterval(() => {
            slides[index].classList.add('hidden');
            index = (index + 1) % slides.length;
            slides[index].classList.remove('hidden');
        }, 3500);
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy') || '';

            try {
                await navigator.clipboard.writeText(value);
                button.textContent = 'Kopyalandı';
            } catch {
                button.textContent = 'Kopyalanamadı';
            }
        });
    });
}

function loadAnalytics() {
    const config = window.kosarAnalytics;

    if (!config?.gtag || document.getElementById('kosar-gtag')) {
        return;
    }

    const script = document.createElement('script');
    script.id = 'kosar-gtag';
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${config.gtag}`;
    document.head.appendChild(script);

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', config.gtag);

    if (config.ads) {
        window.gtag('config', config.ads);
    }
}

function setAnalyticsConsent(granted) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };
    window.gtag('consent', 'update', {
        analytics_storage: granted ? 'granted' : 'denied',
        ad_storage: granted ? 'granted' : 'denied',
        ad_user_data: granted ? 'granted' : 'denied',
        ad_personalization: granted ? 'granted' : 'denied',
    });

    if (granted) {
        loadAnalytics();
    }
}

function initCookieBanner() {
    const banner = document.querySelector('[data-cookie-banner]');
    const joinchat = document.querySelector('[data-joinchat]');
    const key = 'kosar_cookie_consent';
    const stored = window.localStorage.getItem(key);

    const hide = () => banner?.setAttribute('hidden', '');
    const show = () => banner?.removeAttribute('hidden');
    const syncJoinchat = () => {
        if (! joinchat) {
            return;
        }

        joinchat.classList.toggle('is-deferred', Boolean(banner && ! banner.hasAttribute('hidden')));
    };

    if (stored === 'accepted') {
        hide();
        setAnalyticsConsent(true);
    } else if (stored === 'rejected') {
        hide();
        setAnalyticsConsent(false);
    } else {
        show();
    }

    syncJoinchat();

    document.querySelector('[data-cookie-accept]')?.addEventListener('click', () => {
        window.localStorage.setItem(key, 'accepted');
        setAnalyticsConsent(true);
        hide();
        syncJoinchat();
    });

    document.querySelector('[data-cookie-reject]')?.addEventListener('click', () => {
        window.localStorage.setItem(key, 'rejected');
        setAnalyticsConsent(false);
        hide();
        syncJoinchat();
    });

    document.querySelectorAll('[data-cookie-settings]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            show();
            syncJoinchat();
        });
    });
}

function initQuantity() {
    document.querySelectorAll('[data-qty]').forEach((root) => {
        const input = root.querySelector('.product-qty-input, input[name="quantity"]');
        const minus = root.querySelector('[data-qty-minus]');
        const plus = root.querySelector('[data-qty-plus]');

        if (! input) {
            return;
        }

        const min = Number(input.getAttribute('min') || 1);
        const max = Number(input.getAttribute('max') || 99);
        const autosubmit = root.hasAttribute('data-qty-autosubmit');
        const form = autosubmit ? root.closest('form') : null;

        const setValue = (value) => {
            const next = Math.min(max, Math.max(min, value));
            const prev = Number(input.value || min);

            if (next === prev) {
                return;
            }

            input.value = String(next);

            if (form) {
                form.requestSubmit();
            }
        };

        minus?.addEventListener('click', () => {
            setValue(Number(input.value || min) - 1);
        });

        plus?.addEventListener('click', () => {
            setValue(Number(input.value || min) + 1);
        });

        input.addEventListener('change', () => {
            setValue(Number(input.value || min));
        });
    });
}

function initJoinchat() {
    const root = document.querySelector('[data-joinchat]');

    if (! root) {
        return;
    }

    const toggle = root.querySelector('[data-joinchat-toggle]');
    const box = root.querySelector('[data-joinchat-box]');
    const close = root.querySelector('[data-joinchat-close]');
    const delay = Number(root.getAttribute('data-delay') || 3) * 1000;
    const maxViews = Number(root.getAttribute('data-message-views') || 2);
    const storageKey = 'kosar_joinchat_views';

    const setOpen = (open) => {
        if (! box || ! toggle) {
            return;
        }

        if (open) {
            box.removeAttribute('hidden');
            root.classList.add('joinchat--chatbox');
            toggle.setAttribute('aria-expanded', 'true');
        } else {
            box.setAttribute('hidden', '');
            root.classList.remove('joinchat--chatbox');
            toggle.setAttribute('aria-expanded', 'false');
        }
    };

    window.setTimeout(() => {
        root.removeAttribute('hidden');
        root.classList.add('joinchat--show');

        let views = Number(window.localStorage.getItem(storageKey) || 0);

        if (views < maxViews) {
            root.classList.add('joinchat--tooltip');
            window.localStorage.setItem(storageKey, String(views + 1));
        }
    }, delay);

    toggle?.addEventListener('click', () => {
        const isOpen = ! box?.hasAttribute('hidden');
        root.classList.remove('joinchat--tooltip');
        setOpen(! isOpen);
    });

    close?.addEventListener('click', () => {
        setOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && box && ! box.hasAttribute('hidden')) {
            setOpen(false);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.classList.add('js-ready');
    initPanels();
    initGallery();
    initTabs();
    initAnnouncement();
    initQuantity();
    initReveal();
    initCarousels();
    initImageRotators();
    initCopyButtons();
    initCookieBanner();
    initJoinchat();
});
