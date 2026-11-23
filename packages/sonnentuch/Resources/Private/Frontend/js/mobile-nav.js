// Menu button below xl. The accordions inside are native <details> and need no script.
export function initMobileNav() {
  const toggle = document.querySelector('[data-mobile-nav-toggle]');
  if (!toggle) return;

  const panel = document.getElementById(toggle.getAttribute('aria-controls'));
  const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

  const setOpen = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    panel.hidden = !open;
    document.documentElement.toggleAttribute('data-mobile-nav-open', open);
    // Focus the panel, not the search field: focusing an input would pop up the on-screen keyboard.
    if (open) panel.focus();
  };

  toggle.addEventListener('click', () => setOpen(!isOpen()));

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !isOpen()) return;
    setOpen(false);
    toggle.focus();
  });

  // From xl the desktop navigation takes over; a still open panel would lock page scrolling.
  window.matchMedia('(width >= 80rem)').addEventListener('change', (event) => {
    if (event.matches && isOpen()) setOpen(false);
  });
}
