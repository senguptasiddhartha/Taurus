<!-- Taurus Admin Sidebar (included in all admin pages) -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <h2>🐄 Taurus <span style="color:#4ade80">Admin</span></h2>
    <div style="font-size:.75rem;color:rgba(255,255,255,.4);margin-top:4px" data-user-name></div>
  </div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" data-page="dashboard">
      <span>📊</span> Dashboard
    </a>
    <a href="animals.php" data-page="animals">
      <span>🐄</span> Animals
    </a>
    <a href="workers.php" data-page="workers">
      <span>👷</span> Workers
    </a>
    <a href="fraud.php" data-page="fraud">
      <span>⚠️</span> Fraud Alerts
    </a>
    <a href="settings.php" data-page="settings">
      <span>⚙️</span> Settings
    </a>
  </nav>
  <div style="padding:20px;border-top:1px solid rgba(255,255,255,.07)">
    <a href="../pages/login.php" style="color:rgba(255,255,255,.4);font-size:.78rem;display:flex;align-items:center;gap:6px;text-decoration:none">
      🔄 Field Worker View
    </a>
    <button data-action="logout" style="background:none;border:none;color:rgba(255,255,255,.4);font-size:.78rem;cursor:pointer;margin-top:8px;display:flex;align-items:center;gap:6px">
      🚪 Sign Out
    </button>
  </div>
</aside>
<script>
// Mark active sidebar link
document.addEventListener('DOMContentLoaded', () => {
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-nav a').forEach(a => {
    const page = a.getAttribute('data-page');
    if (page && path.includes(page)) a.classList.add('active');
  });
});
</script>
