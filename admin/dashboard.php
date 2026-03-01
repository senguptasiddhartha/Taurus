<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="page-wrapper">

  <!-- ===== SIDEBAR ===== -->
  <?php include '_sidebar.php'; ?>

  <!-- ===== MAIN CONTENT ===== -->
  <main class="main-content">
    <!-- Top bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
      <div>
        <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">📊 Dashboard</h2>
        <div class="text-muted" style="font-size:.85rem">Real-time livestock registration overview</div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm theme-icon" style="width:38px;height:38px;padding:0;border-radius:50%;font-size:1rem">🌙</button>
        <div style="width:38px;height:38px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem" data-user-initials></div>
        <button data-action="logout" class="btn-taurus btn-taurus-danger btn-sm">Logout</button>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4" id="kpiRow">
      <div class="col-6 col-lg-3">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(22,163,74,.12)">🐄</div>
          <div class="kpi-value" id="kpiTotal">–</div>
          <div class="kpi-label">Total Animals</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(59,130,246,.12)">👷</div>
          <div class="kpi-value" id="kpiWorkers">–</div>
          <div class="kpi-label">Field Workers</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(239,68,68,.12)">⚠️</div>
          <div class="kpi-value" id="kpiDups">–</div>
          <div class="kpi-label">Duplicate Flags</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="kpi-card">
          <div class="kpi-icon" style="background:rgba(245,158,11,.12)">⏳</div>
          <div class="kpi-value" id="kpiPending">–</div>
          <div class="kpi-label">Pending Verify</div>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
      <div class="col-lg-5">
        <div class="chart-wrap" style="height:300px">
          <div class="chart-title">🥧 Breed Distribution</div>
          <canvas id="breedPieChart"></canvas>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="chart-wrap" style="height:300px">
          <div class="chart-title">📅 Monthly Registrations</div>
          <canvas id="monthlyBarChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Duplicates + Districts -->
    <div class="row g-3 mb-4">
      <div class="col-lg-6">
        <div class="chart-wrap" style="height:260px">
          <div class="chart-title">🔁 Duplicate Trend</div>
          <canvas id="dupLineChart"></canvas>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="chart-wrap" style="height:260px">
          <div class="chart-title">🗺️ Top Districts</div>
          <canvas id="districtBarChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Recent Registrations -->
    <div class="chart-wrap mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="chart-title">🕐 Recent Registrations</div>
        <a href="animals.php" class="btn-taurus btn-taurus-outline btn-sm">View All →</a>
      </div>
      <div id="recentLoading" class="text-center py-3 text-muted">Loading…</div>
      <div class="table-responsive" id="recentTable" style="display:none">
        <table class="taurus-table">
          <thead>
            <tr><th>Registration ID</th><th>Breed</th><th>Confidence</th><th>District</th><th>Worker</th><th>Date</th><th>Status</th></tr>
          </thead>
          <tbody id="recentTbody"></tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script src="../assets/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!Taurus.auth.requireAdmin()) return;

  // Load all animals + workers
  try {
    const [animalsRes, workersRes] = await Promise.all([
      Taurus.api('/api/animals.php?limit=200'),
      Taurus.api('/api/workers.php'),
    ]);
    const animals = animalsRes.data || [];
    const workers = workersRes.data || [];

    // KPIs
    document.getElementById('kpiTotal').textContent   = animals.length;
    document.getElementById('kpiWorkers').textContent = workers.length;
    document.getElementById('kpiDups').textContent    = animals.filter(a => a.is_duplicate).length;
    document.getElementById('kpiPending').textContent = animals.filter(a => a.verified_status === 'pending').length;

    // ---- Breed Pie ----
    const breedCounts = {};
    animals.forEach(a => { breedCounts[a.breed] = (breedCounts[a.breed] || 0) + 1; });
    const breeds = Object.keys(breedCounts);
    TaurusCharts.breedPie('breedPieChart', breeds, breeds.map(b => breedCounts[b]));

    // ---- Monthly Bar ----
    const monthMap = {};
    animals.forEach(a => {
      const m = new Date(a.created_at).toLocaleDateString('en-IN', { month: 'short', year: '2-digit' });
      monthMap[m] = (monthMap[m] || 0) + 1;
    });
    const months = Object.keys(monthMap).slice(-6);
    TaurusCharts.monthlyBar('monthlyBarChart', months, months.map(m => monthMap[m]));

    // ---- Dup Line ----
    const dupMonthMap = {};
    animals.filter(a => a.is_duplicate).forEach(a => {
      const m = new Date(a.created_at).toLocaleDateString('en-IN', { month: 'short', year: '2-digit' });
      dupMonthMap[m] = (dupMonthMap[m] || 0) + 1;
    });
    const dupMonths = months; // same months
    TaurusCharts.duplicateLine('dupLineChart', dupMonths, dupMonths.map(m => dupMonthMap[m] || 0));

    // ---- District Bar ----
    const districtMap = {};
    animals.forEach(a => { if(a.worker_district) districtMap[a.worker_district] = (districtMap[a.worker_district]||0)+1; });
    const topDistricts = Object.entries(districtMap).sort((a,b)=>b[1]-a[1]).slice(0,6);
    TaurusCharts.districtBar('districtBarChart', topDistricts.map(d=>d[0]), topDistricts.map(d=>d[1]));

    // ---- Recent table ----
    document.getElementById('recentLoading').style.display = 'none';
    document.getElementById('recentTable').style.display = 'block';
    const recent = [...animals].sort((a,b) => new Date(b.created_at)-new Date(a.created_at)).slice(0,10);
    document.getElementById('recentTbody').innerHTML = recent.map(a => `
      <tr>
        <td><a href="animals.php?id=${a.id}" class="fw-bold text-accent" style="font-size:.85rem">${a.registration_id}</a></td>
        <td>${a.breed}</td>
        <td><strong>${a.confidence}%</strong></td>
        <td>${a.worker_district || '–'}</td>
        <td>${a.worker_name || '–'}</td>
        <td style="font-size:.8rem">${Taurus.formatDate(a.created_at)}</td>
        <td>${a.is_duplicate ? '<span class="badge-duplicate" style="font-size:.7rem">⚠️ Dup</span>' : '<span class="badge-duplicate badge-ok" style="font-size:.7rem">✅ OK</span>'}</td>
      </tr>
    `).join('');
  } catch (err) {
    Taurus.toast('Dashboard load error: ' + err.message, 'error');
  }
});
</script>
</body>
</html>
