(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  onReady(function () {
    // Keep the active navigation group open on every admin page.
    document.querySelectorAll('#adminUnifiedNav .admin-nav-group.active').forEach(function (group) {
      var trigger = group.querySelector(':scope > .nav-link[data-toggle="collapse"]');
      var target = group.querySelector(':scope > .collapse');
      if (trigger) trigger.setAttribute('aria-expanded', 'true');
      if (target) target.classList.add('show');
    });

    // Persist desktop sidebar minimize state and keep behavior consistent.
    var body = document.body;
    try {
      if (localStorage.getItem('bdgAdminSidebarCompact') === '1' && window.innerWidth >= 992) {
        body.classList.add('sidebar-icon-only');
      }
    } catch (e) {}

    document.querySelectorAll('.navbar-toggler[data-toggle="minimize"]').forEach(function (button) {
      button.addEventListener('click', function () {
        setTimeout(function () {
          try { localStorage.setItem('bdgAdminSidebarCompact', body.classList.contains('sidebar-icon-only') ? '1' : '0'); } catch (e) {}
        }, 0);
      });
    });

    // Mobile sidebar closes after choosing a destination.
    document.querySelectorAll('#adminUnifiedNav a[href]').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth < 992) {
          body.classList.remove('sidebar-open');
        }
      });
    });

    // Header search filters the one shared sidebar and opens matching groups.
    var menuSearch = document.getElementById('adminMenuSearch');
    var nav = document.getElementById('adminUnifiedNav');
    function filterMenu() {
      if (!menuSearch || !nav) return;
      var query = menuSearch.value.toLowerCase().trim();
      nav.querySelectorAll('.nav-item').forEach(function (item) {
        if (item.classList.contains('admin-nav-group')) return;
        var label = (item.textContent || '').toLowerCase();
        item.style.display = !query || label.indexOf(query) !== -1 ? '' : 'none';
      });
      nav.querySelectorAll('.admin-nav-group').forEach(function (group) {
        var links = Array.prototype.slice.call(group.querySelectorAll('.sub-menu .nav-item'));
        var matches = links.some(function (item) { return item.style.display !== 'none'; });
        var groupTitle = group.querySelector(':scope > .nav-link .menu-title');
        var groupMatches = groupTitle && groupTitle.textContent.toLowerCase().indexOf(query) !== -1;
        group.style.display = !query || matches || groupMatches ? '' : 'none';
        var target = group.querySelector(':scope > .collapse');
        if (query && matches && target) target.classList.add('show');
        if (!query && target && !group.classList.contains('active')) target.classList.remove('show');
      });
      nav.querySelectorAll('.admin-nav-caption').forEach(function (caption) {
        if (!query) { caption.style.display = ''; return; }
        var visible = false;
        var next = caption.nextElementSibling;
        while (next && !next.classList.contains('admin-nav-caption')) {
          if (next.style.display !== 'none') visible = true;
          next = next.nextElementSibling;
        }
        caption.style.display = visible ? '' : 'none';
      });
    }
    if (menuSearch) {
      menuSearch.addEventListener('input', filterMenu);
      document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key === '/') {
          event.preventDefault();
          menuSearch.focus();
          menuSearch.select();
        }
        if (event.key === 'Escape' && document.activeElement === menuSearch) {
          menuSearch.value = '';
          filterMenu();
          menuSearch.blur();
        }
      });
    }

    // Use a non-blocking, styled error area for DataTables AJAX failures.
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
      window.jQuery.fn.dataTable.ext.errMode = 'none';
      window.jQuery(document).on('error.dt', function (_e, settings, _techNote, message) {
        var table = settings && settings.nTable ? settings.nTable : null;
        if (!table) return;
        var wrap = table.closest('.table-responsive') || table.parentNode;
        if (!wrap) return;
        var box = wrap.parentNode.querySelector('.admin-table-error');
        if (!box) {
          box = document.createElement('div');
          box.className = 'admin-table-error';
          wrap.parentNode.insertBefore(box, wrap);
        }
        box.textContent = 'Unable to load table data. Please refresh once. If it continues, check the server error log.';
        box.classList.add('show');
        if (window.console) console.error('[DataTables]', message);
      });
    }

    // Premium micro-interactions without external animation dependencies.
    var animated = document.querySelectorAll('.video-stat-card, .video-metric-card, .video-chart-card, .pro-content > .card, .pro-content > .panel, .hero-strip');
    animated.forEach(function (item, index) {
      item.classList.add('admin-animate-in');
      item.style.setProperty('--admin-delay', Math.min(index, 10) * 45 + 'ms');
    });
    if ('IntersectionObserver' in window) {
      var revealObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('admin-revealed');
            revealObserver.unobserve(entry.target);
          }
        });
      }, { threshold: 0.05 });
      animated.forEach(function (item) { revealObserver.observe(item); });
    } else {
      animated.forEach(function (item) { item.classList.add('admin-revealed'); });
    }

    document.querySelectorAll('.btn, .dashboard-hero-actions a').forEach(function (control) {
      control.addEventListener('pointerdown', function (event) {
        var rect = control.getBoundingClientRect();
        var ripple = document.createElement('span');
        ripple.className = 'admin-ripple';
        ripple.style.left = (event.clientX - rect.left) + 'px';
        ripple.style.top = (event.clientY - rect.top) + 'px';
        control.appendChild(ripple);
        window.setTimeout(function () { ripple.remove(); }, 650);
      });
    });
  });
})();
