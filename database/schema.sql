-- ============================================================
-- Taurus – National Livestock Intelligence Infrastructure
-- database/schema.sql — Full PostgreSQL / Supabase Schema
-- Run this in your Supabase SQL editor
-- ============================================================

-- Enable pgvector extension for embedding similarity (optional)
-- CREATE EXTENSION IF NOT EXISTS vector;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'worker' CHECK (role IN ('worker', 'district_officer', 'super_admin')),
    district TEXT,
    is_blocked BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- ============================================================
-- ANIMALS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS animals (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,
    registration_id TEXT UNIQUE NOT NULL,
    image_url TEXT,
    image_hash TEXT,
    breed TEXT NOT NULL,
    confidence NUMERIC(5,2),
    top3_predictions JSONB,          -- [{breed, confidence}, ...]
    latitude NUMERIC(10,7),
    longitude NUMERIC(10,7),
    address TEXT,
    duplicate_score NUMERIC(5,4),    -- cosine similarity score (0–1)
    is_duplicate BOOLEAN DEFAULT FALSE,
    duplicate_of UUID,               -- references animals(id)
    verified_status TEXT DEFAULT 'pending' CHECK (verified_status IN ('pending', 'verified', 'flagged')),
    worker_id UUID REFERENCES users(id) ON DELETE SET NULL,
    worker_name TEXT,
    worker_district TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

-- ============================================================
-- EMBEDDINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS embeddings (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,
    animal_id UUID UNIQUE REFERENCES animals(id) ON DELETE CASCADE,
    embedding_vector JSONB NOT NULL,  -- float array stored as JSON
    image_hash TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

-- ============================================================
-- SYSTEM SETTINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS system_settings (
    key TEXT PRIMARY KEY,
    value TEXT,
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Default settings
INSERT INTO system_settings (key, value) VALUES
    ('reg_id_prefix', 'Taurus'),
    ('voice_lang', 'hi-IN'),
    ('similarity_threshold', '0.90'),
    ('dark_mode', 'false')
ON CONFLICT (key) DO NOTHING;

-- ============================================================
-- INDEXES
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_animals_worker_id ON animals(worker_id);
CREATE INDEX IF NOT EXISTS idx_animals_breed ON animals(breed);
CREATE INDEX IF NOT EXISTS idx_animals_district ON animals(worker_district);
CREATE INDEX IF NOT EXISTS idx_animals_created_at ON animals(created_at);
CREATE INDEX IF NOT EXISTS idx_animals_is_duplicate ON animals(is_duplicate);
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

-- ============================================================
-- DEFAULT ADMIN ACCOUNT
-- Password: Admin@1234  (bcrypt hash below)
-- CHANGE THIS IMMEDIATELY IN PRODUCTION
-- ============================================================
INSERT INTO users (name, email, password_hash, role, district)
VALUES (
    'Super Admin',
    'admin@taurus.app',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- password: Admin@1234
    'super_admin',
    'National'
) ON CONFLICT (email) DO NOTHING;
