(() => {
  const center = document.querySelector('[data-notification-center]');
  if (!center) return;

  const toggle = center.querySelector('[data-notification-toggle]');
  const drawer = center.querySelector('[data-notification-drawer]');
  const closeButton = center.querySelector('[data-notification-close]');
  const content = center.querySelector('[data-notification-content]');
  const summary = center.querySelector('[data-notification-summary]');
  if (!toggle || !drawer || !content || !summary) return;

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

  let latestId = center.dataset.latestId || '';
  let unreadCount = Number(center.dataset.unreadCount || 0);
  let totalCount = Number(center.dataset.totalCount || 0);
  let latestUpdatedAt = center.dataset.latestUpdatedAt || '';
  let polling = false;
  let ringTimeout;

  const updateBadge = count => {
    let badge = toggle.querySelector('[data-notification-count]');
    toggle.classList.toggle('has-unread', count > 0);
    toggle.setAttribute('aria-label', `Notifications${count ? `, ${count} unread` : ''}`);

    if (count > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'notification-count';
        badge.setAttribute('aria-hidden', 'true');
        badge.dataset.notificationCount = '';
        toggle.append(badge);
      }
      badge.textContent = count > 99 ? '99+' : String(count);
    } else {
      badge?.remove();
    }
  };

  const refresh = async () => {
    if (polling || document.hidden) return;
    polling = true;

    try {
      const response = await fetch(center.dataset.feedUrl, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
      });
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;

      const state = await response.json();
      const nextUnreadCount = Number(state.unread_count || 0);
      const nextTotalCount = Number(state.total_count || 0);
      const nextLatestId = state.latest_id || '';
      const nextLatestUpdatedAt = state.latest_updated_at || '';
      const changed = nextUnreadCount !== unreadCount || nextTotalCount !== totalCount || nextLatestId !== latestId || nextLatestUpdatedAt !== latestUpdatedAt;

      if (changed) {
        const oldList = content.querySelector('.notification-list');
        const scrollTop = oldList?.scrollTop || 0;
        content.innerHTML = state.content_html;
        const newList = content.querySelector('.notification-list');
        if (newList) newList.scrollTop = scrollTop;

        if (nextUnreadCount > unreadCount || (nextLatestId && nextLatestId !== latestId)) {
          toggle.classList.add('has-new-notification');
          window.clearTimeout(ringTimeout);
          ringTimeout = window.setTimeout(() => toggle.classList.remove('has-new-notification'), 800);
        }

        latestId = nextLatestId;
        unreadCount = nextUnreadCount;
        totalCount = nextTotalCount;
        latestUpdatedAt = nextLatestUpdatedAt;
        center.dataset.latestId = latestId;
        center.dataset.unreadCount = String(unreadCount);
        center.dataset.totalCount = String(totalCount);
        center.dataset.latestUpdatedAt = latestUpdatedAt;
        summary.textContent = unreadCount ? `${unreadCount} unread` : 'You’re all caught up';
      }

      updateBadge(nextUnreadCount);
    } catch {
      // Keep the last known notifications visible if the network is briefly unavailable.
    } finally {
      polling = false;
    }
  };

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });

  window.setInterval(refresh, 5000);
  refresh();
})();
