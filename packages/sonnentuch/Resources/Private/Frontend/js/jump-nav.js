// Scroll spy: the jump navigation link of the section in view gets aria-current (styled in the markup).
// A section counts as in view once its top has passed its scroll margin, i.e. where a jump would land.
// Before the first section that one is marked (Figma «Sprungnavigation» on load); at the page end the last,
// since short last sections never reach the top.

export function initJumpNav() {
  const nav = document.querySelector('[data-jump-nav]');
  if (!nav) return;

  const links = [...nav.querySelectorAll('a[href^="#"]')];
  const sections = links.map((link) => document.getElementById(link.hash.slice(1)));

  const update = () => {
    const atEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 1;
    let current = 0;
    sections.forEach((section, index) => {
      const margin = parseFloat(getComputedStyle(section).scrollMarginTop);
      if (section.getBoundingClientRect().top <= margin + 1) current = index;
    });
    if (atEnd) current = sections.length - 1;
    if (current === previous) return;
    previous = current;
    links.forEach((link, index) => link.setAttribute('aria-current', String(index === current)));
    revealLink(links[current]);
  };

  // On small screens the row scrolls sideways; centre the active link so it stays visible.
  // The first link goes back to the start, otherwise the «Direkt zu» label stays cut off.
  // Not scrollIntoView: that would also scroll the page vertically.
  const row = links[0].closest('[data-jump-nav-row]');
  const revealLink = (link) => {
    if (link === links[0]) return row.scrollTo({ left: 0 });
    const offset = link.getBoundingClientRect().left - row.getBoundingClientRect().left + row.scrollLeft;
    row.scrollTo({ left: offset - (row.clientWidth - link.offsetWidth) / 2 });
  };
  let previous = -1;

  let frame = 0;
  const schedule = () => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(update);
  };
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule);
  update();
}
