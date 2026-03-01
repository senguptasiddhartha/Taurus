<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Confirm Registration – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<nav class="top-navbar">
  <div class="navbar-brand">🐄 <span class="brand-dot">Taurus</span></div>
  <div>
    <a href="register-animal.php" class="btn-taurus btn-taurus-outline btn-sm">← Back</a>
  </div>
</nav>

<div class="container py-4" style="max-width:680px">
  <div class="mb-4">
    <h2 style="font-family:'Outfit',sans-serif;font-weight:800">📋 Confirm Registration</h2>
    <p class="text-muted">Review details and confirm to save to national database</p>
  </div>

  <!-- Animal ID -->
  <div class="card-glass mb-3">
    <div class="d-flex align-items-center gap-3 mb-3">
      <div style="font-size:2rem">🆔</div>
      <div>
        <div style="font-size:.8rem;color:var(--text-muted);font-weight:600;text-transform:uppercase">Registration ID</div>
        <div class="reg-id-display" id="registrationId">Generating…</div>
      </div>
    </div>
  </div>

  <!-- Breed Result -->
  <div class="card-glass mb-3">
    <div class="d-flex align-items-center gap-3">
      <img id="animalThumb" style="width:80px;height:80px;object-fit:cover;border-radius:12px;border:2px solid var(--border)" alt="Animal"/>
      <div class="flex-1">
        <div style="font-size:.8rem;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-bottom:4px">Detected Breed</div>
        <div style="font-size:1.4rem;font-weight:800;font-family:'Outfit',sans-serif" id="breedDisplay">–</div>
        <div style="font-size:.85rem;color:var(--text-muted)" id="confidenceDisplay">–</div>
      </div>
    </div>
  </div>

  <!-- GPS Location -->
  <div class="card-glass mb-3">
    <h6 class="fw-bold mb-3">📍 GPS Location</h6>
    <div id="gpsLoading" class="d-flex align-items-center gap-2 text-muted">
      <div class="spinner-border spinner-border-sm text-success" role="status"></div>
      <span>Fetching GPS coordinates…</span>
    </div>
    <div id="gpsInfo" style="display:none">
      <div class="row g-2">
        <div class="col-6">
          <div style="font-size:.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:600">Latitude</div>
          <div id="latDisplay" class="fw-bold">–</div>
        </div>
        <div class="col-6">
          <div style="font-size:.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:600">Longitude</div>
          <div id="lonDisplay" class="fw-bold">–</div>
        </div>
        <div class="col-12 mt-1">
          <div style="font-size:.75rem;color:var(--text-muted);text-transform:uppercase;font-weight:600">Timestamp</div>
          <div id="tsDisplay" class="fw-bold">–</div>
        </div>
      </div>
    </div>
    <div id="gpsError" style="display:none" class="text-warning">
      ⚠️ GPS unavailable – location will be recorded as unknown
    </div>
  </div>

  <!-- Duplicate Check -->
  <div class="card-glass mb-4" id="dupCard">
    <h6 class="fw-bold mb-2">🔁 Duplicate Check</h6>
    <div class="d-flex align-items-center gap-2">
      <div id="dupBadge" class="badge-duplicate badge-ok">✅ Unique Animal</div>
      <div id="dupScore" class="text-muted" style="font-size:.8rem"></div>
    </div>
    <p id="dupMsg" class="text-muted mt-2 mb-0" style="font-size:.85rem">This animal appears to be a new registration.</p>
  </div>

  <!-- Worker info -->
  <div class="card-glass mb-4">
    <h6 class="fw-bold mb-2">👤 Field Worker</h6>
    <div class="row g-2" style="font-size:.88rem">
      <div class="col-6"><span class="text-muted">Name: </span><strong data-user-name></strong></div>
      <div class="col-6"><span class="text-muted">District: </span><strong data-user-district></strong></div>
    </div>
  </div>

  <!-- Action buttons -->
  <div class="d-flex gap-3">
    <a href="register-animal.php" class="btn-taurus btn-taurus-outline flex-1 justify-content-center">✕ Cancel</a>
    <button class="btn-taurus btn-taurus-primary flex-1 justify-content-center btn-large" id="btnConfirm">
      ✅ Confirm & Save
    </button>
  </div>
</div>

<!-- Bottom Nav -->
<nav class="bottom-nav">
  <a href="my-registrations.php" data-page="my-registrations"><span class="nav-icon">📋</span>Records</a>
  <a href="register-animal.php" data-page="register-animal"><span class="nav-icon">➕</span>Register</a>
  <a href="profile.php" data-page="profile"><span class="nav-icon">👤</span>Profile</a>
</nav>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script src="../assets/js/voice.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!Taurus.auth.requireAuth()) return;

  const reg = Taurus.regFlow.get();
  if (!reg || !reg.breed) {
    Taurus.toast('No detection data found. Please detect breed first.', 'error');
    setTimeout(() => window.location.href = 'register-animal.php', 1500);
    return;
  }

  // Generate preview ID (will be confirmed by server)
  document.getElementById('registrationId').textContent = 'Taurus-' + new Date().getFullYear() + '-??????';
  document.getElementById('breedDisplay').textContent  = reg.breed;
  document.getElementById('confidenceDisplay').textContent = 'Confidence: ' + reg.confidence + '%';

  // Thumbnail
  if (reg.image) document.getElementById('animalThumb').src = reg.image;

  // Timestamp
  document.getElementById('tsDisplay').textContent = new Date().toLocaleString('en-IN');

  // GPS
  let lat = 0, lon = 0;
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      pos => {
        lat = pos.coords.latitude; lon = pos.coords.longitude;
        document.getElementById('latDisplay').textContent = lat.toFixed(6);
        document.getElementById('lonDisplay').textContent = lon.toFixed(6);
        document.getElementById('gpsLoading').style.display = 'none';
        document.getElementById('gpsInfo').style.display = 'block';
      },
      () => {
        document.getElementById('gpsLoading').style.display = 'none';
        document.getElementById('gpsError').style.display = 'block';
      }
    );
  } else {
    document.getElementById('gpsLoading').style.display = 'none';
    document.getElementById('gpsError').style.display = 'block';
  }

  // Confirm & save
  document.getElementById('btnConfirm').addEventListener('click', async () => {
    const btn = document.getElementById('btnConfirm');
    btn.disabled = true; btn.textContent = 'Saving…';

    try {
      const res = await Taurus.api('/api/animals.php', {
        method: 'POST',
        body: {
          breed:       reg.breed,
          confidence:  reg.confidence,
          top3:        reg.top3,
          image:       reg.image,
          image_hash:  reg.image_hash,
          embedding:   reg.embedding,
          latitude:    lat,
          longitude:   lon,
        },
      });
      const d = res.data;

      // Update UI
      document.getElementById('registrationId').textContent = d.registration_id;

      // Duplicate update
      if (d.is_duplicate) {
        document.getElementById('dupBadge').className = 'badge-duplicate';
        document.getElementById('dupBadge').textContent = '⚠️ Possible Duplicate';
        document.getElementById('dupScore').textContent = '(' + d.duplicate_score + '% similarity)';
        document.getElementById('dupMsg').textContent = 'This animal may already be registered. Please verify manually.';
        Voice.speakDuplicate();
        Taurus.toast('Duplicate alert! Saved with flag.', 'warning');
      } else {
        Voice.speakRegistered(d.registration_id);
        Taurus.toast('Animal registered successfully!', 'success');
      }

      Taurus.regFlow.clear();
      // Save final ID for view
      Taurus.storage.set('taurus_last_animal', d.animal_id);

      btn.textContent = '✅ Saved!';
      setTimeout(() => window.location.href = 'animal-detail.php?id=' + d.animal_id, 1500);
    } catch (err) {
      Taurus.toast('Failed to save: ' + err.message, 'error');
      btn.disabled = false; btn.textContent = '✅ Confirm & Save';
    }
  });
});
</script>
</body>
</html>
