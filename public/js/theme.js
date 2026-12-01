/* Runs in <head> so the saved/system palette is applied before first paint. */
(() => {
  const key = 'laundrycard.theme';
  const root = document.documentElement;
  const system = window.matchMedia('(prefers-color-scheme: dark)');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const valid = value => value === 'dark' || value === 'light';
  let preference = null;
  try { const saved = localStorage.getItem(key); preference = valid(saved) ? saved : null; } catch {}
  let desired = preference || (system.matches ? 'dark' : 'light');
  let transition = null;
  let revision = 0;

  function apply(theme) {
    root.dataset.theme = theme;
    document.querySelector('#app-theme-color')?.setAttribute('content', theme === 'dark' ? '#16171d' : '#f1f0f2');
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      const label = `Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`;
      button.setAttribute('aria-label', label);
      button.querySelector('[data-theme-label]').textContent = label;
      button.hidden = false;
    });
  }
  apply(desired);

  function change(theme, button) {
    desired = theme;
    const version = ++revision;
    const previous = transition;
    transition = null;
    previous?.skipTransition();
    root.classList.remove('theme-revealing');
    // Rapid presses always honor the latest choice, without overlapping reveals.
    if (previous || !button || motion.matches || !document.startViewTransition || document.hidden) {
      apply(theme);
      return;
    }
    const bounds = button.getBoundingClientRect();
    const x = bounds.left + bounds.width / 2;
    const y = bounds.top + bounds.height / 2;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    root.style.setProperty('--theme-x', `${x}px`);
    root.style.setProperty('--theme-y', `${y}px`);
    root.style.setProperty('--theme-radius', `${Math.ceil(radius)}px`);
    root.classList.add('theme-revealing');
    try {
      transition = document.startViewTransition(() => { if (version === revision) apply(theme); });
      transition.ready.catch(() => {});
      transition.finished.catch(() => {}).finally(() => {
        if (version !== revision) return;
        transition = null;
        root.classList.remove('theme-revealing');
      });
    } catch {
      transition = null;
      root.classList.remove('theme-revealing');
      apply(theme);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    apply(desired);
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      button.addEventListener('click', () => {
        preference = desired === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(key, preference); } catch {}
        change(preference, button);
      });
    });
  }, {once: true});
  system.addEventListener('change', () => { if (!preference) change(system.matches ? 'dark' : 'light'); });
  window.addEventListener('storage', event => {
    if (event.key !== key && event.key !== null) return;
    preference = valid(event.newValue) ? event.newValue : null;
    change(preference || (system.matches ? 'dark' : 'light'));
  });
  window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    try { const saved = localStorage.getItem(key); preference = valid(saved) ? saved : null; } catch {}
    change(preference || (system.matches ? 'dark' : 'light'));
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden && transition) change(desired);
  });
  motion.addEventListener('change', () => { if (motion.matches && transition) change(desired); });
})();
