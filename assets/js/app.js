/* Fashionia UI JavaScript */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      const fallback = document.documentElement.lang === 'en' ? 'Continue with this action?' : 'Lanjutkan aksi ini?';
      if (!window.confirm(el.getAttribute('data-confirm') || fallback)) {
        event.preventDefault();
      }
    });
  });

  const accountMenu = document.querySelector('.account-menu');
  if (accountMenu) {
    document.addEventListener('click', (event) => {
      if (accountMenu.open && !accountMenu.contains(event.target)) accountMenu.open = false;
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && accountMenu.open) accountMenu.open = false;
    });
  }

  const cartSelectAll = document.querySelector('[data-cart-select-all]');
  const cartItems = [...document.querySelectorAll('[data-cart-select]')];
  const cartCheckout = document.querySelector('[data-cart-checkout]');
  const cartSelectedTotal = document.querySelector('[data-cart-selected-total]');
  if (cartItems.length) {
    const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('id-ID');
    const refreshCartSelection = () => {
      const selected = cartItems.filter((item) => item.checked);
      if (cartCheckout) cartCheckout.disabled = selected.length === 0;
      if (cartSelectAll) {
        cartSelectAll.checked = selected.length === cartItems.length;
        cartSelectAll.indeterminate = selected.length > 0 && selected.length < cartItems.length;
      }
      if (cartSelectedTotal) {
        cartSelectedTotal.textContent = formatRupiah(selected.reduce((sum, item) => sum + Number(item.dataset.lineTotal || 0), 0));
      }
    };
    cartSelectAll?.addEventListener('change', () => {
      cartItems.forEach((item) => { item.checked = cartSelectAll.checked; });
      refreshCartSelection();
    });
    cartItems.forEach((item) => item.addEventListener('change', refreshCartSelection));
    refreshCartSelection();
  }

  // Product variant price and stock preview
  const sizeInputs = [...document.querySelectorAll('input[name="selected_size"][data-final]')];
  const priceOriginal = document.querySelector('[data-price-original]');
  const priceFinal = document.querySelector('[data-price-final]');
  const promoBadge = document.querySelector('[data-promo-badge]');
  const stockDisplay = document.querySelector('[data-stock-display]');
  const qtyInput = document.querySelector('.qty-input');
  const renderStockDisplay = (stock) => {
    if (!stockDisplay) return;
    stockDisplay.textContent = '';
    const count = Math.max(0, Number(stock) || 0);
    if (count <= 0) {
      const badge = document.createElement('span');
      badge.className = 'badge badge-out';
      badge.textContent = stockDisplay.dataset.labelOut || '';
      stockDisplay.appendChild(badge);
    } else if (count <= 5) {
      const strong = document.createElement('strong');
      strong.className = 'low-stock-label';
      strong.textContent = (stockDisplay.dataset.labelLow || '').replace('{count}', String(count));
      stockDisplay.appendChild(strong);
    } else {
      stockDisplay.appendChild(document.createTextNode((stockDisplay.dataset.labelAvailable || '') + ' '));
      const strong = document.createElement('strong');
      strong.textContent = String(count);
      stockDisplay.appendChild(strong);
    }
  };
  const addCartButtons = [...document.querySelectorAll('#add_to_cart_form button[type="submit"], button[form="add_to_cart_form"][type="submit"]')];
  const refreshVariantStock = (input) => {
    const stock = Number(input.dataset.stock || 0);
    renderStockDisplay(stock);
    if (qtyInput) {
      qtyInput.disabled = stock <= 0;
      qtyInput.max = String(Math.max(1, stock));
      if (stock > 0 && Number(qtyInput.value) > stock) {
        qtyInput.value = String(stock);
      } else if (stock > 0 && Number(qtyInput.value) < 1) {
        qtyInput.value = '1';
      }
    }
    addCartButtons.forEach((btn) => { btn.disabled = stock <= 0; });
  };
  if (sizeInputs.length && (priceFinal || stockDisplay)) {
    const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('id-ID');
    const refreshVariantPrice = (input) => {
      const original = Number(input.dataset.original || 0);
      const final = Number(input.dataset.final || 0);
      const hasDiscount = final < original;
      if (priceOriginal) {
        priceOriginal.textContent = formatRupiah(original);
        priceOriginal.hidden = !hasDiscount;
      }
      if (priceFinal) priceFinal.textContent = formatRupiah(final);
      if (promoBadge) {
        promoBadge.textContent = input.dataset.promo || '';
        promoBadge.hidden = !(input.dataset.promo && hasDiscount);
      }
    };
    sizeInputs.forEach((input) => input.addEventListener('change', () => {
      if (input.checked) {
        refreshVariantPrice(input);
        refreshVariantStock(input);
      }
    }));
    const checkedSize = sizeInputs.find((input) => input.checked);
    if (checkedSize) {
      refreshVariantPrice(checkedSize);
      refreshVariantStock(checkedSize);
    }
  }

  // Mock QRIS QR code
  document.querySelectorAll('[data-qr-payload]').forEach((el) => {
    if (typeof qrcode !== 'function') return;
    try {
      const qr = qrcode(0, 'M');
      qr.addData(el.dataset.qrPayload);
      qr.make();
      el.innerHTML = qr.createImgTag(4, 8);
    } catch (error) {
      el.textContent = el.dataset.qrPayload || '';
    }
  });

  // Live payment validity countdown (QRIS 15m / Bank Transfer 24h)
  document.querySelectorAll('[data-payment-countdown]').forEach((bar) => {
    const expiresTs = Number(bar.dataset.expiresTs || 0);
    if (!expiresTs) return;
    const display = bar.querySelector('[data-countdown-display]');
    const box = bar.closest('[data-payment-box]');
    const activeBody = box?.querySelector('[data-payment-active-body]');
    const expiredMsg = box?.querySelector('[data-payment-expired-msg]');
    const formatDuration = (sec) => {
      const h = Math.floor(sec / 3600);
      const m = Math.floor((sec % 3600) / 60);
      const s = sec % 60;
      const pad = (n) => String(n).padStart(2, '0');
      return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
    };
    const tick = () => {
      const remaining = Math.floor(expiresTs - Date.now() / 1000);
      if (remaining <= 0) {
        bar.classList.add('is-expired');
        if (box) box.classList.add('is-expired');
        if (display) {
          display.textContent = bar.dataset.expiredLabel || 'Expired';
          display.className = 'badge badge-failed';
        }
        if (activeBody) activeBody.hidden = true;
        if (expiredMsg) expiredMsg.hidden = false;
        return false;
      }
      if (display) display.textContent = formatDuration(remaining);
      return true;
    };
    if (tick()) {
      const interval = setInterval(() => {
        if (!tick()) clearInterval(interval);
      }, 1000);
    }
  });

  const setAdminMenu = (open) => {
    document.body.classList.toggle('admin-menu-open', open);
    document.querySelector('[data-admin-open]')?.setAttribute('aria-expanded', String(open));
  };
  document.querySelector('[data-admin-open]')?.addEventListener('click', () => setAdminMenu(true));
  document.querySelectorAll('[data-admin-close]').forEach((el) => el.addEventListener('click', () => setAdminMenu(false)));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setAdminMenu(false);
  });

  document.querySelectorAll('[data-image-input]').forEach((input) => {
    input.addEventListener('change', () => {
      const preview = document.querySelector('[data-image-preview]');
      const file = input.files?.[0];
      if (!preview || !file) return;
      if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
      preview.dataset.objectUrl = URL.createObjectURL(file);
      preview.src = preview.dataset.objectUrl;
      preview.hidden = false;
    });
  });

  const marketingTabs = [...document.querySelectorAll('[data-marketing-tab]')];
  marketingTabs.forEach((tab) => tab.addEventListener('click', (event) => {
    event.preventDefault();
    const selected = tab.dataset.marketingTab;
    marketingTabs.forEach((item) => item.classList.toggle('active', item === tab));
    document.querySelectorAll('[data-marketing-panel]').forEach((panel) => {
      panel.hidden = panel.id !== selected;
    });
    history.replaceState(null, '', `#${selected}`);
  }));
  const initialMarketingTab = location.hash.slice(1);
  if (initialMarketingTab === 'voucher') marketingTabs.find((tab) => tab.dataset.marketingTab === 'voucher')?.click();

  document.querySelectorAll('[data-period]').forEach((button) => button.addEventListener('click', () => {
    const form = button.closest('.card')?.querySelector('form');
    const start = form?.querySelector('[name="start_date"]');
    const end = form?.querySelector('[name="end_date"]');
    if (!form || !start || !end) return;
    document.querySelectorAll('[data-period]').forEach((item) => item.classList.toggle('active', item === button));
    if (button.dataset.period === 'all') {
      start.value = '';
      end.value = '';
    } else {
      const today = new Date();
      const from = new Date(today);
      from.setDate(today.getDate() - Number(button.dataset.period) + 1);
      const asDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
      start.value = asDate(from);
      end.value = asDate(today);
    }
    form.requestSubmit();
  }));
  document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

  const preview = document.querySelector('[data-preview-canvas]');
  document.querySelectorAll('[data-preview-width]').forEach((button) => button.addEventListener('click', () => {
    if (!preview) return;
    const mobile = button.dataset.previewWidth === 'mobile';
    preview.classList.toggle('preview-mobile', mobile);
    document.querySelectorAll('[data-preview-width]').forEach((item) => item.classList.toggle('active', item === button));
  }));
});

/* Live Search Autocomplete */
document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('store-search-input');
  const box = document.getElementById('search-suggestions');
  if (!input || !box) return;

  let timer = null;
  let controller = null;

  const hideBox = () => {
    box.hidden = true;
    box.innerHTML = '';
  };

  const renderItems = (items, query) => {
    box.innerHTML = '';
    if (!items.length) {
      const empty = document.createElement('div');
      empty.className = 'search-suggestion-empty';
      empty.textContent = (document.documentElement.lang === 'en' ? 'No products found for "' : 'Tidak ada produk untuk "') + query + '"';
      box.appendChild(empty);
      box.hidden = false;
      return;
    }

    items.forEach((item) => {
      const link = document.createElement('a');
      link.className = 'search-suggestion-item';
      link.href = 'product_details.php?id=' + encodeURIComponent(item.product_id);

      if (item.image) {
        const img = document.createElement('img');
        img.className = 'search-suggestion-thumb';
        img.src = 'img/' + item.image;
        img.alt = item.product_name;
        link.appendChild(img);
      }

      const meta = document.createElement('div');
      meta.className = 'search-suggestion-meta';

      const name = document.createElement('div');
      name.className = 'search-suggestion-name';
      name.textContent = item.product_name;
      meta.appendChild(name);

      const sub = document.createElement('div');
      sub.className = 'search-suggestion-sub';
      sub.textContent = item.category_name || '';
      meta.appendChild(sub);

      link.appendChild(meta);

      const price = document.createElement('div');
      price.className = 'search-suggestion-price';
      price.textContent = item.price_formatted;
      link.appendChild(price);

      box.appendChild(link);
    });

    box.hidden = false;
  };

  input.addEventListener('input', () => {
    const q = input.value.trim();
    clearTimeout(timer);
    if (q.length < 1) {
      hideBox();
      return;
    }
    timer = setTimeout(async () => {
      if (controller) controller.abort();
      controller = new AbortController();
      try {
        const res = await fetch('search_suggest.php?q=' + encodeURIComponent(q), {
          signal: controller.signal,
        });
        if (!res.ok) return;
        const data = await res.json();
        renderItems(Array.isArray(data.items) ? data.items : [], q);
      } catch (err) {
        if (err.name !== 'AbortError') hideBox();
      }
    }, 180);
  });

  document.addEventListener('click', (e) => {
    if (!box.contains(e.target) && e.target !== input) {
      hideBox();
    }
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') hideBox();
  });
});

/* Checkout voucher picker */
document.addEventListener('DOMContentLoaded', () => {
  const cards = [...document.querySelectorAll('[data-voucher-code]')];
  if (!cards.length) return;
  const input = document.getElementById(cards[0].dataset.voucherTarget || 'voucher_code');
  if (!input) return;
  const syncActive = () => {
    const value = input.value.trim().toUpperCase();
    cards.forEach((card) => {
      card.classList.toggle('active', (card.dataset.voucherCode || '').toUpperCase() === value);
    });
  };
  cards.forEach((card) => {
    card.addEventListener('click', () => {
      input.value = card.dataset.voucherCode || '';
      syncActive();
      input.focus();
    });
  });
  input.addEventListener('input', syncActive);
  syncActive();
});

/* Product detail image gallery + color-to-image switching */
document.addEventListener('DOMContentLoaded', () => {
  const main = document.querySelector('[data-gallery-main]');
  if (!main) return;
  const galleryRoot = main.closest('.product-gallery');
  const thumbsWrap = document.querySelector('[data-gallery-thumbs]');
  const prev = document.querySelector('[data-gallery-prev]');
  const next = document.querySelector('[data-gallery-next]');
  const altBase = galleryRoot?.dataset.galleryAlt || main.alt || '';
  let images = [...document.querySelectorAll('[data-gallery-thumb]')].map((t) => t.dataset.galleryThumb).filter(Boolean);
  if (!images.length && main.getAttribute('src')) images = [main.getAttribute('src')];
  let current = 0;

  const renderGallery = (nextImages) => {
    if (!Array.isArray(nextImages) || !nextImages.length) return;
    images = nextImages;
    current = 0;
    const multi = images.length > 1;
    if (prev) prev.hidden = !multi;
    if (next) next.hidden = !multi;
    if (thumbsWrap) {
      thumbsWrap.hidden = !multi;
      thumbsWrap.innerHTML = '';
      images.forEach((src, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'product-gallery-thumb' + (index === 0 ? ' active' : '');
        btn.dataset.galleryThumb = src;
        btn.dataset.galleryIndex = String(index);
        btn.setAttribute('aria-label', `${altBase} ${index + 1}`.trim());
        const img = document.createElement('img');
        img.src = src;
        img.alt = `${altBase} ${index + 1}`.trim();
        btn.appendChild(img);
        btn.addEventListener('click', () => show(index));
        thumbsWrap.appendChild(btn);
      });
    }
    show(0);
  };

  const show = (index) => {
    if (!images.length) return;
    current = (index + images.length) % images.length;
    main.src = images[current];
    if (thumbsWrap) {
      thumbsWrap.querySelectorAll('[data-gallery-thumb]').forEach((t, i) => {
        t.classList.toggle('active', i === current);
      });
    }
  };

  document.querySelectorAll('[data-gallery-thumb]').forEach((thumb, index) => {
    thumb.addEventListener('click', () => show(index));
  });
  if (prev) prev.addEventListener('click', () => { if (images.length > 1) show(current - 1); });
  if (next) next.addEventListener('click', () => { if (images.length > 1) show(current + 1); });
  document.addEventListener('keydown', (event) => {
    if (images.length < 2) return;
    const tag = (event.target && event.target.tagName) || '';
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
    if (event.key === 'ArrowLeft') show(current - 1);
    if (event.key === 'ArrowRight') show(current + 1);
  });

  const colorInputs = [...document.querySelectorAll('input[name="selected_color"][data-color-images]')];
  const applyColorImages = (input) => {
    try {
      const parsed = JSON.parse(input.dataset.colorImages || '[]');
      if (Array.isArray(parsed) && parsed.length) renderGallery(parsed);
    } catch (error) {}
  };
  colorInputs.forEach((input) => input.addEventListener('change', () => {
    if (input.checked) applyColorImages(input);
  }));

  const lightbox = document.querySelector('[data-lightbox-dialog]');
  const lbImg = lightbox?.querySelector('[data-lightbox-img]');
  const lbPrev = lightbox?.querySelector('[data-lightbox-prev]');
  const lbNext = lightbox?.querySelector('[data-lightbox-next]');
  const syncLightbox = () => {
    if (!lbImg || !images.length) return;
    lbImg.src = images[current];
    const multi = images.length > 1;
    if (lbPrev) lbPrev.hidden = !multi;
    if (lbNext) lbNext.hidden = !multi;
  };
  if (lightbox && lbImg) {
    main.addEventListener('click', () => {
      syncLightbox();
      if (typeof lightbox.showModal === 'function') lightbox.showModal();
      else lightbox.setAttribute('open', '');
    });
    lightbox.querySelector('[data-lightbox-close]')?.addEventListener('click', () => lightbox.close());
    lightbox.addEventListener('click', (event) => { if (event.target === lightbox) lightbox.close(); });
    lbPrev?.addEventListener('click', () => { if (images.length > 1) { show(current - 1); syncLightbox(); } });
    lbNext?.addEventListener('click', () => { if (images.length > 1) { show(current + 1); syncLightbox(); } });
  }
});

/* Catalog filter drawer + auto-submit selects */
document.addEventListener('DOMContentLoaded', () => {
  const drawer = document.querySelector('[data-filter-drawer]');
  if (drawer) {
    const open = () => { drawer.hidden = false; document.body.classList.add('filter-open'); drawer.querySelector('select, input')?.focus(); };
    const close = () => { drawer.hidden = true; document.body.classList.remove('filter-open'); };
    document.querySelectorAll('[data-filter-open]').forEach((btn) => btn.addEventListener('click', open));
    drawer.querySelectorAll('[data-filter-close]').forEach((btn) => btn.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !drawer.hidden) close();
    });
  }
  document.querySelectorAll('[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
  });
});

/* Wishlist (server-persisted per logged-in customer via toggle_wishlist.php) */
document.addEventListener('DOMContentLoaded', () => {
  const userId = document.body?.dataset?.wishlistUser || '';
  const csrfToken = document.body?.dataset?.csrfToken || '';
  const buttons = [...document.querySelectorAll('[data-wishlist-toggle]')];
  if (!userId || !csrfToken || !buttons.length) return;

  const setButtonState = (btn, active) => {
    btn.classList.toggle('active', active);
    btn.setAttribute('aria-pressed', String(active));
    const text = active
      ? (btn.dataset.labelRemove || 'Remove from wishlist')
      : (btn.dataset.labelAdd || 'Save to wishlist');
    const label = btn.querySelector('[data-wishlist-label]');
    if (label) label.textContent = text;
    btn.setAttribute('aria-label', text);
    btn.setAttribute('title', text);
  };

  buttons.forEach((btn) => btn.addEventListener('click', async () => {
    if (btn.disabled) return;
    const productId = String(btn.dataset.wishlistToggle || '');
    if (!productId) return;
    btn.disabled = true;
    try {
      const body = new URLSearchParams({ csrf_token: csrfToken, product_id: productId });
      const res = await fetch('toggle_wishlist.php', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: body.toString(),
      });
      if (!res.ok) return;
      const payload = await res.json();
      if (!payload || !payload.ok) return;
      const saved = Boolean(payload.saved);
      document.querySelectorAll(`[data-wishlist-toggle="${CSS.escape(productId)}"]`).forEach((el) => {
        setButtonState(el, saved);
      });
      const wishlistPage = document.querySelector('[data-wishlist-page]');
      if (wishlistPage && !saved) {
        btn.closest('.product-card')?.remove();
        const grid = wishlistPage.querySelector('[data-wishlist-grid]');
        const empty = wishlistPage.querySelector('[data-wishlist-empty]');
        if (grid && !grid.children.length) {
          grid.hidden = true;
          if (empty) empty.hidden = false;
        }
      }
    } catch (error) {
    } finally {
      btn.disabled = false;
    }
  }));
});

/* Product detail: size guide, copy link, WhatsApp share, variant preview */
document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.querySelector('[data-size-guide-dialog]');
  if (dialog) {
    document.querySelectorAll('[data-size-guide-open]').forEach((btn) => btn.addEventListener('click', () => {
      if (typeof dialog.showModal === 'function') dialog.showModal(); else dialog.setAttribute('open', '');
    }));
    dialog.querySelectorAll('[data-size-guide-close]').forEach((btn) => btn.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
  }

  const copyBtn = document.querySelector('[data-copy-link]');
  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      const original = copyBtn.textContent;
      try {
        await navigator.clipboard.writeText(window.location.href);
      } catch (error) {
        const input = document.createElement('input');
        input.value = window.location.href;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
      }
      copyBtn.textContent = copyBtn.dataset.copiedLabel || 'Copied';
      setTimeout(() => { copyBtn.textContent = original; }, 1800);
    });
  }

  const form = document.getElementById('add_to_cart_form');
  const waLink = document.querySelector('[data-wa-link]');
  const refreshWa = () => {
    if (!form || !waLink) return;
    const number = form.dataset.waNumber || '';
    const name = form.dataset.waName || '';
    const url = new URL(form.dataset.waUrl || '', window.location.href).href;
    const checked = (name) => form.querySelector(`input[name="${name}"]:checked`)?.value || '-';
    const isEn = document.documentElement.lang === 'en';
    const message = isEn
      ? `Hello Fashionia, I would like to ask about ${name} (${url}). Size: ${checked('selected_size')}, Color: ${checked('selected_color')}`
      : `Halo Fashionia, saya ingin bertanya tentang ${name} (${url}). Ukuran: ${checked('selected_size')}, Warna: ${checked('selected_color')}`;
    waLink.href = `https://wa.me/${number}?text=${encodeURIComponent(message)}`;
  };
  if (form) {
    form.querySelectorAll('input[type="radio"]').forEach((input) => input.addEventListener('change', refreshWa));
    refreshWa();
  }
});

/* Cart quantity stepper */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-qty-step]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = button.closest('form')?.querySelector('[data-qty-input]');
      if (!input) return;
      const step = Number(button.dataset.qtyStep || 1);
      const min = Number(input.min || 1);
      const max = Number(input.max || 9999);
      const next = Math.min(max, Math.max(min, Number(input.value || 1) + step));
      input.value = String(next);
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
});

/* Checkout shipping + live voucher estimate */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-checkout-form]');
  if (!form) return;
  const subtotal = Number(form.dataset.subtotal || 0);
  const shippingDisplay = document.querySelector('[data-shipping-display]');
  const discountRow = document.querySelector('[data-voucher-discount-row]');
  const discountLabel = document.querySelector('[data-voucher-discount-label]');
  const discountDisplay = document.querySelector('[data-voucher-discount-display]');
  const totalDisplay = document.querySelector('[data-total-display]');
  const submit = form.querySelector('[data-checkout-submit]');
  const voucherInput = form.querySelector('#voucher_code');
  const voucherCards = [...form.querySelectorAll('[data-voucher-code]')];
  const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('id-ID');

  const computeVoucherDiscount = () => {
    if (!voucherInput) return { code: '', amount: 0 };
    const code = voucherInput.value.trim().toUpperCase();
    if (!code) return { code: '', amount: 0 };
    const match = voucherCards.find((card) => (card.dataset.voucherCode || '').toUpperCase() === code);
    if (!match) return { code: '', amount: 0 };
    const minPurchase = Number(match.dataset.minPurchase || 0);
    if (subtotal < minPurchase) return { code: '', amount: 0 };
    const type = match.dataset.discountType || 'fixed';
    const val = Number(match.dataset.discountValue || 0);
    const raw = type === 'percentage' ? Math.round(subtotal * (val / 100)) : val;
    return { code, amount: Math.max(0, Math.min(subtotal, raw)) };
  };

  const refresh = () => {
    const checked = form.querySelector('input[name="shipping_method"]:checked');
    const cost = Number(checked?.dataset.shippingCost || 0);
    const voucher = computeVoucherDiscount();
    const grandTotal = Math.max(0, subtotal - voucher.amount + cost);
    if (discountRow) {
      discountRow.hidden = voucher.amount <= 0;
      if (discountLabel && voucher.code) discountLabel.textContent = 'Voucher (' + voucher.code + ')';
      if (discountDisplay) discountDisplay.textContent = '-' + formatRupiah(voucher.amount);
    }
    if (shippingDisplay) shippingDisplay.textContent = formatRupiah(cost);
    if (totalDisplay) totalDisplay.textContent = formatRupiah(grandTotal);
    if (submit) submit.textContent = submit.textContent.replace(/Rp\s?[\d.]+/, formatRupiah(grandTotal));
  };
  form.querySelectorAll('input[name="shipping_method"]').forEach((input) => input.addEventListener('change', refresh));
  voucherInput?.addEventListener('input', refresh);
  voucherCards.forEach((card) => card.addEventListener('click', () => setTimeout(refresh, 0)));
  refresh();
});

/* Admin gallery preview */
document.addEventListener('DOMContentLoaded', () => {
  const input = document.querySelector('[data-gallery-input]');
  const preview = document.querySelector('[data-gallery-preview]');
  if (!input || !preview) return;
  let urls = [];
  input.addEventListener('change', () => {
    urls.forEach((url) => URL.revokeObjectURL(url));
    urls = [];
    preview.innerHTML = '';
    [...(input.files || [])].forEach((file) => {
      if (!file.type.startsWith('image/')) return;
      const url = URL.createObjectURL(file);
      urls.push(url);
      const img = document.createElement('img');
      img.src = url;
      img.alt = file.name;
      img.className = 'gallery-preview-img';
      preview.appendChild(img);
    });
    if (!preview.children.length) {
      const note = document.createElement('p');
      note.className = 'field-note';
      note.textContent = preview.dataset.emptyText || '';
      preview.appendChild(note);
    }
  });
});
