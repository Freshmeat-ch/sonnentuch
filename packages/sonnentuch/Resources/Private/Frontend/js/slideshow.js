// Crossfading images (hero, photo arc): the next image every few seconds while the slideshow is on screen.
// The pause button stops it; with reduced motion it never starts and only the first image shows.

const INTERVAL = 5000;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function initSlideshow(root) {
  const slides = [...root.querySelectorAll('[data-slide]')];
  const toggle = root.querySelector('[data-slideshow-toggle]');
  let current = 0;
  let timer = null;
  let onScreen = false;

  // Shows the slide, which starts loading its lazy image; one step ahead, so it is there when its turn comes.
  const prepare = (index) => slides[index].toggleAttribute('data-ready', true);

  const advance = () => {
    const next = (current + 1) % slides.length;
    // Not loaded yet (slow connection): keep the current image for another round rather than fade to nothing.
    if (!slides[next].complete) return;
    slides[current].toggleAttribute('data-active', false);
    slides[next].toggleAttribute('data-active', true);
    current = next;
    prepare((current + 1) % slides.length);
  };

  const update = () => {
    clearInterval(timer);
    const paused = toggle.getAttribute('aria-pressed') === 'true';
    timer = onScreen && !paused && !reducedMotion.matches ? setInterval(advance, INTERVAL) : null;
  };

  slides[0].toggleAttribute('data-active', true);
  root.toggleAttribute('data-running', true);
  prepare(1);

  toggle.addEventListener('click', () => {
    toggle.setAttribute('aria-pressed', String(toggle.getAttribute('aria-pressed') !== 'true'));
    update();
  });
  // The first slide, not the root: in the hero the root is display: contents and has no box.
  new IntersectionObserver(([entry]) => {
    onScreen = entry.isIntersecting;
    update();
  }).observe(slides[0]);
  reducedMotion.addEventListener('change', update);
}

export function initSlideshows() {
  document.querySelectorAll('[data-slideshow]').forEach(initSlideshow);
}
