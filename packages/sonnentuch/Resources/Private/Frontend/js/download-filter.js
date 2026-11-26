// Search field of the download lists (partial Download/Filter): filters files and drawings while typing.
// Every word must occur in the entry or in the title of a folder above it, so «lero ii» finds the
// drawings of the folder «Lero II». Folders with hits open at once (no slide), the others hide.
// An empty field brings the accordion back as it was.

const normalize = (text) => text.toLocaleLowerCase('de').replace(/\s+/g, ' ').trim();

export function initDownloadFilters() {
  for (const scope of document.querySelectorAll('[data-download-filter]')) {
    const field = scope.querySelector('[data-download-filter-field]');
    const input = field.querySelector('[data-download-filter-input]');
    const empty = field.querySelector('[data-download-filter-empty]');
    const folders = [...scope.querySelectorAll('details')];
    const entries = [...scope.querySelectorAll('[data-download-item]')].map((item) => ({
      item,
      text: normalize([item.textContent, ...folderTitles(item, scope)].join(' ')),
    }));
    let before = null;

    field.hidden = false;
    input.addEventListener('input', () => {
      const words = normalize(input.value).split(' ').filter(Boolean);
      if (!words.length) {
        if (before) restore(before);
        before = null;
        return;
      }
      if (!before) before = folders.map((details) => ({ details, open: details.open, name: details.getAttribute('name') }));
      // Entries sharing a name close each other, but several folders may hold hits.
      folders.forEach((details) => details.removeAttribute('name'));

      let hits = 0;
      for (const { item, text } of entries) {
        item.hidden = !words.every((word) => text.includes(word));
        if (!item.hidden) hits++;
      }
      for (const details of folders) {
        const hasHits = details.querySelector('[data-download-item]:not([hidden])') !== null;
        details.hidden = !hasHits;
        details.open = hasHits;
      }
      empty.hidden = hits > 0;
    });

    function restore(state) {
      entries.forEach(({ item }) => { item.hidden = false; });
      // Open states first, the names after: with the names back, opening one would close the others.
      for (const { details, open } of state) {
        details.hidden = false;
        details.open = open;
      }
      for (const { details, name } of state) {
        if (name !== null) details.setAttribute('name', name);
      }
      empty.hidden = true;
    }
  }
}

function folderTitles(item, scope) {
  const titles = [];
  for (let details = item.closest('details'); details && scope.contains(details); details = details.parentElement.closest('details')) {
    titles.push(details.querySelector('summary').textContent);
  }
  return titles;
}
