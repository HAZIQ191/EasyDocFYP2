<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EasyDoc Dental — Create Account</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/login.css">
<style>
/* ── Role tab selector ─────────────────────────────────── */
.reg-role-tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 24px;
}
.reg-role-tab {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 12px 8px;
  border: 2px solid var(--border, #e5e7eb);
  border-radius: var(--r, 10px);
  background: none;
  cursor: pointer;
  font-family: inherit;
  font-size: 12px;
  font-weight: 500;
  color: var(--text3, #9ca3af);
  transition: all .18s;
}
.reg-role-tab svg { width: 20px; height: 20px; fill: currentColor; }
.reg-role-tab:hover { border-color: var(--border-hover, #c4c9d4); color: var(--text2, #4b5563); }

.reg-role-tab.active-patient { border-color: var(--mint, #3ecf8e); color: var(--mint, #3ecf8e); background: #f0fdf7; }
.reg-role-tab.active-clinic  { border-color: #d4a017; color: #d4a017; background: #fffbeb; }
.reg-role-tab.active-doctor  { border-color: var(--navy, #1e3a5f); color: var(--navy, #1e3a5f); background: #f0f4fa; }

/* ── Clinic Places Picker ───────────────────────────────── */
.clinic-picker { position: relative; }

.clinic-results {
  position: absolute;
  top: calc(100% + 4px);
  left: 0; right: 0;
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: var(--r, 10px);
  box-shadow: 0 8px 28px rgba(0,0,0,.13);
  z-index: 999;
  max-height: 230px;
  overflow-y: auto;
}
.clinic-result-item {
  padding: 10px 14px;
  cursor: pointer;
  border-bottom: 1px solid var(--cream, #f7f6f3);
  transition: background .12s;
}
.clinic-result-item:last-child { border-bottom: none; }
.clinic-result-item:hover      { background: var(--cream, #f7f6f3); }
.clinic-result-name { font-size: 13px; font-weight: 500; color: var(--text1, #1a1a2e); }
.clinic-result-addr { font-size: 11px; color: var(--text3, #9ca3af); margin-top: 2px; }
.clinic-no-results  { padding: 12px 14px; font-size: 13px; color: var(--text3, #9ca3af); cursor: default; }

.clinic-selected {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-top: 8px;
  padding: 10px 12px;
  background: #f0faf4;
  border: 1px solid #a3d9b8;
  border-radius: var(--r, 10px);
  font-size: 12px;
  color: #1a5c37;
}
.clinic-selected-text  { flex: 1; }
.clinic-selected-name  { font-weight: 600; font-size: 13px; }
.clinic-selected-addr  { margin-top: 2px; color: #2d7a52; }
.clinic-clear-btn {
  background: none; border: none; cursor: pointer;
  color: #aaa; font-size: 15px; line-height: 1; padding: 0 2px; flex-shrink: 0;
}
.clinic-clear-btn:hover { color: #e53e3e; }

/* ── Register form panels ───────────────────────────────── */
.reg-panel { display: none; }
.reg-panel.active { display: block; }

/* ── Required star ─────────────────────────────────────── */
.req { color: #e53e3e; font-size: 11px; }

/* ── Info note ──────────────────────────────────────────── */
.reg-note {
  display: flex; align-items: flex-start; gap: 8px;
  padding: 10px 12px; margin-bottom: 18px;
  background: #f0f6ff; border: 1px solid #b3d0f5;
  border-radius: var(--r, 10px); font-size: 12px; color: #1e4a82;
}
.reg-note svg { flex-shrink: 0; margin-top: 1px; fill: #1e4a82; }
</style>
</head>
<body>

<div class="deco-ring deco-1"></div>
<div class="deco-ring deco-2"></div>
<div class="deco-ring deco-3"></div>

<div class="wrapper">
  <div class="logo-row">
    <div class="logo-mark">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/></svg>
    </div>
    <div class="logo-text">EasyDoc<span class="logo-sup">Dental</span></div>
  </div>

  <div class="card">

    <div class="form-header">
      <a class="form-back" href="login.php">
        <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
        Back to Sign In
      </a>
      <div class="form-title">Create Account</div>
      <div class="form-sub">Choose your account type to get started</div>
    </div>

    <!-- Role tab selector -->
    <div class="reg-role-tabs">
      <button class="reg-role-tab" id="tab-patient" onclick="switchRole('patient')">
        <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
        Patient
      </button>
      <button class="reg-role-tab" id="tab-clinic" onclick="switchRole('clinic')">
        <svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12z"/></svg>
        Clinic Staff
      </button>
      <button class="reg-role-tab" id="tab-doctor" onclick="switchRole('doctor')">
        <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
        Doctor
      </button>
    </div>

    <!-- Alerts (shared across all panels) -->
    <div class="alert error" id="regError">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
      <span id="regErrorText"></span>
    </div>
    <div class="alert success" id="regSuccess">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
      <span id="regSuccessText"></span>
    </div>


    <!-- ═══════════════════════════════════════════
         PANEL 1 — PATIENT
    ═══════════════════════════════════════════ -->
    <div class="reg-panel" id="panel-patient">

      <div class="form-group">
        <label class="form-label">Full Name <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          <input type="text" class="form-input" id="p-name" placeholder="Ahmad Razif">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">IC Number (MyKad)</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2z"/></svg>
          <input type="text" class="form-input" id="p-ic" placeholder="900101-14-5678">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
          <input type="email" class="form-input" id="p-email" placeholder="your@email.com">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
          <input type="tel" class="form-input" id="p-phone" placeholder="+60 12-345 6789">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
          <input type="password" class="form-input" id="p-pw" placeholder="Min 8 characters">
          <button type="button" class="pw-toggle" onclick="togglePw('p-pw')">
            <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5z"/></svg>
          </button>
        </div>
      </div>

      <button class="submit-btn btn-mint" id="p-submitBtn" onclick="doRegister('patient')">
        <span id="p-btnText">Create My Account</span>
        <div class="spinner" id="p-spinner" style="display:none"></div>
      </button>

      <div class="register-terms">By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></div>

      <div class="divider"><div class="divider-line"></div><div class="divider-text">or</div><div class="divider-line"></div></div>
      <div class="social-row">
        <button class="social-btn" onclick="googleRegister()">
          <svg width="18" height="18" viewBox="0 0 24 24">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
          </svg>
          Sign up with Google
        </button>
      </div>

    </div><!-- /panel-patient -->


    <!-- ═══════════════════════════════════════════
         PANEL 2 — CLINIC STAFF
    ═══════════════════════════════════════════ -->
    <div class="reg-panel" id="panel-clinic">

      <div class="reg-note">
        <svg viewBox="0 0 24 24" width="15" height="15"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
        Search for your dental clinic by name or address below.
      </div>

      <div class="form-group">
        <label class="form-label">Full Name <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          <input type="text" class="form-input" id="c-name" placeholder="Siti Norzahra">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
          <input type="email" class="form-input" id="c-email" placeholder="staff@yourclinic.my">
        </div>
      </div>

      <!-- Google Places clinic search -->
      <div class="form-group">
        <label class="form-label">Your Dental Clinic <span class="req">*</span></label>
        <div class="clinic-picker">
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
            <input type="text" class="form-input" id="c-clinicSearch"
                   placeholder="Search clinic name or address…"
                   autocomplete="off"
                   oninput="onPlacesSearch(this.value, 'c')">
          </div>
          <div class="clinic-results" id="c-clinicResults" style="display:none"></div>
          <div class="clinic-selected" id="c-clinicSelected" style="display:none">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="#1a7a46" style="flex-shrink:0;margin-top:2px"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            <div class="clinic-selected-text">
              <div class="clinic-selected-name" id="c-clinicName"></div>
              <div class="clinic-selected-addr" id="c-clinicAddr"></div>
            </div>
            <button type="button" class="clinic-clear-btn" onclick="clearClinic('c')" title="Change">✕</button>
          </div>
          <input type="hidden" id="c-clinicNameVal">
          <input type="hidden" id="c-clinicAddrVal">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
          <input type="password" class="form-input" id="c-pw" placeholder="Min 8 characters">
          <button type="button" class="pw-toggle" onclick="togglePw('c-pw')">
            <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5z"/></svg>
          </button>
        </div>
      </div>

      <button class="submit-btn btn-gold" id="c-submitBtn" onclick="doRegister('clinic')">
        <span id="c-btnText">Create Staff Account</span>
        <div class="spinner" id="c-spinner" style="display:none"></div>
      </button>
      <div class="register-terms">By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></div>

    </div><!-- /panel-clinic -->


    <!-- ═══════════════════════════════════════════
         PANEL 3 — DOCTOR
    ═══════════════════════════════════════════ -->
    <div class="reg-panel" id="panel-doctor">

      <div class="reg-note">
        <svg viewBox="0 0 24 24" width="15" height="15"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
        Search for your dental clinic by name or address below.
      </div>

      <div class="form-group">
        <label class="form-label">Full Name <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          <input type="text" class="form-input" id="d-name" placeholder="Dr. Lim Wei Jian">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
          <input type="email" class="form-input" id="d-email" placeholder="doctor@yourclinic.my">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Specialty</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
          <input type="text" class="form-input" id="d-specialty" placeholder="e.g. General Dentistry, Orthodontics">
        </div>
      </div>

      <!-- Google Places clinic search -->
      <div class="form-group">
        <label class="form-label">Your Dental Clinic <span class="req">*</span></label>
        <div class="clinic-picker">
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
            <input type="text" class="form-input" id="d-clinicSearch"
                   placeholder="Search clinic name or address…"
                   autocomplete="off"
                   oninput="onPlacesSearch(this.value, 'd')">
          </div>
          <div class="clinic-results" id="d-clinicResults" style="display:none"></div>
          <div class="clinic-selected" id="d-clinicSelected" style="display:none">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="#1a7a46" style="flex-shrink:0;margin-top:2px"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
            <div class="clinic-selected-text">
              <div class="clinic-selected-name" id="d-clinicName"></div>
              <div class="clinic-selected-addr" id="d-clinicAddr"></div>
            </div>
            <button type="button" class="clinic-clear-btn" onclick="clearClinic('d')" title="Change">✕</button>
          </div>
          <input type="hidden" id="d-clinicNameVal">
          <input type="hidden" id="d-clinicAddrVal">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password <span class="req">*</span></label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
          <input type="password" class="form-input" id="d-pw" placeholder="Min 8 characters">
          <button type="button" class="pw-toggle" onclick="togglePw('d-pw')">
            <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5z"/></svg>
          </button>
        </div>
      </div>

      <button class="submit-btn btn-navy" id="d-submitBtn" onclick="doRegister('doctor')">
        <span id="d-btnText">Create Doctor Account</span>
        <div class="spinner" id="d-spinner" style="display:none"></div>
      </button>
      <div class="register-terms">By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></div>

    </div><!-- /panel-doctor -->

    <div style="text-align:center; margin-top:20px; font-size:13px; color:var(--text3)">
      Already have an account?
      <a href="login.php" style="color:var(--mint); font-weight:500; text-decoration:none; margin-left:4px">Sign in →</a>
    </div>

  </div><!-- /card -->

  <div style="text-align:center; margin-top:20px; font-size:12px; color:var(--text3)">
    <a href="index.html" style="color:var(--mint); text-decoration:none">← Back to EasyDoc Dental</a>
    &nbsp;·&nbsp;
    <a href="#" style="color:var(--text3); text-decoration:none">Privacy</a>
    &nbsp;·&nbsp;
    <a href="#" style="color:var(--text3); text-decoration:none">Terms</a>
  </div>
</div>

<!--
  Google Places API — replace YOUR_API_KEY with your actual key.
  Enable: Maps JavaScript API + Places API in Google Cloud Console.
  Restrict the key to your domain for security.
-->
<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&libraries=places&callback=initPlaces" async defer></script>
<script src="js/register.js"></script>
</body>
</html>