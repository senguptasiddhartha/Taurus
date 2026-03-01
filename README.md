# Taurus – National Livestock Intelligence Infrastructure
## AI-Based Livestock Breed Recognition & Registration System

### 🚀 Setup Guide

#### Prerequisites
- XAMPP (Apache + PHP 8.1+)
- Supabase account (free tier is sufficient)

---

### Step 1 – Supabase Setup
1. Create a project at [supabase.com](https://supabase.com)
2. Go to **SQL Editor** → paste contents of `database/schema.sql` → Run
3. Go to **Settings → API**:
   - Copy **Project URL** → `SUPABASE_URL` in `config/config.php`
   - Copy **anon/public key** → `SUPABASE_KEY` in `config/config.php`
4. Go to **Storage** → create a bucket named `animal-images` → set as **Public**

### Step 2 – Configure App
Edit `config/config.php`:
```php
define('SUPABASE_URL', 'https://YOUR_PROJECT.supabase.co');
define('SUPABASE_KEY', 'your_anon_key_here');
define('JWT_SECRET',   'your_own_random_secret_key');
```

### Step 3 – Run Locally
1. Start **XAMPP** → Start **Apache**
2. Open: `http://localhost/pashuai/`

---

### 👥 Demo Accounts

| Role | Email | Password |
|---|---|---|
| Admin | admin@taurus.app | Admin@1234 |
| Worker | (create via signup) | (set during signup) |

---

### 📁 Project Structure
```
pashuai/
├── config/          # App config + Supabase DB helper
├── includes/        # JWT auth + utility functions
├── api/             # PHP REST endpoints
│   ├── auth.php     # Signup / Login / Me
│   ├── animals.php  # Register / List / Delete
│   ├── detect.php   # AI breed detection (mock)
│   └── workers.php  # Worker management
├── pages/           # Field worker frontend
│   ├── landing.php          # Hero landing page
│   ├── login.php / signup.php
│   ├── register-animal.php  # Camera + AI detect
│   ├── registration-confirm.php  # GPS + Duplicate check
│   ├── my-registrations.php
│   ├── animal-detail.php
│   └── profile.php
├── admin/           # Admin dashboard
│   ├── login.php
│   ├── dashboard.php    # Charts + KPIs
│   ├── animals.php
│   ├── workers.php
│   ├── fraud.php
│   └── settings.php
├── assets/
│   ├── css/style.css    # Full design system
│   └── js/              # app.js, camera.js, voice.js, charts.js
└── database/schema.sql  # Full Supabase schema
```

---

### 🤖 AI Integration
The app ships with a **mock AI endpoint** (`api/detect.php`) that returns:
- Top 3 breed predictions (Gir, Sahiwal, Murrah, Crossbreed)
- Confidence percentages
- 128-dim mock embeddings for duplicate detection
- Voice text in Hindi/English

To use a **real model**, set in `config/config.php`:
```php
define('AI_ENDPOINT', 'http://your-fastapi-server/predict');
define('AI_MOCK', false);
```

Expected FastAPI response format:
```json
{
  "top3": [{"breed":"Gir","confidence":87}, ...],
  "heatmap_url": "...",
  "embedding": [0.12, 0.45, ...]
}
```

---

### 🎯 Hackathon Demo Flow
1. Open `http://localhost/pashuai/`
2. Click **Start Registration** → Sign up as a Field Worker
3. Go to **Register** → Upload a cow image
4. Click **Detect Breed** → Watch AI prediction, heatmap, confidence bars, and hear voice output
5. Click **Proceed** → See GPS coordinates and duplicate check result
6. **Confirm & Save** → Animal registered with unique ID
7. Switch to **Admin**: visit `http://localhost/pashuai/admin/login.php` (admin@taurus.app / Admin@1234)
8. Explore **Dashboard** charts → **Fraud Alerts** → **Workers** management
