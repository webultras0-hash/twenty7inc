document.querySelectorAll('.lead-form').forEach((form) => {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    const status = form.querySelector('.form-status');
    if (button.disabled) return;
    button.disabled = true;
    status.hidden = true;
    try {
      const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
      const result = await response.json();
      if (response.ok && result.ok) {
        window.location.assign('/ad/thank-you/');
        return;
      }
      status.textContent = result.message || 'Please try again.';
    } catch {
      status.textContent = 'Unable to send your enquiry. Please try again or call +91 99537 20444.';
    }
    status.hidden = false;
    button.disabled = false;
  });
});
