// Disclosure pattern: each toggle button controls one panel via aria-controls.
// State lives only in aria-expanded / hidden; all styling hangs off aria-expanded in the markup.

// Mouse users open menus on hover; keyboard and touch use click.
// Delays so that passing over a menu item or briefly leaving the header does not toggle menus.
const HOVER_OPEN_DELAY = 120;
const HOVER_CLOSE_DELAY = 200;

export function initMegamenu() {
  const toggles = [...document.querySelectorAll('[data-megamenu-toggle]')];
  if (toggles.length === 0) return;

  const header = toggles[0].closest('header');
  const panelOf = (toggle) => document.getElementById(toggle.getAttribute('aria-controls'));
  const isOpen = (toggle) => toggle.getAttribute('aria-expanded') === 'true';
  const hoverMode = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  const setOpen = (toggle, open) => {
    toggle.setAttribute('aria-expanded', String(open));
    panelOf(toggle).hidden = !open;
  };
  const closeAll = () => toggles.forEach((toggle) => setOpen(toggle, false));
  const openOnly = (toggle) => {
    closeAll();
    setOpen(toggle, true);
  };

  for (const toggle of toggles) {
    toggle.addEventListener('click', (event) => {
      // In hover mode the menu is usually already open when the mouse clicks; closing it then would surprise.
      // event.detail is 0 for keyboard-triggered clicks, which keep toggling.
      if (hoverMode && event.detail > 0) {
        openOnly(toggle);
        return;
      }
      const open = !isOpen(toggle);
      closeAll();
      setOpen(toggle, open);
    });
  }

  if (hoverMode) {
    let timer;
    const schedule = (fn, delay) => {
      clearTimeout(timer);
      timer = setTimeout(fn, delay);
    };

    for (const toggle of toggles) {
      toggle.addEventListener('pointerenter', () => schedule(() => openOnly(toggle), HOVER_OPEN_DELAY));
      // Only passing over an item (e.g. on the way down into a panel) must not switch the menu.
      toggle.addEventListener('pointerleave', () => clearTimeout(timer));
      panelOf(toggle).addEventListener('pointerenter', () => clearTimeout(timer));
    }
    header.addEventListener('pointerleave', () => schedule(closeAll, HOVER_CLOSE_DELAY));
    header.addEventListener('pointerenter', () => clearTimeout(timer));
  }

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const open = toggles.find(isOpen);
    if (!open) return;
    setOpen(open, false);
    open.focus();
  });

  document.addEventListener('click', (event) => {
    if (!header.contains(event.target)) closeAll();
  });

  // Keyboard users tabbing out of the header should not leave a menu open behind them.
  header.addEventListener('focusout', (event) => {
    if (event.relatedTarget && !header.contains(event.relatedTarget)) closeAll();
  });

  // The toggles are hidden below xl; an open panel would otherwise stay visible without its button.
  window.matchMedia('(width < 80rem)').addEventListener('change', (event) => {
    if (event.matches) closeAll();
  });
}
