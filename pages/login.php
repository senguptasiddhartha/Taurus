<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="auth-page">
  <div class="auth-card fade-in-up">
    <div class="auth-logo">
      <div style="font-size:2.5rem;margin-bottom:8px">🐄</div>
      <h1>Welcome Back</h1>
      <div class="sub">Sign in to Taurus</div>
    </div>

    <form id="loginForm" novalidate>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" class="form-control" id="email" placeholder="you@example.com" required/>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="position-relative">
          <input type="password" class="form-control" id="password" placeholder="••••••••" required/>
          <button type="button" id="togglePwd" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:1rem">👁</button>
        </div>
      </div>
      <div class="d-flex justify-content-end mb-3">
        <a href="forgot-password.php" style="font-size:.85rem">Forgot Password?</a>
      </div>
      <button type="submit" class="btn-taurus btn-taurus-primary w-100 mb-3 justify-content-center" id="submitBtn">
        Sign In
      </button>
      <p class="text-center" style="font-size:.88rem;color:var(--text-muted)">
        Don&apos;t have an account? <a href="signup.php">Create one</a>
      </p>
    </form>

    <!-- Admin login hint -->
    <div class="mt-3 p-3 rounded-2" style="background:var(--bg-primary);border:1px solid var(--border);">
      <p class="mb-1" style="font-size:.78rem;color:var(--text-muted);font-weight:600">🔐 ADMIN ACCESS</p>
      <a href="../admin/login.php" style="font-size:.82rem;">Admin Dashboard Login →</a>
    </div>
  </div>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  // Redirect if already logged in
  if (Taurus.auth.isLoggedIn()) {
    const user = Taurus.auth.getUser();
    window.location.href = user.role !== 'worker' ? '../admin/dashboard.php' : 'my-registrations.php';
  }

  // Password toggle
  document.getElementById('togglePwd').addEventListener('click', () => {
    const inp = document.getElementById('password');
    inp.type = inp.type === 'password' ? 'text' : 'password';
  });

  // Login form
  document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    if (!email || !password) { Taurus.toast('Please fill all fields', 'warning'); return; }

    btn.disabled = true;
    btn.textContent = 'Signing in…';
    try {
      const res = await Taurus.api('/api/auth.php?action=login', {
        method: 'POST',
        body: { email, password },
      });
      Taurus.auth.save(res.data.token, res.data.user);
      Taurus.toast('Welcome back, ' + res.data.user.name + '!', 'success');
      setTimeout(() => {
        const u = res.data.user;
        window.location.href = ['super_admin','district_officer'].includes(u.role)
          ? '../admin/dashboard.php' : 'my-registrations.php';
      }, 600);
    } catch (err) {
      Taurus.toast(err.message, 'error');
      btn.disabled = false;
      btn.textContent = 'Sign In';
    }
  });
});
</script>
</body>
</html>
