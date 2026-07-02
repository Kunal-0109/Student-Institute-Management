/**
 * app.js — Core front-end utilities shared across all modules.
 * No framework dependency; vanilla JS, progressively enhances the DOM.
 */
'use strict';

/* ===================== Toast Notifications ===================== */
const Toast = (() => {
  let container = null;

  function ensureContainer() {
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  const icons = { success: '✅', error: '⛔', warning: '⚠️', info: 'ℹ️' };

  function show(message, type = 'info', duration = 4000) {
    const el = ensureContainer();
    const toast = document.createElement('div');
    toast.className = `toast-item toast-${type}`;
    toast.innerHTML = `
      <span class="toast-icon">${icons[type] || icons.info}</span>
      <span class="toast-msg"></span>
      <button class="toast-close" aria-label="Close">&times;</button>
    `;
    toast.querySelector('.toast-msg').textContent = message; // textContent = safe from XSS
    el.appendChild(toast);

    const remove = () => {
      toast.classList.add('hide');
      setTimeout(() => toast.remove(), 200);
    };
    toast.querySelector('.toast-close').addEventListener('click', remove);
    if (duration > 0) setTimeout(remove, duration);
  }

  return {
    success: (msg, d) => show(msg, 'success', d),
    error: (msg, d) => show(msg, 'error', d),
    warning: (msg, d) => show(msg, 'warning', d),
    info: (msg, d) => show(msg, 'info', d),
  };
})();

/* ===================== Modal Handling ===================== */
const Modal = (() => {
  function open(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('show');
  }
  function close(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('show');
  }
  // Delegate: any element with [data-modal-open="modalId"] opens it
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) open(opener.getAttribute('data-modal-open'));

    const closer = e.target.closest('[data-modal-close]');
    if (closer) close(closer.closest('.modal-backdrop-custom')?.id);

    // Click on backdrop itself closes the modal
    if (e.target.classList.contains('modal-backdrop-custom')) {
      e.target.classList.remove('show');
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop-custom.show').forEach((m) => m.classList.remove('show'));
    }
  });
  return { open, close };
})();

/* ===================== AJAX Helper ===================== */
const Http = (() => {
  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  async function request(url, { method = 'GET', body = null, isFormData = false } = {}) {
    const headers = { 'X-Requested-With': 'XMLHttpRequest' };
    let payload = body;

    if (method !== 'GET' && method !== 'HEAD') {
      if (isFormData) {
        // body is already a FormData instance — ensure CSRF token is attached
        if (body instanceof FormData && !body.has('csrf_token')) {
          body.append('csrf_token', getCsrfToken());
        }
      } else {
        headers['Content-Type'] = 'application/x-www-form-urlencoded';
        const params = new URLSearchParams(body || {});
        if (!params.has('csrf_token')) params.append('csrf_token', getCsrfToken());
        payload = params;
      }
    }

    try {
      const res = await fetch(url, { method, headers, body: method === 'GET' ? null : payload, credentials: 'same-origin' });
      const contentType = res.headers.get('content-type') || '';
      const data = contentType.includes('application/json') ? await res.json() : await res.text();

      if (!res.ok && typeof data === 'object') {
        return { ok: false, status: res.status, ...data };
      }
      return typeof data === 'object' ? { ok: true, status: res.status, ...data } : { ok: res.ok, status: res.status, raw: data };
    } catch (err) {
      return { ok: false, status: 0, success: false, message: 'Network error. Please check your connection.' };
    }
  }

  return {
    get: (url) => request(url, { method: 'GET' }),
    post: (url, body, isFormData = false) => request(url, { method: 'POST', body, isFormData }),
    put: (url, body) => request(url, { method: 'PUT', body }),
    del: (url, body) => request(url, { method: 'DELETE', body }),
  };
})();

/* ===================== Sidebar Toggle (mobile) ===================== */
document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.querySelector('.sidebar-toggle');
  const sidebar = document.querySelector('.sidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => sidebar.classList.toggle('show'));
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 900 && sidebar.classList.contains('show')
          && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
        sidebar.classList.remove('show');
      }
    });
  }

  // Generic dropdown toggle: [data-dropdown-toggle="menuId"]
  document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const menu = document.getElementById(btn.getAttribute('data-dropdown-toggle'));
      document.querySelectorAll('.dropdown-menu-custom.show').forEach((m) => { if (m !== menu) m.classList.remove('show'); });
      menu?.classList.toggle('show');
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu-custom.show').forEach((m) => m.classList.remove('show'));
  });

  // Auto-dismiss flash messages rendered server-side into a toast
  document.querySelectorAll('[data-flash]').forEach((el) => {
    Toast[el.getAttribute('data-flash-type') || 'info'](el.getAttribute('data-flash'));
  });

  // Topbar global search: debounced AJAX lookup + results dropdown
  const searchInput = document.getElementById('globalSearchInput');
  const searchResults = document.getElementById('globalSearchResults');
  if (searchInput && searchResults) {
    const runSearch = debounce(async () => {
      const q = searchInput.value.trim();
      if (q.length < 2) {
        searchResults.classList.remove('show');
        searchResults.innerHTML = '';
        return;
      }
      const res = await Http.get(`${BASE_URL_JS}/modules/shared/global_search_action.php?q=${encodeURIComponent(q)}`);
      const results = (res.success && res.data && res.data.results) ? res.data.results : [];
      if (!results.length) {
        searchResults.innerHTML = '<div style="padding:.6rem .8rem;font-size:.8rem;color:var(--text-secondary);">No results found.</div>';
      } else {
        searchResults.innerHTML = results.map((r) => `
          <a href="${r.url}" style="display:flex;align-items:center;gap:.6rem;">
            <span>${r.icon}</span>
            <span style="flex:1;">
              <span style="display:block;font-weight:600;">${escapeHtml(r.label)}</span>
              <span style="display:block;font-size:.72rem;color:var(--text-secondary);">${escapeHtml(r.type)}${r.sub ? ' · ' + escapeHtml(r.sub) : ''}</span>
            </span>
          </a>`).join('');
      }
      searchResults.classList.add('show');
    }, 300);

    searchInput.addEventListener('input', runSearch);
    searchInput.addEventListener('focus', () => { if (searchInput.value.trim().length >= 2) searchResults.classList.add('show'); });
    document.addEventListener('click', (e) => {
      if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
        searchResults.classList.remove('show');
      }
    });
  }
});

/* ===================== Small HTML-escaping helper (for templated search results) ===================== */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str == null ? '' : String(str);
  return div.innerHTML;
}

/* ===================== Confirm Dialog Helper ===================== */
function confirmAction(message) {
  return window.confirm(message);
}

/* ===================== Debounce (for search inputs) ===================== */
function debounce(fn, wait = 350) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn.apply(this, args), wait);
  };
}
