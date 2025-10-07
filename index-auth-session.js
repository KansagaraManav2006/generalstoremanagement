// auth-session.js - Lightweight shared session/auth check (no login form assumptions)
(function(){
  async function verifySession(options = {}) {
    const { redirectOnFail = true, redirectUrl = 'Index.html?session=expired' } = options;
    try {
      const res = await fetch('logout.php', { method: 'GET', credentials: 'same-origin' });
      const data = await res.json();
      if (!data.authenticated) {
        // Clear any local session remnants
        localStorage.removeItem('login_time');
        localStorage.removeItem('user_name');
        if (redirectOnFail) {
          window.location.replace(redirectUrl);
        }
        return false;
      }
      return true;
    } catch (e) {
      console.error('Session verification failed:', e);
      if (redirectOnFail) window.location.replace('Index.html?error=auth_check_failed');
      return false;
    }
  }

  // Expose globally
  window.SessionAuth = { verifySession };

  // Auto-run on protected pages (any page whose body does NOT have data-public="true")
  document.addEventListener('DOMContentLoaded', () => {
    const isPublic = document.body.hasAttribute('data-public');
    if (!isPublic) verifySession();
  });
})();
