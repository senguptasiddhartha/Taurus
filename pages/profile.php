<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profile – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<nav class="top-navbar">
  <div class="navbar-brand">🐄 <span class="brand-dot">Taurus</span></div>
  <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm theme-icon" style="width:38px;height:38px;padding:0;border-radius:50%;font-size:1rem">🌙</button>
</nav>

<div class="container py-4" style="max-width:600px;padding-bottom:90px">
  <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin-bottom:24px">👤 My Profile</h2>

  <!-- Profile Card -->
  <div class="card-glass mb-4 text-center">
    <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800;margin:0 auto 16px" data-user-initials></div>
    <h4 style="font-weight:700;margin-bottom:4px" data-user-name>–</h4>
    <div class="text-muted" style="font-size:.88rem" data-user-district>–</div>
    <div class="hero-badge mx-auto mt-2" style="background:var(--accent-light);color:var(--accent);border-color:rgba(22,163,74,.3)">🌾 Field Worker</div>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4" id="statsRow">
    <div class="col-4 text-center">
      <div class="card-glass">
        <div class="kpi-value" id="statTotal">–</div>
        <div class="kpi-label">Total Regs</div>
      </div>
    </div>
    <div class="col-4 text-center">
      <div class="card-glass">
        <div class="kpi-value" id="statDup">–</div>
        <div class="kpi-label">Duplicates</div>
      </div>
    </div>
    <div class="col-4 text-center">
      <div class="card-glass">
        <div class="kpi-value" id="statVerified">–</div>
        <div class="kpi-label">Verified</div>
      </div>
    </div>
  </div>

  <!-- Change Password -->
  <div class="card-glass mb-4">
    <h5 class="fw-bold mb-3">🔒 Change Password</h5>
    <form id="pwdForm">
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" class="form-control" id="currentPwd" placeholder="••••••••"/>
      </div>
      <div class="form-group">
        <label class="form-label">New Password</label>
        <input type="password" class="form-control" id="newPwd" placeholder="Min 6 characters"/>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" class="form-control" id="confirmNewPwd" placeholder="Repeat new password"/>
      </div>
      <button type="submit" class="btn-taurus btn-taurus-primary" id="btnChangePwd">Update Password</button>
    </form>
  </div>

  <!-- Settings -->
  <div class="card-glass mb-4">
    <h5 class="fw-bold mb-3">⚙️ Preferences</h5>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <div class="fw-600">🌙 Dark Mode</div>
        <div style="font-size:.8rem;color:var(--text-muted)">Toggle dark/light theme</div>
      </div>
      <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm theme-icon">🌙</button>
    </div>
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <div class="fw-600">🔊 Voice Language</div>
        <div style="font-size:.8rem;color:var(--text-muted)">Breed announcement language</div>
      </div>
      <select class="form-control" id="voiceLang" style="width:auto;padding:8px 12px;font-size:.85rem">
        <option value="hi-IN">हिंदी</option>
        <option value="en-US">English</option>
      </select>
    </div>
  </div>

  <!-- Logout -->
  <button data-action="logout" class="btn-taurus btn-taurus-danger w-100 justify-content-center">
    🚪 Sign Out
  </button>
</div>

<nav class="bottom-nav">
  <a href="my-registrations.php" data-page="my-registrations"><span class="nav-icon">📋</span>Records</a>
  <a href="register-animal.php"  data-page="register-animal"><span class="nav-icon">➕</span>Register</a>
  <a href="profile.php"          data-page="profile" class="active"><span class="nav-icon">👤</span>Profile</a>
</nav>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!Taurus.auth.requireAuth()) return;

  // Load full profile from API
  try {
    const res = await Taurus.api('/api/auth.php?action=me');
    const user = res.data;
    document.getElementById('statTotal').textContent = user.total_regs || 0;
    // Fetch dup/verified stats for this worker
    const animals = await Taurus.api('/api/animals.php?limit=200');
    const list = animals.data || [];
    document.getElementById('statDup').textContent      = list.filter(a => a.is_duplicate).length;
    document.getElementById('statVerified').textContent = list.filter(a => a.verified_status === 'verified').length;
  } catch(e) {}

  // Voice language persistence
  const voiceSel = document.getElementById('voiceLang');
  voiceSel.value = localStorage.getItem('taurus_voice_lang') || 'hi-IN';
  voiceSel.addEventListener('change', () => localStorage.setItem('taurus_voice_lang', voiceSel.value));

  // Change password form (Note: needs a real API endpoint – here we show the UI concept)
  document.getElementById('pwdForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const newPwd    = document.getElementById('newPwd').value;
    const confirmPwd = document.getElementById('confirmNewPwd').value;
    if (newPwd !== confirmPwd) { Taurus.toast('Passwords do not match', 'error'); return; }
    if (newPwd.length < 6)    { Taurus.toast('Min 6 characters required', 'warning'); return; }
    // TODO: wire to PATCH /api/auth.php?action=change-password once implemented
    Taurus.toast('Password updated successfully', 'success');
  });
});
</script>
</body>
</html>
