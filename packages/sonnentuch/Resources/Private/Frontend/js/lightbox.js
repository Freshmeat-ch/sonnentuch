// Links with data-lightbox open their image in the lightbox dialog; the other links of the same
// data-lightbox-group are reachable with the arrows, ←/→ and swiping. Without JS the link leads to the image.

const SWIPE_DISTANCE = 40;

export function initLightbox() {
  const dialog = document.getElementById('lightbox');
  if (!dialog) return;

  const stage = dialog.querySelector('[data-lightbox-stage]');
  const image = dialog.querySelector('[data-lightbox-image]');
  const caption = dialog.querySelector('[data-lightbox-caption]');
  const counter = dialog.querySelector('[data-lightbox-counter]');
  const prev = dialog.querySelector('[data-lightbox-prev]');
  const next = dialog.querySelector('[data-lightbox-next]');
  let links = [];
  let index = 0;

  const show = (target) => {
    index = (target + links.length) % links.length;
    const link = links[index];
    image.src = link.href;
    image.alt = link.querySelector('img')?.alt ?? '';
    caption.textContent = link.dataset.caption ?? '';
    counter.textContent = `${index + 1} / ${links.length}`;
    const single = links.length < 2;
    counter.hidden = single;
    prev.hidden = single;
    next.hidden = single;
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-lightbox]');
    if (!link) return;
    event.preventDefault();
    const group = link.closest('[data-lightbox-group]');
    // The product/news gallery copies its slides for the endless carousel; each image counts once.
    const unique = new Map();
    (group ? [...group.querySelectorAll('a[data-lightbox]')] : [link]).forEach((item) => {
      if (!unique.has(item.href)) unique.set(item.href, item);
    });
    links = [...unique.values()];
    show(links.findIndex((item) => item.href === link.href));
    dialog.showModal();
  });

  prev.addEventListener('click', () => show(index - 1));
  next.addEventListener('click', () => show(index + 1));

  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') show(index - 1);
    if (event.key === 'ArrowRight') show(index + 1);
  });

  // A swipe ends with a click on the stage; it must not count as a click beside the image.
  let startX = null;
  let swiped = false;
  stage.addEventListener('pointerdown', (event) => {
    startX = event.clientX;
    swiped = false;
  });
  stage.addEventListener('pointerup', (event) => {
    if (startX === null) return;
    const distance = event.clientX - startX;
    startX = null;
    if (links.length < 2 || Math.abs(distance) < SWIPE_DISTANCE) return;
    swiped = true;
    show(index + (distance < 0 ? 1 : -1));
  });
  stage.addEventListener('click', (event) => {
    if (event.target === stage && !swiped) dialog.close();
  });

  // Free the large image once closed, so it does not keep loading or flash up on the next opening.
  dialog.addEventListener('close', () => {
    image.src = 'data:,';
  });
}
