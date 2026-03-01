<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>System Settings – Taurus Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="page-wrapper">
  <?php include '_sidebar.php'; ?>
  <main class="main-content">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
      <div>
        <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">⚙️ System Settings</h2>
        <div class="text-muted" style="font-size:.85rem">Configure global system behavior</div>
      </div>
      <button data-action="logout" class="btn-taurus btn-taurus-danger btn-sm">Logout</button>
    </div>

    <div class="row g-4">
      <!-- Registration ID Format -->
      <div class="col-md-6">
        <div class="card-glass">
          <h5 class="fw-bold mb-3">🆔 Registration ID Format</h5>
          <div class="form-group">
            <label class="form-label">ID Prefix</label>
            <input type="text" class="form-control" id="regPrefix" value="Taurus" placeholder="Taurus"/>
            <div style="font-size:.78rem;color:var(--text-muted);margin-top:6px">Preview: Taurus-2024-AB12CD</div>
          </div>
          <button class="btn-taurus btn-taurus-primary btn-sm" id="btnSavePrefix">Save Format</button>
        </div>
      </div>

      <!-- Voice Language -->
      <div class="col-md-6">
        <div class="card-glass">
          <h5 class="fw-bold mb-3">🔊 Default Voice Language</h5>
          <div class="form-group">
            <label class="form-label">Language for TTS Announcements</label>
            <select class="form-control" id="voiceLang">
              <option value="hi-IN">हिंदी (Hindi – India)</option>
              <option value="en-US">English (United States)</option>
              <option value="en-IN">English (India)</option>
            </select>
          </div>
          <button class="btn-taurus btn-taurus-primary btn-sm" id="btnSaveVoice">Save Language</button>
        </div>
      </div>

      <!-- Similarity Threshold -->
      <div class="col-12">
        <div class="card-glass">
          <h5 class="fw-bold mb-1">🔁 Duplicate Detection Threshold</h5>
          <p class="text-muted" style="font-size:.85rem;margin-bottom:16px">
            If cosine similarity between two animal embeddings exceeds this threshold, a duplicate alert is raised.
          </p>
          <div class="d-flex align-items-center gap-4">
            <input type="range" id="simThreshold" min="0.85" max="0.95" step="0.01" value="0.90"
              style="flex:1;accent-color:var(--accent)"/>
            <div style="font-size:1.4rem;font-weight:800;font-family:'Outfit',sans-serif;color:var(--accent);min-width:60px" id="simValue">90%</div>
          </div>
          <div class="d-flex justify-content-between text-muted mt-1" style="font-size:.75rem">
            <span>85% (More sensitive)</span>
            <span>95% (Less sensitive)</span>
          </div>
          <div class="mt-3">
            <button class="btn-taurus btn-taurus-primary btn-sm" id="btnSaveThreshold">Save Threshold</button>
          </div>
        </div>
      </div>

      <!-- Dark / Light Mode -->
      <div class="col-md-6">
        <div class="card-glass">
          <h5 class="fw-bold mb-3">🌓 Appearance</h5>
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-600">Dark Mode</div>
              <div style="font-size:.82rem;color:var(--text-muted)">Currently active for admin portal</div>
            </div>
            <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm theme-icon">☀️ Light Mode</button>
          </div>
        </div>
      </div>

      <!-- System Info -->
      <div class="col-md-6">
        <div class="card-glass">
          <h5 class="fw-bold mb-3">ℹ️ System Information</h5>
          <table style="width:100%;font-size:.85rem">
            <tr><td class="text-muted py-1">Version</td><td class="fw-bold">1.0.0</td></tr>
            <tr><td class="text-muted py-1">PHP</td><td class="fw-bold"><?php echo PHP_VERSION; ?></td></tr>
            <tr><td class="text-muted py-1">Database</td><td class="fw-bold">Supabase (PostgreSQL)</td></tr>
            <tr><td class="text-muted py-1">AI Mode</td><td class="fw-bold" id="aiModeDisplay">Mock (Demo)</td></tr>
            <tr><td class="text-muted py-1">Server Time</td><td class="fw-bold"><?php echo date('d M Y, H:i'); ?></td></tr>
          </table>
        </div>
      </div>

      <!-- Danger Zone -->
      <div class="col-12">
        <div class="card-glass" style="border:1px solid rgba(239,68,68,.3)">
          <h5 class="fw-bold mb-2" style="color:var(--danger)">⛔ Danger Zone</h5>
          <p class="text-muted" style="font-size:.85rem">These actions are irreversible. Proceed with extreme caution.</p>
          <div class="d-flex flex-wrap gap-3">
            <button class="btn-taurus btn-taurus-danger btn-sm" onclick="Taurus.toast('Export: wire to a PHP export endpoint for production','info')">📤 Export All Data (CSV)</button>
            <button class="btn-taurus btn-sm" style="background:rgba(239,68,68,.1);color:var(--danger);border:1px solid var(--danger);padding:8px 16px;border-radius:50px;font-size:.8rem;font-weight:600"
              onclick="Taurus.toast('Action blocked in demo mode','warning')">🗑️ Clear All Embeddings</button>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!Taurus.auth.requireAdmin()) return;

  // Threshold slider
  const slider = document.getElementById('simThreshold');
  const val    = document.getElementById('simValue');
  const saved  = parseFloat(Taurus.storage.get('taurus_sim_threshold') || '0.90');
  slider.value = saved;
  val.textContent = Math.round(saved * 100) + '%';
  slider.addEventListener('input', () => {
    val.textContent = Math.round(parseFloat(slider.value) * 100) + '%';
  });

  document.getElementById('btnSaveThreshold').addEventListener('click', () => {
    Taurus.storage.set('taurus_sim_threshold', slider.value);
    Taurus.toast('Threshold saved: ' + Math.round(parseFloat(slider.value)*100) + '%', 'success');
  });

  // Prefix
  const prefixSaved = Taurus.storage.get('taurus_reg_prefix') || 'Taurus';
  document.getElementById('regPrefix').value = prefixSaved;
  document.getElementById('btnSavePrefix').addEventListener('click', () => {
    Taurus.storage.set('taurus_reg_prefix', document.getElementById('regPrefix').value.trim() || 'Taurus');
    Taurus.toast('Registration ID format saved', 'success');
  });

  // Voice
  const voiceSaved = Taurus.storage.get('taurus_voice_lang') || 'hi-IN';
  document.getElementById('voiceLang').value = voiceSaved;
  document.getElementById('btnSaveVoice').addEventListener('click', () => {
    Taurus.storage.set('taurus_voice_lang', document.getElementById('voiceLang').value);
    Taurus.toast('Voice language saved', 'success');
  });

  // Theme icon
  const themeBtn = document.querySelector('.theme-icon');
  if (themeBtn) themeBtn.textContent = Taurus.theme.get() === 'dark' ? '☀️ Light Mode' : '🌙 Dark Mode';
});
</script>
</body>
</html>
