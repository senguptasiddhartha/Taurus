// ============================================================
// Taurus – assets/js/app.js
// Global: auth helpers, fetch wrapper, toast, theme
// ============================================================

const Taurus = (() => {
  const BASE = window.location.origin + '/pashuai';

  // ---- Storage helpers ----
  const storage = {
    get: k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } },
    set: (k, v) => localStorage.setItem(k, JSON.stringify(v)),
    del: k => localStorage.removeItem(k),
  };

  // ---- JWT decode (no verify, just parse payload) ----
  function parseJWT(token) {
    try {
      const payload = token.split('.')[1];
      return JSON.parse(atob(payload.replace(/-/g, '+').replace(/_/g, '/')));
    } catch { return null; }
  }

  // ---- Auth helpers ----
  const auth = {
    getToken:  () => storage.get('taurus_token'),
    getUser:   () => storage.get('taurus_user'),
    isLoggedIn: () => {
      const token = auth.getToken();
      if (!token) return false;
      const p = parseJWT(token);
      return p && p.exp > Date.now() / 1000;
    },
    isAdmin: () => {
      const u = auth.getUser();
      return u && ['super_admin', 'district_officer'].includes(u.role);
    },
    save: (token, user) => {
      storage.set('taurus_token', token);
      storage.set('taurus_user', user);
    },
    logout: () => {
      storage.del('taurus_token');
      storage.del('taurus_user');
      window.location.href = BASE + '/pages/login.php';
    },
    requireAuth: () => {
      if (!auth.isLoggedIn()) {
        window.location.href = BASE + '/pages/login.php';
        return false;
      }
      return true;
    },
    requireAdmin: () => {
      if (!auth.isLoggedIn() || !auth.isAdmin()) {
        window.location.href = BASE + '/admin/login.php';
        return false;
      }
      return true;
    },
  };

  // ---- API fetch wrapper ----
  async function api(endpoint, options = {}) {
    const token = auth.getToken();
    const cfg = {
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { 'Authorization': 'Bearer ' + token } : {}),
        ...(options.headers || {}),
      },
      ...options,
    };
    if (cfg.body && typeof cfg.body === 'object') {
      cfg.body = JSON.stringify(cfg.body);
    }
    const url = endpoint.startsWith('http') ? endpoint : BASE + endpoint;
    const res = await fetch(url, cfg);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
  }

  // ---- Toast notifications ----
  function toast(message, type = 'success', duration = 4000) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    const t = document.createElement('div');
    t.className = `toast-item ${type}`;
    t.innerHTML = `<span style="font-size:1.2rem">${icons[type]||'📌'}</span>
      <div><div style="font-weight:600;font-size:.9rem">${type.charAt(0).toUpperCase()+type.slice(1)}</div>
      <div style="font-size:.82rem;color:var(--text-secondary)">${message}</div></div>`;
    container.appendChild(t);
    setTimeout(() => t.remove(), duration);
  }

  // ---- Theme (dark/light) ----
  const theme = {
    get: () => storage.get('taurus_theme') || 'light',
    set: mode => {
      storage.set('taurus_theme', mode);
      document.documentElement.setAttribute('data-theme', mode);
    },
    init: () => {
      const mode = storage.get('taurus_theme') || 'light';
      document.documentElement.setAttribute('data-theme', mode);
    },
    toggle: () => {
      const cur = theme.get();
      theme.set(cur === 'dark' ? 'light' : 'dark');
    },
  };

  // ---- Populate user info in navbar ----
  function populateUserUI() {
    const user = auth.getUser();
    if (!user) return;
    document.querySelectorAll('[data-user-name]').forEach(el => el.textContent = user.name);
    document.querySelectorAll('[data-user-district]').forEach(el => el.textContent = user.district || 'N/A');
    document.querySelectorAll('[data-user-role]').forEach(el => el.textContent = user.role);
    document.querySelectorAll('[data-user-initials]').forEach(el => {
      el.textContent = user.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
    });
  }

  // ---- Format date ----
  function formatDate(dateStr) {
    if (!dateStr) return '–';
    return new Date(dateStr).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function formatDateTime(dateStr) {
    if (!dateStr) return '–';
    return new Date(dateStr).toLocaleString('en-IN', {
      day: '2-digit', month: 'short', year: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });
  }

  // ---- Session storage for registration flow ----
  const regFlow = {
    save: data => sessionStorage.setItem('taurus_reg', JSON.stringify(data)),
    get:  () => { try { return JSON.parse(sessionStorage.getItem('taurus_reg')) || {}; } catch { return {}; } },
    clear: () => sessionStorage.removeItem('taurus_reg'),
  };

  // ---- Init on DOM ready ----
  document.addEventListener('DOMContentLoaded', () => {
    theme.init();
    populateUserUI();

    // Logout buttons
    document.querySelectorAll('[data-action="logout"]').forEach(el => {
      el.addEventListener('click', (e) => { e.preventDefault(); auth.logout(); });
    });

    // Theme toggle buttons
    document.querySelectorAll('[data-action="toggle-theme"]').forEach(el => {
      el.addEventListener('click', () => {
        theme.toggle();
        const icon = document.querySelector('.theme-icon');
        if (icon) icon.textContent = theme.get() === 'dark' ? '☀️' : '🌙';
      });
    });

    // Bottom nav active state
    const path = window.location.pathname;
    document.querySelectorAll('.bottom-nav a').forEach(a => {
      if (path.includes(a.getAttribute('data-page'))) a.classList.add('active');
    });
  });

  return { api, auth, toast, theme, storage, regFlow, formatDate, formatDateTime };
})();
