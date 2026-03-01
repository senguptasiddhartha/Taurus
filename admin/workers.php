<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Worker Management – Taurus Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="page-wrapper">
  <?php include '_sidebar.php'; ?>
  <main class="main-content">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
      <div>
        <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">👷 Worker Management</h2>
        <div class="text-muted" style="font-size:.85rem">View and manage field workers</div>
      </div>
      <button data-action="logout" class="btn-taurus btn-taurus-danger btn-sm">Logout</button>
    </div>

    <!-- Stats row -->
    <div class="row g-3 mb-4">
      <div class="col-4">
        <div class="kpi-card"><div class="kpi-icon" style="background:rgba(59,130,246,.12)">👷</div><div class="kpi-value" id="statTotal">–</div><div class="kpi-label">Total Workers</div></div>
      </div>
      <div class="col-4">
        <div class="kpi-card"><div class="kpi-icon" style="background:rgba(22,163,74,.12)">✅</div><div class="kpi-value" id="statActive">–</div><div class="kpi-label">Active</div></div>
      </div>
      <div class="col-4">
        <div class="kpi-card"><div class="kpi-icon" style="background:rgba(239,68,68,.12)">🚫</div><div class="kpi-value" id="statBlocked">–</div><div class="kpi-label">Blocked</div></div>
      </div>
    </div>

    <div class="chart-wrap">
      <div class="chart-title mb-3">All Field Workers</div>
      <div id="tableLoading" class="text-center py-4 text-muted">Loading…</div>
      <div class="table-responsive" id="workersTable" style="display:none">
        <table class="taurus-table">
          <thead>
            <tr>
              <th>Worker</th><th>Email</th><th>District</th>
              <th>Registrations</th><th>Duplicates</th>
              <th>Joined</th><th>Status</th><th>Action</th>
            </tr>
          </thead>
          <tbody id="workersTbody"></tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!Taurus.auth.requireAdmin()) return;

  async function loadWorkers() {
    try {
      const res = await Taurus.api('/api/workers.php');
      const workers = res.data || [];

      document.getElementById('statTotal').textContent   = workers.length;
      document.getElementById('statActive').textContent  = workers.filter(w => !w.is_blocked).length;
      document.getElementById('statBlocked').textContent = workers.filter(w => w.is_blocked).length;

      document.getElementById('tableLoading').style.display = 'none';
      document.getElementById('workersTable').style.display = 'block';

      document.getElementById('workersTbody').innerHTML = workers.map(w => `
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="width:36px;height:36px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem">
                ${w.name.split(' ').map(n=>n[0]).join('').substring(0,2).toUpperCase()}
              </div>
              <strong style="font-size:.88rem">${w.name}</strong>
            </div>
          </td>
          <td style="font-size:.82rem">${w.email}</td>
          <td>${w.district || '–'}</td>
          <td><strong>${w.total_registrations || 0}</strong></td>
          <td>
            ${(w.duplicate_flags||0) > 0
              ? `<span style="color:var(--danger);font-weight:700">${w.duplicate_flags}</span>`
              : '0'}
          </td>
          <td style="font-size:.78rem">${Taurus.formatDate(w.created_at)}</td>
          <td>
            <span style="font-size:.78rem;padding:3px 10px;border-radius:20px;font-weight:600;
              background:${w.is_blocked?'rgba(239,68,68,.12)':'rgba(22,163,74,.12)'};
              color:${w.is_blocked?'var(--danger)':'var(--accent)'}">
              ${w.is_blocked ? '🚫 Blocked' : '✅ Active'}
            </span>
          </td>
          <td>
            <button class="btn-taurus btn-sm" style="padding:6px 12px;border-radius:20px;font-size:.75rem;font-weight:600;
              background:${w.is_blocked?'rgba(22,163,74,.15)':'rgba(239,68,68,.15)'};
              color:${w.is_blocked?'var(--accent)':'var(--danger)'};border:1px solid ${w.is_blocked?'var(--accent)':'var(--danger)'}"
              onclick="toggleBlock('${w.id}', ${w.is_blocked})">
              ${w.is_blocked ? 'Activate' : 'Block'}
            </button>
          </td>
        </tr>
      `).join('');
    } catch (err) {
      Taurus.toast('Error: ' + err.message, 'error');
    }
  }

  window.toggleBlock = async (id, currentlyBlocked) => {
    try {
      await Taurus.api('/api/workers.php?id=' + id, {
        method: 'PATCH',
        body: { is_blocked: !currentlyBlocked },
      });
      Taurus.toast(currentlyBlocked ? 'Worker activated' : 'Worker blocked', 'success');
      await loadWorkers();
    } catch (err) {
      Taurus.toast('Failed: ' + err.message, 'error');
    }
  };

  loadWorkers();
});
</script>
</body>
</html>
