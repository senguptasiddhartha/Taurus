<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Registrations – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<nav class="top-navbar">
  <div class="navbar-brand">🐄 <span class="brand-dot">Taurus</span></div>
  <div class="d-flex align-items-center gap-2">
    <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm" style="width:38px;height:38px;padding:0;border-radius:50%;font-size:1rem" title="Toggle theme">🌙</button>
    <div style="width:36px;height:36px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem" data-user-initials></div>
  </div>
</nav>

<div class="container py-4" style="max-width:960px;padding-bottom:90px">
  <!-- Header -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">📋 My Registrations</h2>
      <p class="text-muted mb-0" style="font-size:.88rem">All animals registered by you</p>
    </div>
    <a href="register-animal.php" class="btn-taurus btn-taurus-primary">➕ New Registration</a>
  </div>

  <!-- Filters -->
  <div class="card-glass mb-4">
    <div class="row g-3">
      <div class="col-md-5">
        <input type="text" class="form-control" id="searchId" placeholder="🔍 Search by Registration ID…"/>
      </div>
      <div class="col-md-3">
        <input type="date" class="form-control" id="filterDate"/>
      </div>
      <div class="col-md-2">
        <select class="form-control" id="filterBreed">
          <option value="">All Breeds</option>
          <option>Gir</option><option>Sahiwal</option>
          <option>Murrah</option><option>Crossbreed</option>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn-taurus btn-taurus-outline w-100 justify-content-center" id="btnFilter">Filter</button>
      </div>
    </div>
  </div>

  <!-- Stats bar -->
  <div class="row g-3 mb-4" id="statsRow">
    <div class="col-4"><div class="kpi-card"><div class="kpi-icon" style="background:rgba(22,163,74,.12)">🐄</div><div class="kpi-value" id="statTotal">0</div><div class="kpi-label">Total</div></div></div>
    <div class="col-4"><div class="kpi-card"><div class="kpi-icon" style="background:rgba(239,68,68,.12)">⚠️</div><div class="kpi-value" id="statDup">0</div><div class="kpi-label">Duplicates</div></div></div>
    <div class="col-4"><div class="kpi-card"><div class="kpi-icon" style="background:rgba(59,130,246,.12)">✅</div><div class="kpi-value" id="statVerified">0</div><div class="kpi-label">Verified</div></div></div>
  </div>

  <!-- Loading -->
  <div id="loadingState" class="text-center py-5">
    <div class="spinner-border text-success mb-2" role="status"></div>
    <p class="text-muted">Loading registrations…</p>
  </div>

  <!-- Empty state -->
  <div id="emptyState" class="text-center py-5" style="display:none">
    <div style="font-size:4rem;margin-bottom:16px">🐄</div>
    <h5>No registrations yet</h5>
    <p class="text-muted">Start by registering your first animal</p>
    <a href="register-animal.php" class="btn-taurus btn-taurus-primary mt-2">➕ Register Animal</a>
  </div>

  <!-- Animal cards grid -->
  <div id="animalGrid" class="row g-3" style="display:none"></div>

  <!-- Pagination -->
  <div id="paginationWrap" class="d-flex justify-content-center gap-2 mt-4"></div>
</div>

<!-- Bottom Nav -->
<nav class="bottom-nav">
  <a href="my-registrations.php" data-page="my-registrations" class="active"><span class="nav-icon">📋</span>Records</a>
  <a href="register-animal.php"  data-page="register-animal"><span class="nav-icon">➕</span>Register</a>
  <a href="profile.php"          data-page="profile"><span class="nav-icon">👤</span>Profile</a>
</nav>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!Taurus.auth.requireAuth()) return;

  let currentPage = 1;

  async function loadAnimals(page = 1) {
    const searchId   = document.getElementById('searchId').value.trim();
    const filterDate = document.getElementById('filterDate').value;
    const filterBreed = document.getElementById('filterBreed').value;

    document.getElementById('loadingState').style.display = 'block';
    document.getElementById('animalGrid').style.display   = 'none';
    document.getElementById('emptyState').style.display   = 'none';

    let url = '/api/animals.php?page=' + page + '&limit=12';
    if (filterBreed) url += '&breed=' + encodeURIComponent(filterBreed);
    if (filterDate)  url += '&date=' + filterDate;

    try {
      const res = await Taurus.api(url);
      let animals = res.data || [];

      // Client-side ID search filter
      if (searchId) {
        animals = animals.filter(a => a.registration_id.toLowerCase().includes(searchId.toLowerCase()));
      }

      document.getElementById('loadingState').style.display = 'none';

      // Stats
      document.getElementById('statTotal').textContent   = animals.length;
      document.getElementById('statDup').textContent     = animals.filter(a => a.is_duplicate).length;
      document.getElementById('statVerified').textContent = animals.filter(a => a.verified_status === 'verified').length;

      if (animals.length === 0) {
        document.getElementById('emptyState').style.display = 'block';
        return;
      }

      document.getElementById('animalGrid').style.display = 'flex';
      document.getElementById('animalGrid').innerHTML = animals.map(a => `
        <div class="col-sm-6 col-lg-4">
          <div class="card-glass h-100" style="cursor:pointer" onclick="window.location.href='animal-detail.php?id=${a.id}'">
            <div style="position:relative;margin:-24px -24px 16px;border-radius:14px 14px 0 0;overflow:hidden;height:160px;background:var(--bg-primary)">
              ${a.image_url
                ? `<img src="${a.image_url}" style="width:100%;height:100%;object-fit:cover" alt="Animal"/>`
                : `<div style="height:100%;display:flex;align-items:center;justify-content:center;font-size:4rem">🐄</div>`}
              ${a.is_duplicate ? `<div style="position:absolute;top:8px;right:8px" class="badge-duplicate">⚠️ Dup</div>` : ''}
            </div>
            <div class="fw-bold" style="font-size:1rem;margin-bottom:4px">${a.breed}</div>
            <div class="text-muted" style="font-size:.78rem;margin-bottom:8px">${a.registration_id}</div>
            <div class="d-flex justify-content-between align-items-center">
              <div style="font-size:.8rem">
                🎯 <strong>${a.confidence}%</strong> confidence
              </div>
              <div style="font-size:.78rem;color:var(--text-muted)">${Taurus.formatDate(a.created_at)}</div>
            </div>
            ${a.latitude ? `<div class="mt-1" style="font-size:.75rem;color:var(--text-muted)">📍 ${Number(a.latitude).toFixed(4)}, ${Number(a.longitude).toFixed(4)}</div>` : ''}
          </div>
        </div>
      `).join('');

    } catch (err) {
      Taurus.toast('Failed to load: ' + err.message, 'error');
      document.getElementById('loadingState').style.display = 'none';
    }
  }

  document.getElementById('btnFilter').addEventListener('click', () => { currentPage = 1; loadAnimals(1); });
  document.getElementById('searchId').addEventListener('keyup', e => { if (e.key === 'Enter') loadAnimals(1); });

  loadAnimals();
});
</script>
</body>
</html>
