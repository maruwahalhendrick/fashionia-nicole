/* Fashionia Frontend JS — Owned by Frontend Dev */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!window.confirm(el.getAttribute('data-confirm') || 'Lanjutkan aksi ini?')) {
        event.preventDefault();
      }
    });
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
