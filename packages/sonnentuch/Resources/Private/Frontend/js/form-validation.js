// Inline validation of EXT:form forms: the browser checks (required, type="email"), the message comes from the form
// definition (validationErrorMessages, rendered as data-error-messages by Field.fluid.html) and stands below the field like a
// server error. A field is checked when left after typing, and live again once it shows an error. The server validation stays.
// Checkbox groups (MultiCheckbox) with data-required need one ticked box; the browser's required would demand all of them.

// Error codes of the EXT:form validators NotEmpty and EmailAddress.
const CODES = { valueMissing: 1221560910, typeMismatch: 1221559976 };

const errorElement = (id) => document.getElementById(`${id}-errors`);

function showError(id, controls, code) {
  const error = errorElement(id);
  const messages = JSON.parse(error.dataset.errorMessages || '[]') ?? [];
  const message = messages.find((entry) => entry.code === code)?.message;
  if (!message) throw new Error(`No message for error code ${code} on #${id} in the form definition.`);
  error.textContent = message;
  error.hidden = false;
  controls.forEach((control) => {
    control.setAttribute('aria-invalid', 'true');
    control.setAttribute('aria-describedby', error.id);
  });
}

function clearError(id, controls) {
  const error = errorElement(id);
  error.hidden = true;
  error.textContent = '';
  controls.forEach((control) => {
    control.removeAttribute('aria-invalid');
    control.removeAttribute('aria-describedby');
  });
}

export const showFieldError = (field, code) => showError(field.id, [field], code);

// A field, or a checkbox group (its element carries the id of the error element).
function unitFor(element) {
  if (element.matches('input, select, textarea')) {
    return { id: element.id, controls: [element], failed: () => Object.keys(CODES).find((state) => element.validity[state]) };
  }
  const controls = [...element.querySelectorAll('input[type="checkbox"]')];
  const required = element.hasAttribute('data-required');
  return { id: element.id, controls, failed: () => (required && !controls.some((box) => box.checked) ? 'valueMissing' : undefined) };
}

function validate(unit) {
  const failed = unit.failed();
  if (failed) showError(unit.id, unit.controls, CODES[failed]);
  else clearError(unit.id, unit.controls);
  return !failed;
}

export function initFormValidation() {
  document.querySelectorAll('form:has([data-error-messages])').forEach((form) => {
    const units = [...form.querySelectorAll('[data-error-messages]')]
      .map((error) => document.getElementById(error.id.replace(/-errors$/, '')))
      .filter((element) => element && (element.willValidate || element.querySelector('input[type="checkbox"]')))
      .map(unitFor);
    if (!units.length) return;
    form.noValidate = true;

    units.forEach((unit) => {
      let edited = false;
      unit.controls.forEach((control) => {
        control.addEventListener('input', () => {
          edited = true;
          if (control.hasAttribute('aria-invalid')) validate(unit);
        });
        // Focus moves to the next box of a group before the click ticks it: checking then would flash the error.
        control.addEventListener('blur', (event) => {
          if (edited && !unit.controls.includes(event.relatedTarget)) validate(unit);
        });
      });
    });

    // Capture, so an invalid form stops before other submit handlers (dealer-search.js) run.
    form.addEventListener('submit', (event) => {
      const invalid = units.filter((unit) => !validate(unit));
      if (!invalid.length) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      invalid[0].controls[0].focus();
    }, { capture: true });
  });
}
