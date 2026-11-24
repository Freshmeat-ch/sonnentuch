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

  // On small screens the row scrolls sideways; the active link moves to the left page margin, so the cut-off
  // next link shows that the row goes on (design).
  // Not scrollIntoView: that would also scroll the page vertically.
  const row = links[0].closest('[data-jump-nav-row]');
  const revealLink = (link) => {
    const offset = link.getBoundingClientRect().left - row.getBoundingClientRect().left + row.scrollLeft;
    row.scrollTo({ left: offset - parseFloat(getComputedStyle(row).paddingLeft) });
  };
  let previous = -1;

  // The label hides as soon as the row has to scroll: the active link moving left would leave it half cut off.
  // Measured with the label shown, otherwise hiding it could make everything fit and flip back.
  const label = nav.querySelector('[data-jump-nav-label]');
  const fitLabel = () => {
    label.hidden = false;
    label.hidden = row.scrollWidth > row.clientWidth;
  };

  let frame = 0;
  const schedule = () => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(update);
  };
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', () => {
    fitLabel();
    previous = -1;
    schedule();
  });
  fitLabel();
  update();
}
