<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Animal Management – Taurus Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="page-wrapper">
  <?php include '_sidebar.php'; ?>
  <main class="main-content">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
      <div>
        <h2 style="font-family:'Outfit',sans-serif;font-weight:800;margin:0">🐄 Animal Management</h2>
        <div class="text-muted" style="font-size:.85rem">View, filter, and manage all livestock registrations</div>
      </div>
      <div class="d-flex gap-2">
        <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm" style="width:38px;height:38px;padding:0;border-radius:50%;font-size:1rem">🌙</button>
        <button data-action="logout" class="btn-taurus btn-taurus-danger btn-sm">Logout</button>
      </div>
    </div>

    <!-- Filters -->
    <div class="chart-wrap mb-4">
      <div class="row g-3">
        <div class="col-md-3">
          <select class="form-control" id="fBreed">
            <option value="">All Breeds</option>
            <option>Gir</option><option>Sahiwal</option>
            <option>Murrah</option><option>Crossbreed</option>
          </select>
        </div>
        <div class="col-md-3">
          <select class="form-control" id="fDistrict">
            <option value="">All Districts</option>
          </select>
        </div>
        <div class="col-md-2">
          <input type="date" class="form-control" id="fDate" placeholder="Date from"/>
        </div>
        <div class="col-md-2">
          <select class="form-control" id="fDuplicate">
            <option value="">All</option>
            <option value="1">Duplicates Only</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn-taurus btn-taurus-primary w-100 justify-content-center" id="btnFilter">🔍 Filter</button>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="chart-wrap">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="chart-title">Registered Animals <span id="countBadge" style="font-size:.75rem;background:var(--accent);color:#fff;padding:2px 10px;border-radius:20px;margin-left:8px"></span></div>
      </div>
      <div id="tableLoading" class="text-center py-4 text-muted">Loading…</div>
      <div class="table-responsive" id="mainTable" style="display:none">
        <table class="taurus-table">
          <thead>
            <tr>
              <th>Image</th><th>Registration ID</th><th>Breed</th>
              <th>Confidence</th><th>District</th><th>Worker</th>
              <th>Date</th><th>Status</th><th>Action</th>
            </tr>
          </thead>
          <tbody id="animalTbody"></tbody>
        </table>
      </div>
      <div id="emptyState" style="display:none" class="text-center py-4 text-muted">No animals found</div>
    </div>

  </main>
</div>

<!-- Delete confirm modal -->
<div id="deleteModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;align-items:center;justify-content:center">
  <div class="card-glass" style="max-width:400px;width:90%">
    <h5 class="fw-bold mb-2">⚠️ Confirm Delete</h5>
    <p class="text-muted" style="font-size:.9rem">This will permanently remove the animal record and its embedding. This action cannot be undone.</p>
    <div class="d-flex gap-3 mt-3">
      <button class="btn-taurus btn-taurus-outline flex-1 justify-content-center" onclick="document.getElementById('deleteModal').style.display='none'">Cancel</button>
      <button class="btn-taurus btn-taurus-danger flex-1 justify-content-center" id="btnConfirmDelete">Delete</button>
    </div>
  </div>
</div>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!Taurus.auth.requireAdmin()) return;

  let allAnimals = [];
  let deleteId   = null;

  async function loadAnimals() {
    const breed = document.getElementById('fBreed').value;
    const district = document.getElementById('fDistrict').value;
    const date = document.getElementById('fDate').value;
    const dup  = document.getElementById('fDuplicate').value;

    document.getElementById('tableLoading').style.display = 'block';
    document.getElementById('mainTable').style.display    = 'none';
    document.getElementById('emptyState').style.display   = 'none';

    let url = '/api/animals.php?limit=200';
    if (breed) url += '&breed=' + encodeURIComponent(breed);
    if (district) url += '&district=' + encodeURIComponent(district);
    if (date) url += '&date=' + date;
    if (dup === '1') url += '&duplicate=1';

    try {
      const res = await Taurus.api(url);
      allAnimals = res.data || [];
      document.getElementById('countBadge').textContent = allAnimals.length;

      // Populate district filter
      const districts = [...new Set(allAnimals.map(a => a.worker_district).filter(Boolean))];
      const sel = document.getElementById('fDistrict');
      if (sel.options.length <= 1) {
        districts.forEach(d => { const o = new Option(d, d); sel.appendChild(o); });
      }

      document.getElementById('tableLoading').style.display = 'none';
      if (allAnimals.length === 0) { document.getElementById('emptyState').style.display = 'block'; return; }

      document.getElementById('mainTable').style.display = 'block';
      renderTable(allAnimals);
    } catch (err) {
      Taurus.toast('Error: ' + err.message, 'error');
      document.getElementById('tableLoading').style.display = 'none';
    }
  }

  function renderTable(animals) {
    document.getElementById('animalTbody').innerHTML = animals.map(a => `
      <tr>
        <td>
          ${a.image_url
            ? `<img src="${a.image_url}" style="width:44px;height:44px;object-fit:cover;border-radius:8px" alt=""/>`
            : `<div style="width:44px;height:44px;background:var(--bg-primary);border-radius:8px;display:flex;align-items:center;justify-content:center">🐄</div>`}
        </td>
        <td><span style="font-size:.82rem;font-family:monospace;font-weight:700">${a.registration_id}</span></td>
        <td><strong>${a.breed}</strong></td>
        <td>${a.confidence}%</td>
        <td>${a.worker_district || '–'}</td>
        <td style="font-size:.82rem">${a.worker_name || '–'}</td>
        <td style="font-size:.78rem">${Taurus.formatDate(a.created_at)}</td>
        <td>
          ${a.is_duplicate
            ? `<span class="badge-duplicate" style="font-size:.7rem">⚠️ Duplicate</span>`
            : `<span class="badge-duplicate badge-ok" style="font-size:.7rem">✅ Unique</span>`}
        </td>
        <td>
          <button class="btn-taurus btn-taurus-danger btn-sm" onclick="confirmDelete('${a.id}')">🗑️</button>
        </td>
      </tr>
    `).join('');
  }

  document.getElementById('btnFilter').addEventListener('click', loadAnimals);

  window.confirmDelete = (id) => {
    deleteId = id;
    document.getElementById('deleteModal').style.display = 'flex';
  };

  document.getElementById('btnConfirmDelete').addEventListener('click', async () => {
    if (!deleteId) return;
    try {
      await Taurus.api('/api/animals.php?id=' + deleteId, { method: 'DELETE' });
      Taurus.toast('Animal record deleted', 'success');
      document.getElementById('deleteModal').style.display = 'none';
      loadAnimals();
    } catch (err) {
      Taurus.toast('Delete failed: ' + err.message, 'error');
    }
  });

  loadAnimals();
});
</script>
</body>
</html>
