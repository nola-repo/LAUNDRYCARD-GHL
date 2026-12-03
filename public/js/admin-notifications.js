(() => {
  const center = document.querySelector('[data-notification-center]');
  if (!center) return;

  const toggle = center.querySelector('[data-notification-toggle]');
  const drawer = center.querySelector('[data-notification-drawer]');
  const closeButton = center.querySelector('[data-notification-close]');
  if (!toggle || !drawer) return;

  const setOpen = open => {
    drawer.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
  };

  toggle.addEventListener('click', () => setOpen(drawer.hidden));
  closeButton?.addEventListener('click', () => {
    setOpen(false);
    toggle.focus();
  });

  document.addEventListener('click', event => {
    if (!center.contains(event.target)) setOpen(false);
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !drawer.hidden) {
      setOpen(false);
      toggle.focus();
    }
  });
})();
