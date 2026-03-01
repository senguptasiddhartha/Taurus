<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Taurus – AI Livestock Breed Recognition System</title>
  <meta name="description" content="National Livestock Intelligence Infrastructure – AI-powered breed recognition, geo-tagging and duplicate detection for field workers."/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    /* Landing-specific */
    .nav-landing {
      position: fixed; top: 0; left: 0; right: 0;
      z-index: 1000;
      display: flex; align-items: center; justify-content: space-between;
      padding: 16px 32px;
      background: rgba(13,40,24,0.85);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid rgba(255,255,255,0.07);
      transition: all 0.3s;
    }
    .nav-landing.scrolled { background: rgba(13,40,24,0.98); }
    .nav-logo { font-family: 'Outfit',sans-serif; font-size: 1.3rem; font-weight: 800; color: #fff; display: flex; align-items: center; gap: 10px; }
    .nav-logo span { color: #4ade80; }
    .features-section { padding: 100px 0; background: var(--bg-primary); }
    .how-section { padding: 80px 0; background: var(--bg-secondary); }
    .step-connector { width: 2px; height: 40px; background: linear-gradient(to bottom, #16a34a, transparent); margin: 0 auto; }
    .animal-img { border-radius: 24px; box-shadow: 0 20px 60px rgba(0,0,0,0.4); width: 100%; object-fit: cover; }
    .stats-bar { background: rgba(22,163,74,0.08); border: 1px solid rgba(22,163,74,0.2); border-radius: 16px; padding: 32px; margin-top: 48px; }
    .stat-item { text-align: center; }
    .stat-num { font-family: 'Outfit',sans-serif; font-size: 2.5rem; font-weight: 800; color: #4ade80; }
    .stat-lbl { font-size: 0.82rem; color: rgba(255,255,255,0.6); margin-top: 4px; }
  </style>
</head>
<body>

<!-- ===== NAV ===== -->
<nav class="nav-landing" id="mainNav">
  <div class="nav-logo">🐄 <span>Taurus</span></div>
  <div class="d-flex align-items-center gap-3">
    <a href="login.php" class="btn-taurus btn-taurus-outline btn-sm">Login</a>
    <a href="signup.php" class="btn-taurus btn-taurus-primary btn-sm">Register</a>
  </div>
</nav>

<!-- ===== HERO ===== -->
<section class="hero-section" id="home">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 hero-content fade-in-up">
        <h1 class="hero-title">
          AI-Based <span class="highlight">Livestock Breed</span> Recognition System
        </h1>
        <p class="hero-subtitle">
          Identify, register, and geo-tag livestock with AI precision. Equipped with duplicate detection and voice feedback for field workers across India.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="signup.php" class="btn-taurus btn-taurus-primary btn-large">
            🚀 Start Registration
          </a>
          <a href="#features" class="btn-taurus btn-taurus-outline btn-large" style="color:#4ade80;border-color:#4ade80;">
            Learn More ↓
          </a>
        </div>
        <div class="stats-bar">
          <div class="row g-3">
            <div class="col-4 stat-item"><div class="stat-num">4</div><div class="stat-lbl">Breeds Detected</div></div>
            <div class="col-4 stat-item"><div class="stat-num">90%</div><div class="stat-lbl">Accuracy</div></div>
            <div class="col-4 stat-item"><div class="stat-num">2+</div><div class="stat-lbl">Languages</div></div>
          </div>
        </div>
      </div>
      <div class="col-lg-6 position-relative fade-in-up" style="animation-delay:.2s">
        <div class="hero-image-wrap">
          <img src="../assets/img/hero-cow.jpg" alt="AI Livestock Detection" class="animal-img"
            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'"/>
          <div style="display:none;min-height:420px;background:rgba(22,163,74,0.08);border-radius:24px;border:2px dashed rgba(22,163,74,0.3);align-items:center;justify-content:center;flex-direction:column;gap:12px;">
            <div style="font-size:5rem">🐄</div>
            <div style="color:#4ade80;font-weight:600">Livestock AI Detection</div>
          </div>
          <!-- Floating cards -->
          <div class="hero-float-card fc1">✅ Breed: Gir &nbsp;89%</div>
          <div class="hero-float-card fc2">📍 GPS Tagged</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== FEATURES ===== -->
<section class="features-section" id="features">
  <div class="container">
    <div class="text-center mb-5">
      <div class="hero-badge mx-auto mb-3" style="background:var(--accent-light);color:var(--accent);border-color:rgba(22,163,74,0.3);">Key Capabilities</div>
      <h2 class="section-title">Powered by Cutting-Edge AI</h2>
      <p class="section-sub">Everything a field worker needs — in one mobile-first app</p>
    </div>
    <div class="row g-4">
      <?php
      $features = [
        ['🧠','AI Breed Detection','MobileNetV2 model identifies Gir, Sahiwal, Murrah & Crossbreed with top-3 predictions and confidence scores.'],
        ['🔁','Duplicate Detection','Cosine similarity on image embeddings flags if the same animal was already registered — preventing fraud.'],
        ['📍','Geo-Tagging','Auto-captures GPS coordinates at the time of registration for district-wise tracking.'],
        ['🔊','Voice Output','Announces the breed and confidence in Hindi or English using Web Speech API for easy field use.'],
        ['🌡️','Explainable AI','Grad-CAM heatmap highlights the horn/hump region so the worker understands what the AI is looking at.'],
        ['📊','Admin Analytics','Full dashboard with breed distribution, monthly trends, district maps, and fraud/duplicate alerts.'],
      ];
      foreach ($features as [$icon, $title, $desc]):?>
      <div class="col-md-6 col-lg-4">
        <div class="card-glass h-100">
          <div class="feature-icon"><?= $icon ?></div>
          <h5 style="font-weight:700;font-size:1.05rem;margin-bottom:8px"><?= $title ?></h5>
          <p style="color:var(--text-secondary);font-size:.88rem;margin:0"><?= $desc ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="how-section" id="how">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title">How It Works</h2>
      <p class="section-sub">3 simple steps for field registration</p>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $steps = [
        ['1','📷 Capture Photo','Open the app, grant camera permission, and take a clear photo of the animal. You can also upload from gallery.'],
        ['2','🤖 AI Detects Breed','The AI model analyzes the image and returns the top breed with confidence score, heatmap, and voice response.'],
        ['3','✅ Confirm & Save','Review the auto-generated ID, GPS location, and duplicate status. Tap Confirm to save to the national database.'],
      ];
      foreach ($steps as [$num, $title, $desc]):?>
      <div class="col-md-4">
        <div class="text-center">
          <div class="step-circle"><?= $num ?></div>
          <h5 style="font-weight:700;margin-bottom:8px"><?= $title ?></h5>
          <p style="color:var(--text-secondary);font-size:.9rem"><?= $desc ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5">
      <a href="signup.php" class="btn-taurus btn-taurus-primary btn-large">
        Get Started — It's Free
      </a>
    </div>
  </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="site-footer">
  <div class="container">
    <div class="row g-4 mb-4">
      <div class="col-md-4">
        <div class="nav-logo mb-2">🐄 <span>Taurus</span></div>
        <p style="color:rgba(255,255,255,.5);font-size:.85rem">National Livestock Intelligence Infrastructure. AI-powered livestock registration for India.</p>
      </div>
      <div class="col-md-4">
        <h5>Quick Links</h5>
        <ul style="list-style:none;padding:0;color:rgba(255,255,255,.6);font-size:.88rem">
          <li><a href="landing.php" style="color:rgba(255,255,255,.6)">Home</a></li>
          <li><a href="login.php" style="color:rgba(255,255,255,.6)">Login</a></li>
          <li><a href="signup.php" style="color:rgba(255,255,255,.6)">Sign Up</a></li>
          <li><a href="../admin/login.php" style="color:rgba(255,255,255,.6)">Admin</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h5>Contact</h5>
        <ul style="list-style:none;padding:0;color:rgba(255,255,255,.6);font-size:.88rem">
          <li>📧 support@Taurus.gov.in</li>
          <li>📞 1800-XXX-XXXX (Toll Free)</li>
          <li>🌐 Ministry of Agriculture, Govt. of India</li>
        </ul>
      </div>
    </div>
    <div class="divider" style="border-color:rgba(255,255,255,.1)"></div>
    <div class="text-center" style="color:rgba(255,255,255,.4);font-size:.8rem">
      Developed by Siddhartha Sengupta &amp; Jenee Das. All rights reserved.
    </div>
  </div>
</footer>

<script>
  // Navbar scroll effect
  window.addEventListener('scroll', () => {
    document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 40);
  });
</script>
<script src="../assets/js/app.js"></script>
<script src="../assets/js/chatbot.js"></script>
</body>
</html>
