<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Animal Detail – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<nav class="top-navbar">
  <div class="navbar-brand">🐄 <span class="brand-dot">Taurus</span></div>
  <div><a href="my-registrations.php" class="btn-taurus btn-taurus-outline btn-sm">← Back</a></div>
</nav>

<div class="container py-4" style="max-width:800px;padding-bottom:90px">
  <div id="loadingState" class="text-center py-5">
    <div class="spinner-border text-success mb-2" role="status"></div>
    <p class="text-muted">Loading animal details…</p>
  </div>
  <div id="detailContent" style="display:none"></div>
</div>

<nav class="bottom-nav">
  <a href="my-registrations.php" data-page="my-registrations" class="active"><span class="nav-icon">📋</span>Records</a>
  <a href="register-animal.php"  data-page="register-animal"><span class="nav-icon">➕</span>Register</a>
  <a href="profile.php"          data-page="profile"><span class="nav-icon">👤</span>Profile</a>
</nav>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script src="../assets/js/voice.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!Taurus.auth.requireAuth()) return;

  const params = new URLSearchParams(window.location.search);
  const id = params.get('id');
  if (!id) { Taurus.toast('Invalid animal ID', 'error'); return; }

  try {
    const res = await Taurus.api('/api/animals.php?id=' + id);
    const animals = res.data;
    const a = Array.isArray(animals) ? animals[0] : animals;
    if (!a) { Taurus.toast('Animal not found', 'error'); return; }

    document.getElementById('loadingState').style.display = 'none';

    let top3Html = '';
    try {
      const top3 = typeof a.top3_predictions === 'string' ? JSON.parse(a.top3_predictions) : a.top3_predictions;
      if (Array.isArray(top3)) {
        top3Html = top3.map((item, i) => `
          <div class="mb-2 p-2 rounded-3" style="background:var(--bg-primary)">
            <div class="d-flex justify-content-between mb-1">
              <span class="fw-600">${i===0?'🥇':'🔹'} ${item.breed}</span>
              <span class="fw-bold" style="color:var(--accent)">${item.confidence}%</span>
            </div>
            <div class="breed-bar-track"><div class="breed-bar-fill" style="width:${item.confidence}%"></div></div>
          </div>
        `).join('');
      }
    } catch(e) {}

    const dupBadge = a.is_duplicate
      ? `<span class="badge-duplicate">⚠️ Possible Duplicate (${(a.duplicate_score*100).toFixed(1)}% similarity)</span>`
      : `<span class="badge-duplicate badge-ok">✅ Unique Animal</span>`;

    const statusColor = { pending: 'var(--warning)', verified: 'var(--accent)', flagged: 'var(--danger)' }[a.verified_status] || 'var(--text-muted)';

    document.getElementById('detailContent').style.display = 'block';
    document.getElementById('detailContent').innerHTML = `
      <div class="mb-3">
        <div class="reg-id-display mb-2">${a.registration_id}</div>
        <div class="d-flex align-items-center gap-2">
          ${dupBadge}
          <span style="font-size:.8rem;color:${statusColor};font-weight:600;text-transform:uppercase">${a.verified_status}</span>
        </div>
      </div>

      <!-- Image -->
      <div class="card-glass mb-3 p-0" style="overflow:hidden">
        ${a.image_url
          ? `<img src="${a.image_url}" alt="${a.breed}" style="width:100%;max-height:340px;object-fit:cover"/>`
          : `<div style="height:200px;display:flex;align-items:center;justify-content:center;font-size:5rem;background:var(--bg-primary)">🐄</div>`}
      </div>

      <!-- Breed & Confidence -->
      <div class="card-glass mb-3">
        <div class="row g-2 align-items-center">
          <div class="col-8">
            <div style="font-size:.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:600">Detected Breed</div>
            <div style="font-size:1.8rem;font-weight:800;font-family:'Outfit',sans-serif;color:var(--accent)">${a.breed}</div>
            <div style="font-size:.9rem;color:var(--text-secondary)">Confidence: <strong>${a.confidence}%</strong></div>
          </div>
          <div class="col-4 text-end">
            <button class="btn-taurus btn-taurus-outline btn-sm" onclick="Voice.speakBreed('${a.breed}', ${a.confidence})">🔊 Speak</button>
          </div>
        </div>
        <div class="divider"></div>
        <div style="font-size:.82rem;color:var(--text-muted);font-weight:600;margin-bottom:8px">TOP 3 PREDICTIONS</div>
        ${top3Html || '<p class="text-muted small">No prediction data</p>'}
      </div>

      <!-- Location -->
      <div class="card-glass mb-3">
        <h6 class="fw-bold">📍 Location</h6>
        <div class="row g-2" style="font-size:.88rem">
          <div class="col-6"><span class="text-muted">Latitude: </span><strong>${a.latitude ? Number(a.latitude).toFixed(6) : 'N/A'}</strong></div>
          <div class="col-6"><span class="text-muted">Longitude: </span><strong>${a.longitude ? Number(a.longitude).toFixed(6) : 'N/A'}</strong></div>
          <div class="col-12"><span class="text-muted">District: </span><strong>${a.worker_district || 'N/A'}</strong></div>
          <div class="col-12"><span class="text-muted">Registered: </span><strong>${Taurus.formatDateTime(a.created_at)}</strong></div>
        </div>
        ${a.latitude && a.longitude ? `
          <div class="mt-3">
            <a href="https://maps.google.com/?q=${a.latitude},${a.longitude}" target="_blank" class="btn-taurus btn-taurus-outline btn-sm">
              🗺️ View on Google Maps
            </a>
          </div>` : ''}
      </div>

      <!-- Worker -->
      <div class="card-glass mb-3">
        <h6 class="fw-bold">👤 Registered By</h6>
        <div style="font-size:.88rem">
          <span class="text-muted">Name: </span><strong>${a.worker_name || 'N/A'}</strong><br/>
          <span class="text-muted">District: </span><strong>${a.worker_district || 'N/A'}</strong>
        </div>
      </div>

      <!-- Actions -->
      <div class="d-flex gap-3 flex-wrap">
        <button class="btn-taurus btn-taurus-outline flex-1 justify-content-center" onclick="window.print()">🖨️ Print Report</button>
        <a href="my-registrations.php" class="btn-taurus btn-taurus-primary flex-1 justify-content-center">← All Records</a>
      </div>
    `;
  } catch (err) {
    Taurus.toast('Error: ' + err.message, 'error');
    document.getElementById('loadingState').style.display = 'none';
  }
});
</script>
</body>
</html>
