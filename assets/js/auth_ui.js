document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.login-eye-toggle').forEach(function (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var targetId = toggleBtn.getAttribute('data-target');
      if (!targetId) return;
      var input = document.getElementById(targetId);
      if (!input) return;

      var isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';

      var icon = toggleBtn.querySelector('i');
      if (icon) {
        icon.classList.remove('bi-eye', 'bi-eye-slash');
        icon.classList.add(isPassword ? 'bi-eye-slash' : 'bi-eye');
      }
    });
  });

  var panelRoot = document.querySelector('[data-auth-initial]');
  var modeButtons = document.querySelectorAll('.auth-mode-btn');
  var loginPanel = document.getElementById('student-login-panel');
  var registerPanel = document.getElementById('student-register-panel');

  if (modeButtons.length && loginPanel && registerPanel) {
    function setPanel(mode) {
      var useRegister = mode === 'register';
      loginPanel.classList.toggle('d-none', useRegister);
      registerPanel.classList.toggle('d-none', !useRegister);
      modeButtons.forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-auth-panel') === mode);
      });
    }

    var initialMode = panelRoot ? (panelRoot.getAttribute('data-auth-initial') || 'login') : 'login';
    setPanel(initialMode === 'register' ? 'register' : 'login');

    modeButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-auth-panel');
        setPanel(mode === 'register' ? 'register' : 'login');
      });
    });
  }
});

