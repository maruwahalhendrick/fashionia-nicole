/* Fashionia Frontend JS — Owned by Frontend Dev */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!window.confirm(el.getAttribute('data-confirm') || 'Lanjutkan aksi ini?')) {
        event.preventDefault();
      }
    });
  });
});
