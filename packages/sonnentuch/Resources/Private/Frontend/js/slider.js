// Scroll-snap slider: the track scrolls natively (touch, trackpad, keyboard focus);
// this module adds the arrow buttons, the progress bar and dragging with the mouse.

// Below this distance a mouse press counts as a click on the tile, above it as a drag.
const DRAG_THRESHOLD = 5;

function enableMouseDrag(track, nearestStop) {
  let pointerId = null;
  let startX = 0;
  let startScroll = 0;
  let dragged = false;

  track.addEventListener('pointerdown', (event) => {
    // Touch and pen scroll natively; only the mouse needs help.
    if (event.pointerType !== 'mouse' || event.button !== 0) return;
    pointerId = event.pointerId;
    startX = event.clientX;
    startScroll = track.scrollLeft;
    dragged = false;
  });

  track.addEventListener('pointermove', (event) => {
    if (event.pointerId !== pointerId) return;
    const distance = event.clientX - startX;
    if (!dragged && Math.abs(distance) > DRAG_THRESHOLD) {
      dragged = true;
      track.setPointerCapture(pointerId);
      // Turns off snapping and smooth scrolling in CSS, otherwise the track fights the mouse.
      track.toggleAttribute('data-dragging', true);
    }
    if (dragged) track.scrollLeft = startScroll - distance;
  });

  const end = (event) => {
    if (event.pointerId !== pointerId) return;
    pointerId = null;
    if (!dragged) return;
    track.toggleAttribute('data-dragging', false);
    // Snapping is back on; scroll to the nearest tile explicitly, browsers do not re-snap reliably.
    track.scrollTo({ left: nearestStop(track.scrollLeft) });
  };
  track.addEventListener('pointerup', end);
  track.addEventListener('pointercancel', end);

  // A drag must not open the tile the mouse was released on.
  track.addEventListener('click', (event) => {
    if (!dragged) return;
    event.preventDefault();
    event.stopPropagation();
    dragged = false;
  }, true);

  // Prevents the browser from dragging the image or link as a ghost picture.
  track.addEventListener('dragstart', (event) => event.preventDefault());
}

// The progress bar works like a scrollbar: a click moves the dark part there, dragging moves it along.
function enableBarControl(bar, thumb, track, nearestStop) {
  let pointerId = null;
  let startX = 0;
  let grab = 0;
  let dragged = false;

  // Scroll position at which the dark part sits under the pointer (held where it was grabbed).
  const scrollFor = (clientX) => {
    const rect = bar.getBoundingClientRect();
    const ratio = (clientX - rect.left - grab) / (rect.width - thumb.offsetWidth);
    return Math.min(1, Math.max(0, ratio)) * (track.scrollWidth - track.clientWidth);
  };

  bar.addEventListener('pointerdown', (event) => {
    if (event.button !== 0) return;
    pointerId = event.pointerId;
    startX = event.clientX;
    dragged = false;
    bar.setPointerCapture(pointerId);
    const thumbRect = thumb.getBoundingClientRect();
    const onThumb = event.clientX >= thumbRect.left && event.clientX <= thumbRect.right;
    grab = onThumb ? event.clientX - thumbRect.left : thumb.offsetWidth / 2;
  });

  bar.addEventListener('pointermove', (event) => {
    if (event.pointerId !== pointerId) return;
    if (!dragged && Math.abs(event.clientX - startX) > DRAG_THRESHOLD) {
      dragged = true;
      track.toggleAttribute('data-dragging', true);
    }
    if (dragged) track.scrollLeft = scrollFor(event.clientX);
  });

  bar.addEventListener('pointerup', (event) => {
    if (event.pointerId !== pointerId) return;
    pointerId = null;
    track.toggleAttribute('data-dragging', false);
    track.scrollTo({ left: nearestStop(scrollFor(event.clientX)) });
  });

  bar.addEventListener('pointercancel', (event) => {
    if (event.pointerId !== pointerId) return;
    pointerId = null;
    track.toggleAttribute('data-dragging', false);
    track.scrollTo({ left: nearestStop(track.scrollLeft) });
  });
}

export function initSliders() {
  for (const root of document.querySelectorAll('[data-slider]')) {
    const track = root.querySelector('[data-slider-track]');
    const prev = root.querySelector('[data-slider-prev]');
    const next = root.querySelector('[data-slider-next]');
    const progress = root.querySelector('[data-slider-progress]');
    const scrollbar = root.querySelector('[data-slider-scrollbar]');
    const arrows = root.querySelector('[data-slider-arrows]');
    const items = track.children;

    // One step = distance between two tiles, so gap and tile width come from the CSS.
    const step = () => items[1].offsetLeft - items[0].offsetLeft;
    const nearestStop = (left) => {
      const max = track.scrollWidth - track.clientWidth;
      return Math.min(max, Math.round(left / step()) * step());
    };

    prev.addEventListener('click', () => track.scrollBy({ left: -step() }));
    next.addEventListener('click', () => track.scrollBy({ left: step() }));
    enableMouseDrag(track, nearestStop);
    enableBarControl(root.querySelector('[data-slider-bar]'), progress, track, nearestStop);

    const update = () => {
      const max = track.scrollWidth - track.clientWidth;
      scrollbar.hidden = max <= 0;
      arrows.hidden = max <= 0;
      const ratio = max > 0 ? track.scrollLeft / max : 0;
      // The bar is 1/n wide; translate in its own widths so it ends flush at 100%.
      progress.style.translate = `${ratio * (items.length - 1) * 100}% 0`;
      prev.disabled = track.scrollLeft <= 1;
      next.disabled = track.scrollLeft >= max - 1;
    };

    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  }
}
