<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Forgot Password – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="auth-page">
  <div class="auth-card fade-in-up">
    <div class="auth-logo">
      <div style="font-size:2.5rem;margin-bottom:8px">🔑</div>
      <h1>Forgot Password</h1>
      <div class="sub">Enter your email to receive a reset link</div>
    </div>

    <div id="formSection">
      <form id="forgotForm">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" id="email" placeholder="you@example.com" required/>
        </div>
        <button type="submit" class="btn-taurus btn-taurus-primary w-100 mb-3 justify-content-center" id="submitBtn">
          Send Reset Link
        </button>
      </form>
    </div>

    <div id="successSection" style="display:none" class="text-center py-3">
      <div style="font-size:3rem;margin-bottom:12px">📧</div>
      <h5 class="fw-bold">Check your inbox</h5>
      <p class="text-muted" style="font-size:.88rem">If an account exists for that email, we sent a password reset link.</p>
      <div class="mt-3 p-3 rounded-2" style="background:var(--accent-light);border:1px solid rgba(22,163,74,.2)">
        <p style="font-size:.82rem;color:var(--accent);margin:0">
          ℹ️ For demo purposes: contact your admin to reset your password manually.
        </p>
      </div>
    </div>

    <div class="text-center mt-3">
      <a href="login.php" style="font-size:.88rem">← Back to Login</a>
    </div>
  </div>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.getElementById('forgotForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  const email = document.getElementById('email').value.trim();
  if (!email) { Taurus.toast('Please enter your email', 'warning'); return; }
  btn.disabled = true; btn.textContent = 'Sending…';
  // Simulate sending (real implementation needs email service)
  await new Promise(r => setTimeout(r, 1200));
  document.getElementById('formSection').style.display = 'none';
  document.getElementById('successSection').style.display = 'block';
});
</script>
</body>
</html>
