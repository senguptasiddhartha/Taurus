<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register Animal – Taurus</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<!-- Top Navbar -->
<nav class="top-navbar">
  <div class="navbar-brand">🐄 <span class="brand-dot">Taurus</span></div>
  <div class="d-flex align-items-center gap-3">
    <button data-action="toggle-theme" class="btn-taurus btn-taurus-outline btn-sm theme-icon" style="width:40px;height:40px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:50%;font-size:1.1rem">🌙</button>
    <div class="d-flex align-items-center gap-2">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem" data-user-initials></div>
      <button data-action="logout" class="btn-taurus btn-taurus-outline btn-sm hide-mobile">Logout</button>
    </div>
  </div>
</nav>

<div class="container py-4" style="max-width:840px">
  <div class="mb-4">
    <h2 style="font-family:'Outfit',sans-serif;font-weight:800">🐄 Register New Animal</h2>
    <p class="text-muted">Capture or upload an image, detect the breed, then confirm registration</p>
  </div>

  <!-- STEP 1 – Image Capture -->
  <div class="card-glass mb-4">
    <h5 class="fw-bold mb-3">Step 1: Capture or Upload Image</h5>
    <div class="row g-3">
      <div class="col-12">
        <div class="camera-box" id="cameraBox">
          <video id="cameraVideo" playsinline style="display:none;width:100%;border-radius:16px;max-height:360px;object-fit:cover"></video>
          <canvas id="snapCanvas" style="display:none"></canvas>
          <img id="previewImg" style="display:none;width:100%;border-radius:16px;max-height:360px;object-fit:cover" alt="Preview"/>
          <div id="cameraPlaceholder" class="text-center p-4">
            <div style="font-size:4rem;margin-bottom:12px">📷</div>
            <p style="color:var(--text-muted);margin:0">Camera preview will appear here</p>
          </div>
        </div>
      </div>
      <div class="col-6">
        <button class="btn-taurus btn-taurus-outline w-100 justify-content-center" id="btnStartCamera">📷 Open Camera</button>
      </div>
      <div class="col-6">
        <label class="btn-taurus btn-taurus-outline w-100 justify-content-center" style="cursor:pointer">
          📁 Upload Image
          <input type="file" id="fileInput" accept="image/*" style="display:none"/>
        </label>
      </div>
      <div class="col-12" id="cameraBtns" style="display:none">
        <button class="btn-taurus btn-taurus-primary w-100 justify-content-center" id="btnSnap">📸 Take Photo</button>
      </div>
    </div>
    <!-- Image info -->
    <div id="imgInfo" class="mt-3" style="display:none">
      <div class="d-flex align-items-center gap-2">
        <span style="color:var(--accent);font-weight:600">✅ Image ready</span>
        <span id="imgSize" style="font-size:.8rem;color:var(--text-muted)"></span>
        <button class="btn-taurus btn-taurus-outline btn-sm ms-auto" id="btnClearImg">✕ Clear</button>
      </div>
    </div>
  </div>

  <!-- STEP 2 – Detect -->
  <div class="card-glass mb-4">
    <h5 class="fw-bold mb-3">Step 2: AI Breed Detection</h5>
    <button class="btn-taurus btn-taurus-primary btn-large w-100 justify-content-center" id="btnDetect" disabled>
      🧠 Detect Breed
    </button>

    <!-- Loading -->
    <div id="detectLoading" class="text-center py-4 mt-3" style="display:none">
      <div class="spinner-border text-success mb-2" role="status"></div>
      <p class="text-muted mb-0">Analyzing image with AI model…</p>
    </div>

    <!-- Results -->
    <div id="detectResults" style="display:none" class="mt-4">
      <div class="row g-3 mb-3">
        <!-- Heatmap & image overlay -->
        <div class="col-md-5">
          <div style="position:relative;border-radius:12px;overflow:hidden">
            <img id="heatmapBase" style="width:100%;border-radius:12px;max-height:220px;object-fit:cover" alt="Animal"/>
            <img id="heatmapOverlay" class="heatmap-overlay" alt="Heatmap overlay" style="display:none"/>
            <div style="position:absolute;bottom:8px;left:8px;background:rgba(0,0,0,.6);color:#fff;font-size:.72rem;padding:4px 10px;border-radius:20px">🌡️ Grad-CAM Heatmap</div>
          </div>
        </div>
        <!-- Top 3 predictions -->
        <div class="col-md-7">
          <div class="fw-bold mb-3" style="font-size:.9rem;color:var(--text-muted)">TOP 3 PREDICTIONS</div>
          <div id="breedList"></div>
        </div>
      </div>
      <!-- Voice button -->
      <div class="d-flex gap-2 flex-wrap">
        <button class="btn-taurus btn-taurus-outline btn-sm" id="btnVoice">🔊 Speak Result</button>
        <select class="form-control" id="voiceLang" style="width:auto;padding:8px 12px;font-size:.85rem">
          <option value="hi-IN">हिंदी</option>
          <option value="en-US">English</option>
        </select>
      </div>
    </div>
  </div>

  <!-- Proceed button -->
  <div id="proceedSection" style="display:none">
    <a href="registration-confirm.php" class="btn-taurus btn-taurus-primary btn-large w-100 justify-content-center">
      ✅ Proceed to Confirm Registration →
    </a>
  </div>
</div>

<!-- Bottom Nav (mobile) -->
<nav class="bottom-nav">
  <a href="my-registrations.php" data-page="my-registrations"><span class="nav-icon">📋</span>Records</a>
  <a href="register-animal.php"  data-page="register-animal"  class="active"><span class="nav-icon">➕</span>Register</a>
  <a href="profile.php"          data-page="profile"><span class="nav-icon">👤</span>Profile</a>
</nav>

<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script src="../assets/js/camera.js"></script>
<script src="../assets/js/voice.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!Taurus.auth.requireAuth()) return;

  let capturedImage = null;
  let detectionData = null;

  const cameraVideo   = document.getElementById('cameraVideo');
  const previewImg    = document.getElementById('previewImg');
  const cameraPlaceholder = document.getElementById('cameraPlaceholder');
  const snapCanvas    = document.getElementById('snapCanvas');
  const btnDetect     = document.getElementById('btnDetect');
  const btnStartCamera = document.getElementById('btnStartCamera');
  const cameraBtns    = document.getElementById('cameraBtns');
  const fileInput     = document.getElementById('fileInput');
  const imgInfo       = document.getElementById('imgInfo');
  const imgSize       = document.getElementById('imgSize');

  // ---- Set image & enable detect ----
  function setImage(base64) {
    capturedImage = base64;
    previewImg.src = base64;
    previewImg.style.display = 'block';
    cameraPlaceholder.style.display = 'none';
    cameraVideo.style.display = 'none';
    Camera.stop();
    cameraBtns.style.display = 'none';
    btnStartCamera.textContent = '📷 Retake';
    imgInfo.style.display = 'block';
    imgSize.textContent = Camera.sizeKB(base64) + ' KB';
    btnDetect.disabled = false;
  }

  // Clear image
  document.getElementById('btnClearImg').addEventListener('click', () => {
    capturedImage = null; detectionData = null;
    previewImg.style.display = 'none';
    cameraPlaceholder.style.display = 'block';
    imgInfo.style.display = 'none';
    document.getElementById('detectResults').style.display = 'none';
    document.getElementById('proceedSection').style.display = 'none';
    btnDetect.disabled = true;
    btnStartCamera.textContent = '📷 Open Camera';
  });

  // Camera start
  btnStartCamera.addEventListener('click', async () => {
    try {
      cameraPlaceholder.style.display = 'none';
      cameraVideo.style.display = 'block';
      await Camera.start(cameraVideo);
      cameraBtns.style.display = 'block';
    } catch (e) {
      Taurus.toast(e.message, 'error');
    }
  });

  // Snap
  document.getElementById('btnSnap').addEventListener('click', () => {
    const base64 = Camera.snap(cameraVideo, snapCanvas);
    setImage(base64);
  });

  // File upload
  fileInput.addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const maxMB = 5;
    if (file.size > maxMB * 1024 * 1024) { Taurus.toast(`Image too large (max ${maxMB}MB)`, 'error'); return; }
    const base64 = await Camera.compressFile(file);
    setImage(base64);
  });

  // ---- Detect breed ----
  document.getElementById('btnDetect').addEventListener('click', async () => {
    if (!capturedImage) { Taurus.toast('Please capture or upload an image first', 'warning'); return; }
    document.getElementById('detectLoading').style.display = 'block';
    document.getElementById('detectResults').style.display = 'none';
    btnDetect.disabled = true;

    try {
      const res = await Taurus.api('/api/detect.php', {
        method: 'POST',
        body: { image: capturedImage },
      });
      detectionData = res.data;
      showResults(detectionData);
      Taurus.regFlow.save({ ...detectionData, image: capturedImage });

      // Auto-speak
      Voice.setLang(document.getElementById('voiceLang').value);
      Voice.speakBreed(detectionData.breed, detectionData.confidence);
      if (detectionData.confidence < 60) Taurus.toast('Low confidence – consider retaking photo', 'warning');
    } catch (err) {
      Taurus.toast('Detection failed: ' + err.message, 'error');
    } finally {
      document.getElementById('detectLoading').style.display = 'none';
      btnDetect.disabled = false;
    }
  });

  function showResults(data) {
    document.getElementById('detectResults').style.display = 'block';
    document.getElementById('proceedSection').style.display = 'block';

    // Heatmap
    document.getElementById('heatmapBase').src = capturedImage;
    const overlay = document.getElementById('heatmapOverlay');
    overlay.src = data.heatmap_url;
    overlay.style.display = 'block';
    overlay.onerror = () => { overlay.style.display = 'none'; };

    // Breed predictions
    const list = document.getElementById('breedList');
    list.innerHTML = '';
    data.top3.forEach((item, i) => {
      const isTop = i === 0;
      list.innerHTML += `
        <div class="mb-3 p-3 rounded-3 ${isTop ? 'breed-card-top' : ''}" style="background:${isTop?'':'var(--bg-primary)'}">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <div style="font-weight:700;font-size:${isTop?'1.1rem':'.95rem'}">${isTop?'🥇':'🔹'} ${item.breed}</div>
            <div style="font-weight:800;color:${isTop?'var(--accent)':'var(--text-muted)'}">
              ${item.confidence}%
            </div>
          </div>
          <div class="breed-bar-track">
            <div class="breed-bar-fill" style="width:${item.confidence}%;${!isTop?'background:linear-gradient(90deg,#94a3b8,#cbd5e1)':''}"></div>
          </div>
        </div>
      `;
    });
  }

  document.getElementById('btnVoice').addEventListener('click', () => {
    if (!detectionData) return;
    Voice.setLang(document.getElementById('voiceLang').value);
    Voice.speakBreed(detectionData.breed, detectionData.confidence);
  });
});
</script>
</body>
</html>
