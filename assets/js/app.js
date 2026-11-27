function showResult(message, type) {
  var toast = document.createElement('div');
  toast.className = 'toast ' + (type || 'success');
  toast.setAttribute('role', 'status');
  toast.textContent = message;
  document.body.appendChild(toast);
  window.setTimeout(function () { toast.classList.add('visible'); }, 20);
  window.setTimeout(function () {
    toast.classList.remove('visible');
    window.setTimeout(function () { toast.remove(); }, 250);
  }, 4500);
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.toast-source').forEach(function (source) {
    showResult(source.textContent, source.classList.contains('danger') ? 'danger' : source.classList.contains('warning') ? 'warning' : 'success');
  });
  var filter = document.getElementById('survey-status-filter');
  if (filter) {
    filter.addEventListener('change', function () {
      document.querySelectorAll('tr[data-status]').forEach(function (row) {
        row.hidden = filter.value !== '' && row.getAttribute('data-status') !== filter.value;
      });
    });
  }
});


// Micro-interactions: reveal on scroll and responsive navigation.
document.addEventListener('DOMContentLoaded', function () {
  var revealTargets = document.querySelectorAll(
    '.content-card, .stat-card, .landing-card, .landing-section, .login-card, .welcome-banner'
  );
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    revealTargets.forEach(function (item) {
      item.classList.add('reveal');
      observer.observe(item);
    });
  }

  var menuButton = document.querySelector('.mobile-menu-toggle');
  var sidebar = document.querySelector('.sidebar');
  if (menuButton && sidebar) {
    menuButton.addEventListener('click', function () {
      var opened = sidebar.classList.toggle('is-open');
      menuButton.setAttribute('aria-expanded', opened ? 'true' : 'false');
      menuButton.textContent = opened ? '×' : '☰';
    });
    document.addEventListener('click', function (event) {
      if (window.innerWidth <= 800 && sidebar.classList.contains('is-open') &&
          !sidebar.contains(event.target) && !menuButton.contains(event.target)) {
        sidebar.classList.remove('is-open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.textContent = '☰';
      }
    });
  }
});
