(() => {
  document.querySelectorAll('[data-access-form]').forEach(form => {
    const submitButton = form.querySelector('[data-access-submit]');
    const submitLabel = submitButton?.querySelector('span');
    const defaultLabel = submitLabel?.textContent || '';
    const status = form.querySelector('[data-access-status]');
    const password = form.querySelector('input[name="password"]');
    const confirmation = form.querySelector('input[name="password_confirmation"]');
    const originalDescriptions = new Map(
      [...form.querySelectorAll('input[required], textarea[required]')]
        .map(field => [field, field.getAttribute('aria-describedby') || ''])
    );

    const messageFor = field => {
      if (field.validity.valueMissing) return 'Complete this field.';
      if (field.type === 'email' && field.validity.typeMismatch) return 'Enter a valid email address.';
      if (field.validity.tooShort) return 'Use at least ' + field.minLength + ' characters.';
      if (field === confirmation && password?.value !== confirmation.value) return 'The passwords do not match.';
      return '';
    };

    const updateError = field => {
      const error = document.getElementById(field.dataset.error);
      const message = messageFor(field);
      field.setAttribute('aria-invalid', String(Boolean(message)));
      field.setCustomValidity(message);

      if (error) {
        error.textContent = message;
        error.hidden = !message;
        const descriptions = (originalDescriptions.get(field) || '')
          .split(/\s+/)
          .filter(id => id && id !== error.id);
        if (message) descriptions.push(error.id);
        if (descriptions.length) field.setAttribute('aria-describedby', [...new Set(descriptions)].join(' '));
        else field.removeAttribute('aria-describedby');
      }

      return message;
    };

    form.querySelectorAll('input[required], textarea[required]').forEach(field => {
      field.addEventListener('input', () => {
        updateError(field);
        if (field === password && confirmation?.value) updateError(confirmation);
      });
      field.addEventListener('blur', () => updateError(field));
    });
    form.querySelector('[aria-invalid="true"]')?.focus();

    form.addEventListener('submit', event => {
      const invalidField = [...form.querySelectorAll('input[required], textarea[required]')]
        .find(field => Boolean(updateError(field)));

      if (invalidField) {
        event.preventDefault();
        invalidField.focus();
        return;
      }

      if (submitButton) {
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
      }
      if (submitLabel) submitLabel.textContent = submitButton.dataset.busyLabel || 'Sending…';
      if (status) status.textContent = form.dataset.busyMessage || 'Please wait while we finish.';
    });

    window.addEventListener('pageshow', () => {
      if (!submitButton) return;
      submitButton.disabled = false;
      submitButton.removeAttribute('aria-busy');
      if (submitLabel) submitLabel.textContent = defaultLabel;
      if (status) status.textContent = '';
    });
  });

  document.querySelectorAll('[data-password-toggle]').forEach(button => {
    const targetSelector = button.dataset.passwordTarget;
    const field = targetSelector ? document.querySelector(targetSelector) : document.getElementById('password');
    if (!field) return;

    button.addEventListener('click', () => {
      const reveal = field.type === 'password';
      field.type = reveal ? 'text' : 'password';
      button.textContent = reveal ? 'Hide' : 'Show';
      button.setAttribute('aria-label', (reveal ? 'Hide ' : 'Show ') + (field.name === 'password_confirmation' ? 'confirmation password' : 'password'));
      button.setAttribute('aria-pressed', String(reveal));
    });
  });
})();
