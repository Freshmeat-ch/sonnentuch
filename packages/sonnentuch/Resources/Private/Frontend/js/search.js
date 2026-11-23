// The magnifier in the desktop header opens the search overlay.

export function initSearch() {
  const dialog = document.getElementById('suche');
  if (!dialog) return;

  document.querySelector('[data-search-open]')?.addEventListener('click', () => dialog.showModal());
  dialog.querySelector('[data-search-close]').addEventListener('click', () => dialog.close());

  // A click on the darkened area outside the pill closes it, like Esc.
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
}
