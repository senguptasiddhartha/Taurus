<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Fraud Alerts – Taurus Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="page-wrapper">
  <?php include '_sidebar.php'; ?>
  <main class="main-content">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
      <div>
        <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">⚠️ Fraud Monitoring</h2>
        <div class="text-muted" style="font-size:.85rem">High-similarity alerts and duplicate hotspot districts</div>
      </div>
      <button data-action="logout" class="btn-taurus btn-taurus-danger btn-sm">Logout</button>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
      <div class="col-md-3 col-6">
        <div class="kpi-card" style="border-left:4px solid var(--danger)">
          <div class="kpi-icon" style="background:rgba(239,68,68,.12)">🔴</div>
          <div class="kpi-value" id="kpiHighAlert">–</div>
          <div class="kpi-label">High Alerts (&gt;95%)</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kpi-card" style="border-left:4px solid var(--warning)">
          <div class="kpi-icon" style="background:rgba(245,158,11,.12)">🟡</div>
          <div class="kpi-value" id="kpiMedAlert">–</div>
          <div class="kpi-label">Medium (90–95%)</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(22,163,74,.12)">✅</div>
          <div class="kpi-value" id="kpiVerified">–</div>
          <div class="kpi-label">Verified Clear</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(59,130,246,.12)">📍</div>
          <div class="kpi-value" id="kpiHotspot">–</div>
          <div class="kpi-label">Hotspot Districts</div>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <!-- Duplicate Alerts List -->
      <div class="col-lg-7">
        <div class="chart-wrap h-100">
          <div class="chart-title mb-3">🚨 Duplicate Registry Alerts</div>
          <div id="alertsLoading" class="text-center py-4 text-muted">Loading alerts…</div>
          <div id="alertsList" style="display:none"></div>
          <div id="alertsEmpty" style="display:none" class="text-center py-4 text-muted">
            <div style="font-size:3rem;margin-bottom:8px">✅</div>
            No duplicate alerts at this time
          </div>
        </div>
      </div>

      <!-- Hotspot Districts -->
      <div class="col-lg-5">
        <div class="chart-wrap h-100">
          <div class="chart-title mb-3">🗺️ Duplicate Hotspots by District</div>
          <div id="hotspotLoading" class="text-center py-4 text-muted">Loading…</div>
          <div id="hotspotList" style="display:none"></div>
        </div>
      </div>
    </div>

    <!-- Verification Table -->
    <div class="chart-wrap">
      <div class="chart-title mb-3">📋 Pending Manual Verification</div>
      <div class="table-responsive">
        <table class="taurus-table">
          <thead>
            <tr>
              <th>Reg ID</th><th>Breed</th><th>Similarity</th>
              <th>Worker</th><th>District</th><th>Date</th><th>Action</th>
            </tr>
          </thead>
          <tbody id="pendingTbody">
            <tr><td colspan="7" class="text-center text-muted py-3">Loading…</td></tr>
          </tbody>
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

  try {
    const res = await Taurus.api('/api/animals.php?limit=200');
    const all = res.data || [];
    const dups = all.filter(a => a.is_duplicate);

    const high   = dups.filter(a => a.duplicate_score >= 0.95);
    const medium = dups.filter(a => a.duplicate_score >= 0.90 && a.duplicate_score < 0.95);
    const verified = all.filter(a => a.verified_status === 'verified');

    // Hotspot districts
    const distMap = {};
    dups.forEach(a => { if(a.worker_district) distMap[a.worker_district] = (distMap[a.worker_district]||0)+1; });
    const hotspots = Object.entries(distMap).sort((a,b)=>b[1]-a[1]);

    document.getElementById('kpiHighAlert').textContent  = high.length;
    document.getElementById('kpiMedAlert').textContent   = medium.length;
    document.getElementById('kpiVerified').textContent   = verified.length;
    document.getElementById('kpiHotspot').textContent    = hotspots.length;

    // Alerts list
    document.getElementById('alertsLoading').style.display = 'none';
    if (dups.length === 0) {
      document.getElementById('alertsEmpty').style.display = 'block';
    } else {
      document.getElementById('alertsList').style.display = 'block';
      document.getElementById('alertsList').innerHTML = dups.slice(0,12).map(a => {
        const score = Math.round((a.duplicate_score||0) * 100);
        const severity = score >= 95 ? { color: 'var(--danger)', label: 'HIGH', icon: '🔴' }
          : { color: 'var(--warning)', label: 'MEDIUM', icon: '🟡' };
        return `
          <div class="d-flex align-items-start gap-3 mb-3 p-3 rounded-3" style="background:var(--bg-primary);border-left:4px solid ${severity.color}">
            <div style="font-size:1.4rem">${severity.icon}</div>
            <div class="flex-1" style="min-width:0">
              <div class="d-flex justify-content-between align-items-start">
                <span style="font-weight:700;font-size:.88rem;font-family:monospace">${a.registration_id}</span>
                <span style="font-size:.72rem;font-weight:700;color:${severity.color};background:${severity.color}15;padding:2px 8px;border-radius:20px">${severity.label}</span>
              </div>
              <div style="font-size:.8rem;color:var(--text-muted)">${a.breed} • ${a.worker_district||'N/A'} • ${Taurus.formatDate(a.created_at)}</div>
              <div style="font-size:.78rem;margin-top:4px">Similarity: <strong style="color:${severity.color}">${score}%</strong></div>
            </div>
          </div>
        `;
      }).join('');
    }

    // Hotspot districts
    document.getElementById('hotspotLoading').style.display = 'none';
    document.getElementById('hotspotList').style.display = 'block';
    if (hotspots.length === 0) {
      document.getElementById('hotspotList').innerHTML = '<p class="text-muted text-center py-3">No hotspots detected</p>';
    } else {
      const maxVal = hotspots[0][1];
      document.getElementById('hotspotList').innerHTML = hotspots.slice(0,8).map(([dist, count]) => {
        const pct = Math.round(count / maxVal * 100);
        return `
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1" style="font-size:.85rem">
              <span class="fw-600">${dist}</span>
              <span style="color:var(--danger);font-weight:700">${count} dups</span>
            </div>
            <div class="breed-bar-track">
              <div class="breed-bar-fill" style="width:${pct}%;background:linear-gradient(90deg,var(--danger),#f87171)"></div>
            </div>
          </div>`;
      }).join('');
    }

    // Pending verification table
    const pending = all.filter(a => a.verified_status === 'pending').slice(0, 15);
    document.getElementById('pendingTbody').innerHTML = pending.length === 0
      ? `<tr><td colspan="7" class="text-center text-muted py-3">No pending verifications</td></tr>`
      : pending.map(a => `
          <tr>
            <td style="font-family:monospace;font-size:.82rem;font-weight:700">${a.registration_id}</td>
            <td>${a.breed}</td>
            <td>${a.is_duplicate ? `<span style="color:var(--danger);font-weight:700">${Math.round((a.duplicate_score||0)*100)}%</span>` : '–'}</td>
            <td style="font-size:.82rem">${a.worker_name||'–'}</td>
            <td>${a.worker_district||'–'}</td>
            <td style="font-size:.78rem">${Taurus.formatDate(a.created_at)}</td>
            <td>
              <button class="btn-taurus btn-sm btn-taurus-primary" style="padding:4px 12px;font-size:.75rem"
                onclick="Taurus.toast('Verification flow: wire to PATCH /api/animals for production','info')">
                Verify
              </button>
            </td>
          </tr>
        `).join('');

  } catch (err) {
    Taurus.toast('Error: ' + err.message, 'error');
  }
});
</script>
</body>
</html>
