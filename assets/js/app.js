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

  // Product variant price preview
  const sizeInputs = [...document.querySelectorAll('input[name="selected_size"][data-final]')];
  const priceOriginal = document.querySelector('[data-price-original]');
  const priceFinal = document.querySelector('[data-price-final]');
  const promoBadge = document.querySelector('[data-promo-badge]');
  if (sizeInputs.length && priceFinal) {
    const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('id-ID');
    const refreshVariantPrice = (input) => {
      const original = Number(input.dataset.original || 0);
      const final = Number(input.dataset.final || 0);
      const hasDiscount = final < original;
      if (priceOriginal) {
        priceOriginal.textContent = formatRupiah(original);
        priceOriginal.hidden = !hasDiscount;
      }
      priceFinal.textContent = formatRupiah(final);
      if (promoBadge) {
        promoBadge.textContent = input.dataset.promo || '';
        promoBadge.hidden = !(input.dataset.promo && hasDiscount);
      }
    };
    sizeInputs.forEach((input) => input.addEventListener('change', () => {
      if (input.checked) refreshVariantPrice(input);
    }));
    const checkedSize = sizeInputs.find((input) => input.checked);
    if (checkedSize) refreshVariantPrice(checkedSize);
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
      empty.textContent = 'Tidak ada produk untuk "' + query + '"';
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

/* Product detail image gallery */
document.addEventListener('DOMContentLoaded', () => {
  const main = document.querySelector('[data-gallery-main]');
  const thumbs = [...document.querySelectorAll('[data-gallery-thumb]')];
  if (!main || thumbs.length < 2) return;
  const prev = document.querySelector('[data-gallery-prev]');
  const next = document.querySelector('[data-gallery-next]');
  let current = 0;

  const show = (index) => {
    current = (index + thumbs.length) % thumbs.length;
    const thumb = thumbs[current];
    main.src = thumb.dataset.galleryThumb || thumb.src;
    thumbs.forEach((t, i) => t.classList.toggle('active', i === current));
  };

  thumbs.forEach((thumb, index) => {
    thumb.addEventListener('click', () => show(index));
  });
  if (prev) prev.addEventListener('click', () => show(current - 1));
  if (next) next.addEventListener('click', () => show(current + 1));
  document.addEventListener('keydown', (event) => {
    const tag = (event.target && event.target.tagName) || '';
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
    if (event.key === 'ArrowLeft') show(current - 1);
    if (event.key === 'ArrowRight') show(current + 1);
  });
});
