import Alpine from 'alpinejs';

window.Alpine = Alpine;

// ── Presentation formatting (mirrors app/helpers.php) ──────────────────
// Display-only: never feed these outputs back into calculations.

const MONEY = Object.freeze({
    // Always round to whole number, thousands separators.
    fmt(value) {
        const n = Math.round(parseFloat(value) || 0);
        return n.toLocaleString('en-US', { maximumFractionDigits: 0 });
    },
    get symbol() {
        return (window.SVS && window.SVS.currencySymbol) || '৳';
    },
});

window.formatMoney = function (value) {
    return MONEY.symbol + MONEY.fmt(value);
};

window.formatQuantity = function (value) {
    const n = parseFloat(value) || 0;
    const s = n.toLocaleString('en-US', { maximumFractionDigits: 3 });
    // toLocaleString already trims trailing zeros; guard "0" and "-0"
    return (s === '-0') ? '0' : s;
};

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

async function request(url, options = {}) {
    return fetch(url, {
        ...options,
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            ...(options.headers || {}),
        },
    });
}

function updateCartBadge(count) {
    const badge = document.getElementById('cart-count');
    if (!badge) return;
    badge.textContent = count;
    badge.classList.toggle('hidden', count <= 0);
}

function showToast(message) {
    let toast = document.getElementById('svs-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'svs-toast';
        toast.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 bg-neutral-900 text-white text-sm font-medium px-5 py-3 rounded-full shadow-lg z-[100] opacity-0 transition-opacity duration-300';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.opacity = '1';
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2200);
}

// Generic add-to-cart buttons (no variants)
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-add-to-cart]');
    if (!button || button.disabled) return;

    event.preventDefault();

    const productId = button.dataset.productId;
    let quantity = 1;

    const selector = button.dataset.qtySelector;
    if (selector) {
        const input = document.querySelector(selector);
        if (input) quantity = Math.max(1, parseInt(input.value, 10) || 1);
    }

    const form = button.closest('form[data-variant-form]');
    let variant = null;

    if (form) {
        const hidden = form.querySelector('input[name="variant"]');
        variant = hidden ? hidden.value : null;

        // Let the form handler manage it instead
        if (variant) {
            await addToCartWithVariant(productId, form);
            return;
        }
    }

    try {
        const response = await request(SVS.addToCartUrl, {
            method: 'POST',
            body: JSON.stringify({ product_id: productId, quantity }),
        });
        const data = await response.json();
        updateCartBadge(data.count);
        showToast(data.message || 'Added to cart');
    } catch (error) {
        showToast('Could not add to cart. Please try again.');
    }
});

// Wishlist toggle buttons (product card hearts)
function setWishlisted(button, on) {
    button.dataset.wishlisted = on ? 'true' : 'false';
    button.setAttribute('aria-label', on ? 'Remove from wishlist' : 'Add to wishlist');
    button.classList.toggle('text-primary-600', on);
    button.classList.toggle('text-neutral-500', !on);
    const icon = button.querySelector('svg');
    if (icon) {
        icon.classList.toggle('fill-current', on);
        icon.classList.toggle('fill-none', !on);
    }
}

function updateWishlistBadge(count) {
    const badge = document.getElementById('wishlist-count');
    if (!badge) return;
    badge.textContent = count;
    badge.classList.toggle('hidden', count <= 0);
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-wishlist-toggle]');
    if (!button) return;

    event.preventDefault();

    try {
        const response = await request(SVS.wishlistToggleUrl, {
            method: 'POST',
            body: JSON.stringify({ product_id: button.dataset.productId }),
        });
        const data = await response.json();
        setWishlisted(button, data.wishlisted);
        updateWishlistBadge(data.count);
        showToast(data.message || 'Wishlist updated');
    } catch (error) {
        showToast('Could not update wishlist. Please try again.');
    }
});

// Variant product page: build & send the full selection
async function addToCartWithVariant(productId, form) {
    const data = new FormData(form);

    try {
        const response = await request(SVS.addToCartUrl, {
            method: 'POST',
            body: JSON.stringify({
                product_id: productId,
                quantity: parseInt(data.get('quantity') || 1, 10),
                variant: data.get('variant'),
            }),
        });
        const result = await response.json();

        if (result.error) {
            showToast(result.message || result.error);
            return;
        }
        updateCartBadge(result.count);
        showToast(result.message || 'Added to cart');
    } catch (error) {
        showToast('Could not add to cart. Please try again.');
    }
}

// Cart page update/remove
document.querySelectorAll('.cart-update').forEach(btn => {
    btn.addEventListener('click', () => {
        request(`/cart/update/${btn.dataset.key}`, {
            method: 'POST',
            body: JSON.stringify({ quantity: parseInt(btn.dataset.qty, 10) }),
        }).then(r => r.json()).then(data => {
            window.location.reload();
        });
    });
});

document.querySelectorAll('.cart-remove').forEach(btn => {
    btn.addEventListener('click', () => {
        request(`/cart/remove/${btn.dataset.key}`, {
            method: 'DELETE',
        }).then(r => r.json()).then(data => {
            window.location.reload();
        });
    });
});

// Product gallery thumbnails
document.querySelectorAll('.gallery-thumb').forEach(thumb => {
    thumb.addEventListener('click', () => {
        const main = document.getElementById('main-image');
        if (main) main.src = thumb.dataset.src;
        document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('ring-2', 'ring-primary-600', 'border-primary-600'));
        thumb.classList.add('ring-2', 'ring-primary-600', 'border-primary-600');
    });
});

// Variant price + stock lookup on product page
window.initVariantPicker = function (productId) {
    return {
        loading: false,
        price: null,
        originalPrice: null,
        sku: null,
        quantity: 0,
        inStock: true,
        variant: null,
        error: null,

        init() {
            this.fetch();
        },

        async fetch() {
            if (this.loading) return;
            this.loading = true;
            this.error = null;

            const form = document.getElementById('variant-form');
            if (!form) {
                this.loading = false;
                return;
            }

            const data = new FormData(form);
            const payload = Object.fromEntries(data.entries());
            // Convert choice_options[3] keys into a nested choice_options object
            // so the controller can read them via dot notation (choice_options.3)
            const choiceOptions = {};
            for (const key of Object.keys(payload)) {
                const match = key.match(/^choice_options\[(\d+)\]$/);
                if (match) {
                    choiceOptions[match[1]] = payload[key];
                    delete payload[key];
                }
            }
            if (Object.keys(choiceOptions).length) {
                payload.choice_options = choiceOptions;
            }
            payload.id = productId;

            try {
                const response = await request(SVS.variantPriceUrl, { method: 'POST', body: JSON.stringify(payload) });
                const result = await response.json();

                if (result.error) {
                    this.error = result.error;
                    this.inStock = false;
                    this.price = null;
                    return;
                }

                this.price = result.price;
                this.originalPrice = result.original_price;
                this.sku = result.sku;
                this.quantity = result.quantity;
                this.inStock = result.in_stock;
                this.variant = result.variant;

                // Update main product image if variant has one
                if (result.image) {
                    const mainImg = document.getElementById('main-image');
                    if (mainImg) mainImg.src = result.image;

                    // Highlight the matching gallery thumb (ProofSell behaviour)
                    document.querySelectorAll('.gallery-thumb').forEach(t => {
                        t.classList.remove('ring-2', 'ring-primary-600', 'border-primary-600');
                        if (t.dataset.variant && t.dataset.variant === result.variant) {
                            t.classList.add('ring-2', 'ring-primary-600', 'border-primary-600');
                        }
                    });
                }

                // Update hidden variant input for the add-to-cart form
                const hidden = document.querySelector('#variant-form input[name="variant"]');
                if (hidden) hidden.value = result.variant || '';

                const skuEl = document.getElementById('product-sku');
                if (skuEl && result.sku) skuEl.textContent = result.sku;
            } catch (e) {
                this.error = 'Could not load variant price.';
            } finally {
                this.loading = false;
            }
        },
    };
};

// Admin product form: variations builder
window.variationsForm = function (attributes, existing, preset) {
    return {
        attributes: attributes.map(a => ({
            id: a.id,
            name: a.name,
            values: (a.values || []).map(v => ({ id: v.id, value: v.value, color_code: v.color_code || null })),
        })),
        existing: existing || {},
        preset: preset || null,
        enabled: [],
        selected: {},
        isVariant: false,

        init() {
            this.attributes.forEach(a => { this.selected[a.id] = Array.isArray(this.selected[a.id]) ? this.selected[a.id] : []; });
            if (this.preset) {
                this.isVariant = !!this.preset.isVariant;
                this.enabled = (this.preset.enabled || []).map(Number);
                this.selected = this.preset.selected || {};
                this.attributes.forEach(a => { if (!Array.isArray(this.selected[a.id])) this.selected[a.id] = []; });
            }
        },

        isEnabled(id) {
            return this.enabled.map(Number).includes(Number(id));
        },

        get activeAttributes() {
            return this.attributes.filter(a => this.isEnabled(a.id));
        },

        get optionArrays() {
            const arrays = [];
            const active = this.activeAttributes;
            if (!active.length) return arrays;

            const colorAttr = active.find(a => a.values.some(v => v.color_code));
            if (colorAttr && (this.selected[colorAttr.id] || []).length) {
                arrays.push(this.selected[colorAttr.id].filter(v => v));
            }

            for (const a of active) {
                if (a.id === colorAttr?.id) continue;
                const vals = this.selected[a.id] || [];
                if (vals.length) arrays.push(vals.filter(v => v));
            }
            return arrays;
        },

        get combinations() {
            const arrays = this.optionArrays;
            if (!arrays.length) return [];

            const product = arrays.reduce((acc, arr) => {
                return acc.flatMap(a => arr.map(v => [...a, v]));
            }, [[]]);

            const colorAttr = this.attributes.find(a => a.values.some(v => v.color_code));

            return product.map(combo => {
                const parts = combo.map((v, i) => {
                    if (i === 0 && colorAttr) {
                        const cv = colorAttr.values.find(val => val.color_code === v);
                        return cv ? cv.value : v;
                    }
                    return v;
                });
                // ProofSell convention: parts joined with '-', spaces removed,
                // input key = str_replace('.', '_', variant)
                const variant = parts.map(p => String(p).replace(/\s+/g, '')).join('-');
                const key = variant.replace(/\./g, '_');
                return {
                    variant,
                    key,
                    data: this.existing[variant] || {},
                };
            });
        },
    };
};

// Admin product gallery upload preview
document.addEventListener('change', (event) => {
    if (event.target.matches('input[type="file"][name="gallery[]"]')) {
        const input = event.target;
        const preview = input.closest('form')?.querySelector('.gallery-preview');
        if (!preview || !input.files?.length) return;
        preview.classList.remove('hidden');
        preview.innerHTML = '';
        [...input.files].forEach((file) => {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'w-full aspect-square object-cover rounded-xl border border-neutral-200';
            const wrap = document.createElement('div');
            wrap.className = 'relative';
            wrap.appendChild(img);
            preview.appendChild(wrap);
        });
        return;
    }

    if (event.target.matches('input[type="file"][name^="img_"]')) {
        const input = event.target;
        const td = input.closest('td');
        if (!td || !input.files?.length) return;

        const preview = td.querySelector('.variant-img-preview');
        const placeholder = td.querySelector('.variant-img-placeholder');
        const nameEl = td.querySelector('.variant-img-name');

        if (preview) {
            preview.src = URL.createObjectURL(input.files[0]);
            preview.classList.remove('hidden');
        }
        if (placeholder) placeholder.classList.add('hidden');
        if (nameEl) nameEl.textContent = input.files[0].name;
    }
});

// Storefront hero slider (KhaasFood-style): autoplay carousel with arrows + dots
window.heroSlider = function (slides) {
    return {
        slides,
        active: 0,
        timer: null,

        init() {
            this.start();
        },

        start() {
            this.stop();
            this.timer = setInterval(() => this.next(), 6000);
        },

        stop() {
            if (this.timer) clearInterval(this.timer);
            this.timer = null;
        },

        restart() {
            this.start();
        },

        next() {
            this.active = (this.active + 1) % this.slides.length;
        },

        prev() {
            this.active = (this.active - 1 + this.slides.length) % this.slides.length;
        },
    };
};

// Inline (debounced AJAX) search for server-paginated admin list pages.
// Usage on the filter form:
//   <form ... x-data="inlineSearch" data-results="#my-results">
//     <input type="text" name="q" data-search>
//   </form>
//   <div id="my-results" data-inline-results>table + links()</div>
// Fetches the same form URL with X-Requested-With and swaps only the results
// container, so Enter / the Filter button still fall back to a full submit.
window.inlineSearch = function () {
    return {
        timer: null,
        controller: null,

        init() {
            const form = this.$root;
            const container = document.querySelector(form.dataset.results || '');
            const input = form.querySelector('[data-search]');
            if (!container || !input) return;

            input.addEventListener('input', () => {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.fetchResults(form, container), 300);
            });

            // Keep pagination inline too (delegated — survives innerHTML swaps).
            container.addEventListener('click', (e) => {
                // The published pagination view renders <nav role="navigation">
                // without a .pagination class, so match both shapes.
                const link = e.target.closest('.pagination a, nav[role="navigation"] a');
                if (!link) return;
                e.preventDefault();
                this.fetchUrl(link.href, container);
            });
        },

        fetchResults(form, container) {
            const params = new URLSearchParams(new FormData(form));
            const qs = params.toString();

            this.fetchUrl(form.action + (qs ? '?' + qs : ''), container);
        },

        async fetchUrl(url, container) {
            if (this.controller) this.controller.abort();
            this.controller = new AbortController();

            container.style.opacity = '0.5';
            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                    signal: this.controller.signal,
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);

                container.innerHTML = await res.text();

                // Keep an external count badge in sync: the swapped partial
                // carries a hidden [data-total] token, the page a [data-total-for].
                const total = container.querySelector('[data-total]');
                const target = document.querySelector('[data-total-for]');
                if (total && target) target.textContent = total.dataset.total;
            } catch (err) {
                if (err.name !== 'AbortError') console.error('Inline search failed:', err);
            } finally {
                container.style.opacity = '';
            }
        },
    };
};

// Prevent the mouse wheel from changing number-input values, while keeping
// normal page/container scrolling. Delegated on document so it also covers
// dynamically generated inputs (modals, POS, product forms) without re-binding.
// Guarded by a global flag so duplicate attachments from the inline layout
// fallbacks are avoided.
if (!window.__numberInputWheelGuard) {
    window.__numberInputWheelGuard = true;

    const findScrollableParent = (node) => {
        let el = node.parentElement;
        while (el) {
            const oy = getComputedStyle(el).overflowY;
            if ((oy === 'auto' || oy === 'scroll') && el.scrollHeight > el.clientHeight) {
                return el;
            }
            el = el.parentElement;
        }
        return null;
    };

    document.addEventListener('wheel', (e) => {
        const el = e.target;
        if (
            el && el.tagName === 'INPUT' && el.type === 'number' &&
            el === document.activeElement
        ) {
            e.preventDefault();
            let delta = e.deltaY || e.deltaX;
            if (e.deltaMode === 1) delta *= 16;        // lines -> px
            else if (e.deltaMode === 2) delta *= window.innerHeight; // pages -> px

            const scroller = findScrollableParent(el);
            if (scroller) {
                scroller.scrollBy({ top: delta, behavior: 'auto' });
            } else {
                window.scrollBy({ top: delta, behavior: 'auto' });
            }
        }
    }, { passive: false });
}

// Start Alpine only after all component functions are registered
// on the window object, otherwise x-data="variationsForm(...)"
// evaluates before the functions exist.
Alpine.start();
