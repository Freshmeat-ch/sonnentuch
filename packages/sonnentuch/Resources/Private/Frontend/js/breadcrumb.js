// Arrow of the breadcrumb below xl: shows and hides the collapsed levels (components/breadcrumb.css, on aria-expanded).
export function initBreadcrumb() {
  const toggle = document.querySelector('[data-breadcrumb-toggle]');
  if (!toggle) return;

  toggle.addEventListener('click', () => {
    toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
  });
}
