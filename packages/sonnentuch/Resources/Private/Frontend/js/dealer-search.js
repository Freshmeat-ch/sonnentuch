// Dealer search, step 1: «Suchen» shows place and number of dealers without a reload (Figma 2/4), then the button
// reads «Weiter» (its server label; without JS it goes straight on), stands below the result and leads to the contact
// data. A changed postcode takes the result away and puts «Suchen» back next to the field. Unknown postcode: the
// message of the form definition below the field. Failed request: the form submits as without JS, and the server
// validation answers.

import { showFieldError } from './form-validation.js';

// Error code of the DealerPostcode validator (PostcodeValidator).
const UNKNOWN_POSTCODE = 1796036200;

export function initDealerSearch() {
  const result = document.querySelector('[data-dealer-count]');
  if (!result) return;

  const form = result.closest('form');
  const input = form.querySelector('input[name$="[postcode]"]');
  const box = result.querySelector('[data-dealer-count-box]');
  const button = form.querySelector('button[name$="[__currentPage]"]');
  const searchSlot = button.parentElement;
  const nextSlot = result.querySelector('[data-dealer-count-next]');
  const nextLabel = button.textContent;

  // Moving the button out of the document drops its focus; keep it for keyboard users.
  const moveButton = (from, to) => {
    const focused = document.activeElement === button;
    to.append(button);
    from.hidden = true;
    to.hidden = false;
    if (focused) button.focus();
  };
  let submitWithoutCount = false;

  const showSearch = () => {
    box.hidden = true;
    button.textContent = result.dataset.searchLabel;
    if (button.parentElement !== searchSlot) moveButton(nextSlot, searchSlot);
  };
  showSearch();
  // A changed postcode needs a new count.
  input.addEventListener('input', showSearch);

  form.addEventListener('submit', async (event) => {
    if (submitWithoutCount || !box.hidden) return;
    event.preventDefault();
    const submitter = event.submitter;

    let data = null;
    try {
      const response = await fetch(`${result.dataset.url}?postcode=${encodeURIComponent(input.value)}`);
      if (response.status === 404) {
        showFieldError(input, UNKNOWN_POSTCODE);
        input.focus();
        return;
      }
      if (response.ok) data = await response.json();
    } catch (error) {
      console.error('Dealer count failed, submitting without it.', error);
    }
    if (!data) {
      submitWithoutCount = true;
      form.requestSubmit(submitter);
      return;
    }

    input.value = `${data.postcode} ${data.place}`;
    box.querySelectorAll('[data-dealer-count-number]').forEach((element) => {
      element.textContent = data.count;
    });
    box.querySelector('[data-dealer-count-radius]').textContent = data.radius;
    box.querySelector('[data-dealer-count-found]').hidden = data.count === 0;
    box.querySelector('[data-dealer-count-none]').hidden = data.count !== 0;
    box.hidden = false;
    button.textContent = nextLabel;
    moveButton(searchSlot, nextSlot);
  });
}
