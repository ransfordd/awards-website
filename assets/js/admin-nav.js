(() => {
  const nav = document.querySelector('.admin-nav');
  if (!nav) {
    return;
  }

  nav.classList.add('has-nav-controller');

  let toggle = document.querySelector('.admin-nav-toggle');
  if (!toggle) {
    toggle = document.createElement('button');
    toggle.className = 'admin-nav-toggle';
    toggle.type = 'button';
    toggle.setAttribute('aria-label', 'Toggle navigation');
    toggle.setAttribute('aria-expanded', 'false');
    const bar = document.createElement('span');
    toggle.appendChild(bar);

    const firstChild = nav.firstElementChild;
    if (firstChild) {
      nav.insertBefore(toggle, firstChild);
    } else {
      nav.appendChild(toggle);
    }
  }

  const setOpenState = (isOpen) => {
    nav.classList.toggle('is-open', isOpen);
    toggle.setAttribute('aria-expanded', String(isOpen));
  };

  toggle.addEventListener('click', () => {
    const isOpen = !nav.classList.contains('is-open');
    setOpenState(isOpen);
  });

  nav.querySelectorAll('.admin-nav-links a').forEach((link) => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 900) {
        setOpenState(false);
      }
    });
  });

  const handleResize = () => {
    if (window.innerWidth > 900) {
      setOpenState(false);
    }
  };

  window.addEventListener('resize', handleResize);
  handleResize();
})();

