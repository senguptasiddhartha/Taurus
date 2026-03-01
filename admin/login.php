<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="auth-page" style="background:linear-gradient(135deg,#0d1117 0%,#1a2533 100%)">
  <div class="auth-card fade-in-up" style="max-width:420px">
    <div class="auth-logo">
      <div style="font-size:2.5rem;margin-bottom:8px">🔐</div>
      <h1>Admin Portal</h1>
      <div class="sub">Taurus – National Livestock Intelligence Infrastructure</div>
    </div>

    <div class="mb-3 p-2 rounded-2" style="background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.2);font-size:.78rem;color:rgba(255,255,255,.6)">
      🔒 Secure access for authorized personnel only
    </div>

    <form id="adminLoginForm">
      <div class="form-group">
        <label class="form-label">Admin Email</label>
        <input type="email" class="form-control" id="email" placeholder="admin@taurus.app" required/>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" id="password" placeholder="••••••••" required/>
      </div>
      <button type="submit" class="btn-taurus btn-taurus-primary w-100 mb-3 justify-content-center" id="submitBtn">
        Access Dashboard
      </button>
    </form>

    <div class="text-center">
      <a href="../pages/login.php" style="font-size:.82rem;color:var(--text-muted)">← Field Worker Login</a>
    </div>

    <div class="mt-4 p-3 rounded-2" style="background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.2)">
      <p style="font-size:.75rem;color:rgba(255,255,255,.5);margin:0">
        <strong style="color:rgba(59,130,246,.8)">Demo credentials:</strong><br/>
        Email: admin@taurus.app<br/>
        Password: Admin@1234
      </p>
    </div>
  </div>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  // Redirect if already admin
  if (Taurus.auth.isLoggedIn() && Taurus.auth.isAdmin()) {
    window.location.href = 'dashboard.php';
  }

  document.getElementById('adminLoginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    if (!email || !password) { Taurus.toast('Enter credentials', 'warning'); return; }
    btn.disabled = true; btn.textContent = 'Verifying…';
    try {
      const res = await Taurus.api('/api/auth.php?action=login', {
        method: 'POST',
        body: { email, password },
      });
      const user = res.data.user;
      if (!['super_admin', 'district_officer'].includes(user.role)) {
        throw new Error('Access denied – admin account required');
      }
      Taurus.auth.save(res.data.token, user);
      Taurus.toast('Welcome, ' + user.name, 'success');
      setTimeout(() => window.location.href = 'dashboard.php', 500);
    } catch (err) {
      Taurus.toast(err.message, 'error');
      btn.disabled = false; btn.textContent = 'Access Dashboard';
    }
  });
});
</script>
</body>
</html>
