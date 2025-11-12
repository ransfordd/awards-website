// Contact form handling
(function(){
  const form = document.getElementById('contact-form');
  if (!form) return;

  const submitBtn = document.getElementById('contact-submit');
  const statusEl = document.getElementById('contact-status');
  const nameInput = document.getElementById('contact-name');
  const emailInput = document.getElementById('contact-email');
  const subjectInput = document.getElementById('contact-subject');
  const messageInput = document.getElementById('contact-message');
  const typeSelect = document.getElementById('contact-type');

  const api = (path) => `api/${path}`;

  function setStatus(msg, isError = false, isSuccess = false) {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = 'form-status';
    if (isError) {
      statusEl.classList.add('error');
    } else if (isSuccess) {
      statusEl.classList.add('success');
    }
  }

  function setLoading(loading) {
    if (submitBtn) {
      submitBtn.disabled = loading;
      if (loading) {
        submitBtn.querySelector('.btn-text').textContent = 'Sending...';
      } else {
        submitBtn.querySelector('.btn-text').textContent = 'Send Message';
      }
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Basic validation
    if (!nameInput.value.trim() || !emailInput.value.trim() || !messageInput.value.trim()) {
      setStatus('Please fill in all required fields.', true);
      return;
    }

    if (!emailInput.value.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
      setStatus('Please enter a valid email address.', true);
      return;
    }

    setLoading(true);
    setStatus('');

    try {
      const data = {
        name: nameInput.value.trim(),
        email: emailInput.value.trim(),
        subject: subjectInput.value.trim(),
        message: messageInput.value.trim(),
        contact_type: typeSelect.value
      };

      const res = await fetch(api('contact.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
      });

      const result = await res.json();

      if (!res.ok || result.error) {
        throw new Error(result.error || 'Failed to send message');
      }

      // Success
      setStatus(result.message || 'Thank you! Your message has been sent successfully.', false, true);
      form.reset();
      
      // Scroll to status message
      statusEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (err) {
      console.error('Contact form error:', err);
      setStatus(err.message || 'Failed to send message. Please try again or contact us directly.', true);
    } finally {
      setLoading(false);
    }
  });
})();

