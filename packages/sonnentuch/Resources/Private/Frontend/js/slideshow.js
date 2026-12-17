// Crossfading images or a looping video (hero, photo arc): they move only while on screen.
// The pause button stops them; with reduced motion they never start and only the first image or the poster shows.

const INTERVAL = 5000;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Calls start while the element is on screen, not paused and motion is allowed, stop otherwise.
function whileMoving(root, element, start, stop) {
  const toggle = root.querySelector('[data-slideshow-toggle]');
  let onScreen = false;

  const update = () => {
    const paused = toggle.getAttribute('aria-pressed') === 'true';
    if (onScreen && !paused && !reducedMotion.matches) start();
    else stop();
  };

  toggle.addEventListener('click', () => {
    toggle.setAttribute('aria-pressed', String(toggle.getAttribute('aria-pressed') !== 'true'));
    update();
  });
  // The element, not the root: in the hero the root is display: contents and has no box.
  new IntersectionObserver(([entry]) => {
    onScreen = entry.isIntersecting;
    update();
  }).observe(element);
  reducedMotion.addEventListener('change', update);
}

function initImages(root) {
  const slides = [...root.querySelectorAll('[data-slide]')];
  let current = 0;
  let timer = null;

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

  slides[0].toggleAttribute('data-active', true);
  root.toggleAttribute('data-running', true);
  prepare(1);

  whileMoving(
    root,
    slides[0],
    () => {
      clearInterval(timer);
      timer = setInterval(advance, INTERVAL);
    },
    () => clearInterval(timer),
  );
}

// preload="none": the video only loads once it is first played.
function initVideo(root, video) {
  whileMoving(
    root,
    video,
    () => video.play(),
    () => video.pause(),
  );
}

export function initSlideshows() {
  document.querySelectorAll('[data-slideshow]').forEach((root) => {
    const video = root.querySelector('video');
    if (video) initVideo(root, video);
    else initImages(root);
  });
}
