// Product gallery: the large images and the thumbnail strip are two endless carousels that move together.
// The active image always sits in the first thumbnail slot under the fixed yellow frame
// (Figma note «Der gelbe Rahmen bleibt links. Die Bilder bewegen sich weiter.»).
//
// Endless: both lists are copied several times. The strips move through the copies and, once a slide has
// ended, jump back to the same picture in the middle copy – invisible, since the copies are identical.

const COPIES = 5;
const DURATION = 800;
const SWIPE_DISTANCE = 40;
const WHEEL_THRESHOLD = 10;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

export function initGalleries() {
  document.querySelectorAll('[data-gallery]').forEach(initGallery);
}

function initGallery(gallery) {
  const track = gallery.querySelector('[data-gallery-track]');
  const strip = gallery.querySelector('[data-gallery-thumbs]');
  const count = track.children.length;
  const home = count * Math.floor(COPIES / 2);

  for (const list of [track, strip]) {
    const originals = [...list.children];
    const copy = () => originals.map((item) => item.cloneNode(true));
    for (let i = 0; i < Math.floor(COPIES / 2); i++) {
      list.prepend(...copy());
      list.append(...copy());
    }
    // Lazy images outside the visible slot would only start loading once they slide in.
    list.querySelectorAll('img').forEach((img) => img.removeAttribute('loading'));
  }

  const slides = [...track.children];
  const thumbs = [...strip.children];
  let position = home;

  // Fractional widths: rounded values (clientWidth, offsetLeft) add up to visible drift over the copies.
  const slideWidth = () => track.parentElement.getBoundingClientRect().width;
  const thumbPitch = () => thumbs[1].getBoundingClientRect().left - thumbs[0].getBoundingClientRect().left;

  const render = (animate, mainOffset = 0, stripOffset = 0) => {
    const transition = animate && !reducedMotion.matches ? `transform ${DURATION}ms ease-out` : 'none';
    track.style.transition = transition;
    strip.style.transition = transition;
    track.style.transform = `translateX(${-position * slideWidth() + mainOffset}px)`;
    strip.style.transform = `translateX(${-position * thumbPitch() + stripOffset}px)`;
    // Only the shown image and the four visible thumbnails are reachable for keyboard and screen readers.
    slides.forEach((slide, index) => { slide.inert = index !== position; });
    thumbs.forEach((thumb, index) => { thumb.inert = index < position || index >= position + 4; });
  };

  const backToMiddleCopy = () => {
    const middle = home + (((position - home) % count) + count) % count;
    if (middle === position) return;
    position = middle;
    render(false);
  };

  const go = (steps) => {
    position = Math.min(Math.max(position + steps, 0), slides.length - 4);
    render(true);
    if (reducedMotion.matches) backToMiddleCopy();
  };

  track.addEventListener('transitionend', (event) => {
    if (event.target === track && event.propertyName === 'transform') backToMiddleCopy();
  });

  gallery.querySelector('[data-gallery-prev]').addEventListener('click', () => go(-1));
  gallery.querySelector('[data-gallery-next]').addEventListener('click', () => go(1));
  strip.addEventListener('click', (event) => {
    const thumb = event.target.closest('li');
    if (thumb) go(thumbs.indexOf(thumb) - position);
  });

  // Dragging (finger, pen, mouse) on either strip moves both; on release it settles on the nearest image.
  let drag = null;
  let dragged = false;
  const startDrag = (source) => (event) => {
    if (!event.isPrimary || event.button > 0) return;
    drag = { source, x: event.clientX };
    dragged = false;
  };
  track.addEventListener('pointerdown', startDrag(track));
  strip.addEventListener('pointerdown', startDrag(strip));

  window.addEventListener('pointermove', (event) => {
    if (!drag) return;
    const distance = event.clientX - drag.x;
    if (Math.abs(distance) > 5) dragged = true;
    const ratio = slideWidth() / thumbPitch();
    if (drag.source === track) render(false, distance, distance / ratio);
    else render(false, distance * ratio, distance);
  });

  window.addEventListener('pointerup', (event) => {
    if (!drag) return;
    const distance = event.clientX - drag.x;
    const unit = drag.source === track ? slideWidth() : thumbPitch();
    drag = null;
    if (Math.abs(distance) < SWIPE_DISTANCE) return go(0);
    go(-Math.sign(distance) * Math.max(1, Math.round(Math.abs(distance) / unit)));
  });

  // The browser took over (e.g. vertical scrolling): snap back.
  window.addEventListener('pointercancel', () => {
    if (!drag) return;
    drag = null;
    go(0);
  });

  // A drag that ends on a thumbnail or a lightbox link must not also count as a click on it.
  gallery.addEventListener('click', (event) => {
    if (!dragged) return;
    dragged = false;
    event.stopPropagation();
    event.preventDefault();
  }, true);

  // Trackpads send a stream of wheel events per gesture (plus inertia); one gesture moves one image.
  let gestureEnd = 0;
  let gestureHandled = false;
  const onWheel = (event) => {
    if (Math.abs(event.deltaX) <= Math.abs(event.deltaY)) return;
    event.preventDefault();
    clearTimeout(gestureEnd);
    gestureEnd = setTimeout(() => {
      gestureHandled = false;
    }, 200);
    if (gestureHandled || Math.abs(event.deltaX) < WHEEL_THRESHOLD) return;
    gestureHandled = true;
    go(event.deltaX > 0 ? 1 : -1);
  };
  track.addEventListener('wheel', onWheel, { passive: false });
  strip.addEventListener('wheel', onWheel, { passive: false });

  window.addEventListener('resize', () => render(false));
  render(false);
}
