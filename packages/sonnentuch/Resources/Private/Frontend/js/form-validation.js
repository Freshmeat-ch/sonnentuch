// Inline validation of EXT:form forms: the browser checks (required, type="email"), the message comes from the form
// definition (validationErrorMessages, rendered as data-error-messages by Field.fluid.html) and stands below the field like a
// server error. A field is checked when left after typing, and live again once it shows an error. The server validation stays.

// Error codes of the EXT:form validators NotEmpty and EmailAddress.
const CODES = { valueMissing: 1221560910, typeMismatch: 1221559976 };

const errorElement = (field) => document.getElementById(`${field.id}-errors`);

export function showFieldError(field, code) {
  const error = errorElement(field);
  const messages = JSON.parse(error.dataset.errorMessages || '[]') ?? [];
  const message = messages.find((entry) => entry.code === code)?.message;
  if (!message) throw new Error(`No message for error code ${code} on #${field.id} in the form definition.`);
  error.textContent = message;
  error.hidden = false;
  field.setAttribute('aria-invalid', 'true');
  field.setAttribute('aria-describedby', error.id);
}

function clearFieldError(field) {
  const error = errorElement(field);
  error.hidden = true;
  error.textContent = '';
  field.removeAttribute('aria-invalid');
  field.removeAttribute('aria-describedby');
}

function validate(field) {
  const failed = Object.keys(CODES).find((state) => field.validity[state]);
  if (failed) showFieldError(field, CODES[failed]);
  else clearFieldError(field);
  return !failed;
}

export function initFormValidation() {
  document.querySelectorAll('form:has([data-error-messages])').forEach((form) => {
    const fields = [...form.elements].filter((field) => field.willValidate && field.id && errorElement(field)?.dataset.errorMessages);
    if (!fields.length) return;
    form.noValidate = true;

    fields.forEach((field) => {
      let edited = false;
      field.addEventListener('input', () => {
        edited = true;
        if (field.hasAttribute('aria-invalid')) validate(field);
      });
      field.addEventListener('blur', () => {
        if (edited) validate(field);
      });
    });

    // Capture, so an invalid form stops before other submit handlers (dealer-search.js) run.
    form.addEventListener('submit', (event) => {
      const invalid = fields.filter((field) => !validate(field));
      if (!invalid.length) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      invalid[0].focus();
    }, { capture: true });
  });
}
