// Animated <details> accordions: the content slides open and closed instead of appearing at once.
// Without JS or with reduced motion the native behaviour stays.
//
// Grouped entries (same «name») normally close each other instantly. To let the other entry slide closed,
// the opening entry drops its name while the others close and gets it back afterwards.

const DURATION = 300;
const EASING = 'ease-out';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const running = new WeakMap();

export function initAccordions() {
  for (const details of document.querySelectorAll('[data-accordion]')) {
    details.querySelector('summary').addEventListener('click', (event) => {
      if (reducedMotion.matches) return;
      event.preventDefault();
      if (details.open && !running.get(details)?.closing) close(details);
      else open(details);
    });
  }
}

const contentOf = (details) => details.querySelector('summary').nextElementSibling;

// Starts from the current height, so a click during an animation reverses it smoothly.
function animate(details, closing, from, to) {
  const content = contentOf(details);
  running.get(details)?.animation.cancel();
  content.style.overflow = 'hidden';
  const animation = content.animate([{ height: `${from}px` }, { height: `${to(content)}px` }], { duration: DURATION, easing: EASING });
  running.set(details, { animation, closing });
  return animation.finished.then(() => {
    content.style.overflow = '';
    running.delete(details);
  }, () => {});
}

function close(details) {
  return animate(details, true, contentOf(details).getBoundingClientRect().height, () => 0).then(() => {
    if (!running.has(details)) details.open = false;
  });
}

function open(details) {
  const name = details.name;
  const others = name
    ? [...document.querySelectorAll(`details[name="${name}"][open]`)].filter((other) => other !== details)
    : [];
  // A closed entry renders no content, so its height is 0 until it opens.
  const from = details.open ? contentOf(details).getBoundingClientRect().height : 0;
  if (others.length) details.removeAttribute('name');
  details.open = true;
  animate(details, false, from, (content) => content.scrollHeight);
  Promise.all(others.map(close)).then(() => {
    if (name) details.name = name;
  });
}
