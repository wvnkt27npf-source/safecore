const SafeCore = {
  deferredInstallPrompt: null,

  init() {
    this.initTheme();
    this.initBackToTop();
    this.initTooltips();
    this.initToastrConfig();
    this.initPromoBanner();
    this.initSidebarToggle();
    this.initPWA();
    this.initNotifications();
  },

  initTheme() {
    const saved = localStorage.getItem('sc-theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', saved);
    this.updateThemeIcon(saved);
    const currentTheme = localStorage.getItem('sc-site-theme') || 'classic';
    document.documentElement.setAttribute('data-sc-theme', currentTheme);
    document.querySelectorAll('.sc-theme-dot').forEach(d => {
      d.classList.toggle('active', d.dataset.theme === currentTheme);
    });
  },

  setTheme(theme) {
    document.documentElement.setAttribute('data-sc-theme', theme);
    localStorage.setItem('sc-site-theme', theme);
    document.querySelectorAll('.sc-theme-dot').forEach(d => {
      d.classList.toggle('active', d.dataset.theme === theme);
    });
  },

  toggleTheme() {
    const current = document.documentElement.getAttribute('data-bs-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', next);
    localStorage.setItem('sc-theme', next);
    this.updateThemeIcon(next);
  },

  updateThemeIcon(theme) {
    const btn = document.getElementById('themeToggleBtn');
    if (!btn) return;
    const icon = btn.querySelector('i');
    if (!icon) return;
    icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    btn.title = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
  },

  switchLanguage(lang) {
    const url = new URL(window.location.href);
    url.searchParams.set('lang', lang);
    window.location.href = url.toString();
  },

  ajaxRequest(url, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    const defaults = {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
        'Content-Type': 'application/json',
      },
    };
    const config = { ...defaults, ...options };
    if (options.headers) {
      config.headers = { ...defaults.headers, ...options.headers };
    }
    return fetch(url, config)
      .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then(data => {
        if (data && data.session_kicked === true) {
          if (typeof toastr !== 'undefined') {
            toastr.warning('You have been logged out because your account was logged in from another device.');
          }
          setTimeout(function() { window.location.href = '/auth/login?session_kicked=1'; }, 1500);
          throw new Error('Session kicked');
        }
        return data;
      })
      .catch(error => {
        if (error.message === 'Session kicked') throw error;
        if (typeof toastr !== 'undefined') {
          toastr.error('Something went wrong. Please try again.');
        }
        throw error;
      });
  },

  initPromoBanner() {
    const dismissed = sessionStorage.getItem('sc-promo-dismissed');
    const banner = document.getElementById('promoBanner');
    if (banner && dismissed) {
      banner.remove();
    }
  },

  dismissPromo() {
    const banner = document.getElementById('promoBanner');
    if (banner) {
      banner.style.transition = 'all 0.3s ease';
      banner.style.maxHeight = '0';
      banner.style.overflow = 'hidden';
      banner.style.padding = '0';
      setTimeout(() => banner.remove(), 300);
      sessionStorage.setItem('sc-promo-dismissed', '1');
    }
  },

  initBackToTop() {
    const btn = document.getElementById('backToTop');
    if (!btn) return;
    window.addEventListener('scroll', () => {
      if (window.scrollY > 300) {
        btn.classList.add('show');
      } else {
        btn.classList.remove('show');
      }
    });
    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  },

  initTooltips() {
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(el => new bootstrap.Tooltip(el));
    const popoverEls = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverEls.forEach(el => new bootstrap.Popover(el));
  },

  initToastrConfig() {
    if (typeof toastr === 'undefined') return;
    toastr.options = {
      closeButton: true,
      progressBar: true,
      positionClass: 'toast-top-right',
      timeOut: 4000,
      extendedTimeOut: 1000,
      showEasing: 'swing',
      hideEasing: 'linear',
      showMethod: 'fadeIn',
      hideMethod: 'fadeOut',
    };
  },

  showFlash(messages) {
    if (typeof toastr === 'undefined' || !messages) return;
    messages.forEach(msg => {
      const type = msg.type || 'info';
      const text = msg.message || '';
      if (toastr[type]) {
        toastr[type](text);
      } else {
        toastr.info(text);
      }
    });
  },

  validateForm(form) {
    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      return false;
    }
    return true;
  },

  showLoading() {
    let overlay = document.getElementById('scLoadingOverlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'scLoadingOverlay';
      overlay.className = 'sc-loading-overlay';
      overlay.innerHTML = '<div class="sc-spinner"></div>';
      document.body.appendChild(overlay);
    }
    overlay.style.display = 'flex';
  },

  hideLoading() {
    const overlay = document.getElementById('scLoadingOverlay');
    if (overlay) {
      overlay.style.display = 'none';
    }
  },

  initSidebarToggle() {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('scSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      if (overlay) overlay.classList.toggle('show');
    });

    if (overlay) {
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      });
    }
  },

  initNotifications() {
    const bell = document.getElementById('notifBellBtn');
    const dropdown = document.getElementById('notifDropdown');
    const badge = document.getElementById('notifBadge');
    const list = document.getElementById('notifList');
    const empty = document.getElementById('notifEmpty');
    const markAllBtn = document.getElementById('notifMarkAllRead');
    if (!bell) return;

    const typeIcons = {
      enrollment: 'fa-user-plus',
      exam_result: 'fa-clipboard-check',
      certificate: 'fa-certificate',
      live_class: 'fa-video',
      general: 'fa-bell'
    };

    function timeAgo(dateStr) {
      var now = new Date();
      var d = new Date(dateStr);
      var diff = Math.floor((now - d) / 1000);
      if (diff < 60) return 'Just now';
      if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
      if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
      if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
      return d.toLocaleDateString();
    }

    function escapeHtml(str) {
      var div = document.createElement('div');
      div.textContent = str || '';
      return div.innerHTML;
    }

    function fetchCount() {
      SafeCore.ajaxRequest('/api/notifications?action=count', { method: 'GET' })
        .then(function(res) {
          if (res.success && res.count > 0) {
            badge.textContent = res.count > 99 ? '99+' : res.count;
            badge.classList.remove('d-none');
          } else {
            badge.classList.add('d-none');
          }
        }).catch(function() {});
    }

    function fetchNotifications() {
      SafeCore.ajaxRequest('/api/notifications', { method: 'GET' })
        .then(function(res) {
          if (!res.success || !res.data || res.data.length === 0) {
            list.innerHTML = '';
            list.appendChild(empty);
            empty.classList.remove('d-none');
            return;
          }
          list.innerHTML = '';
          empty.classList.add('d-none');
          res.data.forEach(function(n) {
            var a = document.createElement('a');
            a.href = n.link || '#';
            a.className = 'sc-notif-item' + (n.is_read === '0' ? ' unread' : '');
            a.dataset.id = n.id;
            var iconClass = typeIcons[n.type] || typeIcons.general;
            a.innerHTML = '<div class="sc-notif-icon ' + escapeHtml(n.type) + '"><i class="fas ' + iconClass + '"></i></div>' +
              '<div class="sc-notif-content">' +
              '<div class="sc-notif-title">' + escapeHtml(n.title) + '</div>' +
              '<div class="sc-notif-msg">' + escapeHtml(n.message) + '</div>' +
              '<div class="sc-notif-time">' + timeAgo(n.created_at) + '</div>' +
              '</div>';
            a.addEventListener('click', function() {
              if (n.is_read === '0') {
                SafeCore.ajaxRequest('/api/notifications?action=mark-read', {
                  body: JSON.stringify({ id: n.id })
                }).catch(function() {});
              }
            });
            list.appendChild(a);
          });
        }).catch(function() {});
    }

    bell.addEventListener('click', function(e) {
      e.stopPropagation();
      var isHidden = dropdown.classList.contains('d-none');
      dropdown.classList.toggle('d-none');
      if (isHidden) {
        fetchNotifications();
      }
    });

    if (markAllBtn) {
      markAllBtn.addEventListener('click', function() {
        SafeCore.ajaxRequest('/api/notifications?action=mark-all-read', {
          body: JSON.stringify({})
        }).then(function() {
          badge.classList.add('d-none');
          document.querySelectorAll('.sc-notif-item.unread').forEach(function(el) {
            el.classList.remove('unread');
          });
        }).catch(function() {});
      });
    }

    document.addEventListener('click', function(e) {
      if (!e.target.closest('.sc-notif-wrap')) {
        dropdown.classList.add('d-none');
      }
    });

    fetchCount();
    setInterval(fetchCount, 30000);
  },

  initPWA() {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js').then(function(reg) {
        reg.addEventListener('updatefound', function() {
          var newWorker = reg.installing;
          if (newWorker) {
            newWorker.addEventListener('statechange', function() {
              if (newWorker.state === 'activated' && navigator.serviceWorker.controller) {
                if (typeof toastr !== 'undefined') {
                  toastr.info('App updated. Refresh for latest version.', 'Update Available');
                }
              }
            });
          }
        });
      }).catch(function() {});
    }

    window.addEventListener('beforeinstallprompt', function(e) {
      e.preventDefault();
      SafeCore.deferredInstallPrompt = e;
      SafeCore.showInstallBanner();
    });
  },

  showInstallBanner() {
    if (document.getElementById('scPwaInstallBanner')) return;
    if (localStorage.getItem('sc-pwa-dismissed')) return;

    var banner = document.createElement('div');
    banner.id = 'scPwaInstallBanner';
    banner.className = 'sc-pwa-install-banner';
    banner.innerHTML =
      '<div class="sc-pwa-install-content">' +
        '<div class="sc-pwa-install-icon"><i class="fas fa-mobile-alt"></i></div>' +
        '<div class="sc-pwa-install-text">' +
          '<strong>Install SafeCore App</strong>' +
          '<small>Add to home screen for quick access</small>' +
        '</div>' +
        '<div class="sc-pwa-install-actions">' +
          '<button class="btn btn-sm btn-sc-accent" id="scPwaInstallBtn">Install</button>' +
          '<button class="btn btn-sm btn-link text-muted" id="scPwaDismissBtn"><i class="fas fa-times"></i></button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(banner);

    setTimeout(function() { banner.classList.add('show'); }, 100);

    document.getElementById('scPwaInstallBtn').addEventListener('click', function() {
      if (SafeCore.deferredInstallPrompt) {
        SafeCore.deferredInstallPrompt.prompt();
        SafeCore.deferredInstallPrompt.userChoice.then(function() {
          SafeCore.deferredInstallPrompt = null;
          banner.classList.remove('show');
          setTimeout(function() { banner.remove(); }, 300);
        });
      }
    });

    document.getElementById('scPwaDismissBtn').addEventListener('click', function() {
      localStorage.setItem('sc-pwa-dismissed', '1');
      banner.classList.remove('show');
      setTimeout(function() { banner.remove(); }, 300);
    });
  },

  confirmDelete(message, callback) {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: message || 'Are you sure?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#c62828',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
      }).then(result => {
        if (result.isConfirmed && callback) callback();
      });
    } else if (confirm(message)) {
      if (callback) callback();
    }
  },
};

(function() {
  const sid = new URLSearchParams(window.location.search).get('PHPSESSID');
  if (sid) {
    const origFetch = window.fetch;
    window.fetch = function(url, options) {
      if (typeof url === 'string' && (url.startsWith('/') || url.startsWith(window.location.origin))) {
        const sep = url.indexOf('?') !== -1 ? '&' : '?';
        url = url + sep + 'PHPSESSID=' + encodeURIComponent(sid);
      }
      return origFetch.call(this, url, options);
    };
  }
})();

document.addEventListener('DOMContentLoaded', () => SafeCore.init());

function toggleBottomMore(btn) {
  var targetId = btn.getAttribute('data-target');
  var menu = targetId ? document.getElementById(targetId) : null;
  if (!menu) return;
  var isOpen = menu.classList.contains('show');
  if (isOpen) {
    closeBottomMore();
  } else {
    menu.classList.add('show');
    btn.classList.add('open');
  }
}

function closeBottomMore() {
  document.querySelectorAll('.sc-more-menu.show').forEach(function(m) { m.classList.remove('show'); });
  document.querySelectorAll('.sc-more-trigger.open').forEach(function(b) { b.classList.remove('open'); });
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeBottomMore();
});
