<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign Up – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="auth-page">
  <div class="auth-card fade-in-up" style="max-width:480px">
    <div class="auth-logo">
      <div style="font-size:2.5rem;margin-bottom:8px">🐄</div>
      <h1>Create Account</h1>
      <div class="sub">Join Taurus as a Field Worker</div>
    </div>

    <form id="signupForm" novalidate>
      <div class="row g-3">
        <div class="col-12 form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" class="form-control" id="name" placeholder="Ramesh Kumar" required/>
        </div>
        <div class="col-12 form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" class="form-control" id="email" placeholder="you@example.com" required/>
        </div>
        <div class="col-md-6 form-group">
          <label class="form-label">Password *</label>
          <input type="password" class="form-control" id="password" placeholder="Min 6 characters" required/>
        </div>
        <div class="col-md-6 form-group">
          <label class="form-label">Confirm Password *</label>
          <input type="password" class="form-control" id="confirmPwd" placeholder="Repeat password" required/>
        </div>
        <div class="col-12 form-group">
          <label class="form-label">Assigned District</label>
          <select class="form-control" id="district">
            <option value="">-- Select District --</option>
            <?php
            $districts = ['Ahmedabad','Amritsar','Bengaluru','Bhopal','Chennai','Delhi','Hyderabad','Jaipur','Kolkata','Lucknow','Mumbai','Patna','Pune','Ranchi','Surat','Varanasi','Visakhapatnam','Other'];
            foreach ($districts as $d) echo "<option>$d</option>";
            ?>
          </select>
        </div>
      </div>

      <button type="submit" class="btn-taurus btn-taurus-primary w-100 mt-3 mb-3 justify-content-center" id="submitBtn">
        Create Account
      </button>
      <p class="text-center" style="font-size:.88rem;color:var(--text-muted)">
        Already registered? <a href="login.php">Sign in</a>
      </p>
    </form>
  </div>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (Taurus.auth.isLoggedIn()) window.location.href = 'my-registrations.php';

  document.getElementById('signupForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const name     = document.getElementById('name').value.trim();
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm  = document.getElementById('confirmPwd').value;
    const district = document.getElementById('district').value;

    if (!name || !email || !password) { Taurus.toast('Please fill required fields', 'warning'); return; }
    if (password !== confirm) { Taurus.toast('Passwords do not match', 'error'); return; }
    if (password.length < 6)  { Taurus.toast('Password must be at least 6 characters', 'warning'); return; }

    btn.disabled = true; btn.textContent = 'Creating account…';
    try {
      const res = await Taurus.api('/api/auth.php?action=signup', {
        method: 'POST',
        body: { name, email, password, district },
      });
      Taurus.auth.save(res.data.token, res.data.user);
      Taurus.toast('Account created! Welcome, ' + name, 'success');
      setTimeout(() => { window.location.href = 'my-registrations.php'; }, 700);
    } catch (err) {
      Taurus.toast(err.message, 'error');
      btn.disabled = false; btn.textContent = 'Create Account';
    }
  });
});
</script>
</body>
</html>
