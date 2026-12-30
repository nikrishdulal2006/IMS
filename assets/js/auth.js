(() => {
  const passwordToggles = document.querySelectorAll('[data-password-toggle]');

  passwordToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
      const input = document.getElementById(toggle.getAttribute('aria-controls'));
      if (!(input instanceof HTMLInputElement)) return;

      const showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      toggle.textContent = showing ? 'Hide' : 'Show';
      toggle.setAttribute('aria-label', `${showing ? 'Hide' : 'Show'} ${input.name.replace(/_/g, ' ')}`);
    });
  });

  document.querySelectorAll('form').forEach((form) => {
    const password = form.querySelector('#password-register, #password-reset');
    const confirmation = form.querySelector('#confirm-register, #confirm-reset');

    const validatePasswords = () => {
      if (password instanceof HTMLInputElement) {
        const valid = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(password.value);
        password.setCustomValidity(password.value && !valid ? 'Use 8+ characters with uppercase, lowercase, a number, and an allowed special character.' : '');
        password.setAttribute('aria-invalid', password.validity.valid ? 'false' : 'true');
      }

      if (confirmation instanceof HTMLInputElement && password instanceof HTMLInputElement) {
        const matches = !confirmation.value || confirmation.value === password.value;
        confirmation.setCustomValidity(matches ? '' : 'Passwords do not match.');
        confirmation.setAttribute('aria-invalid', confirmation.validity.valid ? 'false' : 'true');
      }
    };

    if (password instanceof HTMLInputElement) password.addEventListener('input', validatePasswords);
    if (confirmation instanceof HTMLInputElement) confirmation.addEventListener('input', validatePasswords);

    form.addEventListener('submit', (event) => {
      validatePasswords();
      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
        return;
      }

      const button = form.querySelector('[data-submit-button]');
      if (button instanceof HTMLButtonElement) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Please wait...';
      }
    });
  });
})();
