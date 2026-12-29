const ROLES = {
  patient: {
    pill: 'pill-patient',
    pillIcon: '<svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>',
    pillLabel: 'Patient',
    title: 'Patient Sign In',
    sub: 'Sign in or create a new patient account',
    btnClass: 'btn-mint',
    clinicField: false,
    socialShow: true,
    endpoint: 'patient/patientlogin.php'  
  },
  clinic: {
    pill: 'pill-clinic',
    pillIcon: '<svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12z"/></svg>',
    pillLabel: 'Clinic Staff',
    title: 'Clinic Staff Sign In',
    sub: 'Access your clinic management dashboard',
    btnClass: 'btn-gold',
    clinicField: true,
    socialShow: false,
    endpoint: 'clinic/cliniclogin.php'
  },
  doctor: {
    pill: 'pill-doctor',
    pillIcon: '<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>',
    pillLabel: 'Doctor',
    title: 'Doctor Sign In',
    sub: 'Access your appointments and patient records',
    btnClass: 'btn-navy',
    clinicField: true,
    socialShow: false,
    endpoint: 'doctor/doctorlogin.php'
  },
  admin: {
    pill: 'pill-admin',
    pillIcon: '<svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>',
    pillLabel: 'Admin',
    title: 'Platform Admin',
    sub: 'Authorised personnel only — all access is logged',
    btnClass: 'btn-red',
    clinicField: false,
    socialShow: false,
    endpoint: 'admin/adminlogin.php'
  },
};
 
let currentRole = 'patient';
 
// ── Screen routing ──────────
function showScreen(id) {
  document.querySelectorAll('.screen').forEach(s => s.classList.remove('active'));
  document.getElementById(id).classList.add('active');
}
 
function goLogin(role) {
  currentRole = role;
  const cfg = ROLES[role];
 
  const pill = document.getElementById('loginRolePill');
  pill.className = 'form-role-pill ' + cfg.pill;
  pill.innerHTML = cfg.pillIcon + ' ' + cfg.pillLabel;
 
  document.getElementById('loginTitle').textContent = cfg.title;
  document.getElementById('loginSub').textContent   = cfg.sub;
  document.getElementById('socialSection').style.display  = cfg.socialShow ? 'block' : 'none';
  document.getElementById('patientTabs').style.display    = role === 'patient' ? 'block' : 'none';
  document.getElementById('identifierLabel').textContent  = role === 'admin' ? 'Username or Email' : 'Email Address';
 
  const btn = document.getElementById('loginBtn');
  btn.className = 'submit-btn ' + cfg.btnClass;
 
  document.getElementById('loginError').classList.remove('show');
  document.getElementById('loginSuccess').classList.remove('show');
  document.getElementById('loginEmail').value = '';
  document.getElementById('loginPw').value    = '';
 
  switchLoginTab('signin');
  showScreen('screenLogin');
}
 
function switchLoginTab(tab) {
  document.getElementById('tabSignin').classList.toggle('active', tab === 'signin');
  document.getElementById('tabRegister').classList.toggle('active', tab === 'register');
  document.getElementById('signinSection').style.display  = tab === 'signin'   ? 'block' : 'none';
  document.getElementById('registerSection').style.display = tab === 'register' ? 'block' : 'none';
}
 
// ── Login ───────────────────────────────────────────────────
function doLogin() {
  const email = document.getElementById('loginEmail').value.trim();
  const pw    = document.getElementById('loginPw').value;
 
  if (!email || !pw) {
    showError('Please fill in all fields.');
    return;
  }
 
  setLoading(true);
 
  const formData = new FormData();
  formData.append('email',    email);
  formData.append('password', pw);
 
  const endpoint = ROLES[currentRole].endpoint;   // role-specific PHP
 
  fetch(endpoint, { method: 'POST', body: formData })
    .then(res => {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.json();
    })
    .then(data => {
      setLoading(false);
      if (data.success) {
        showSuccess('Login successful! Redirecting…');
        setTimeout(() => { window.location.href = data.redirect; }, 800);
      } else {
        showError(data.message || 'Login failed.');
      }
    })
    .catch(() => {
      setLoading(false);
      showError('Server error. Please try again.');
    });
}
 
// ── Register (patients only) ────────────────────────────────
function doRegister() {
  const first = document.getElementById('regName')?.value.trim() || '';
  const last  = document.getElementById('regLastName')?.value.trim() || '';
  const full  = (first + ' ' + last).trim();

  const ic    = document.getElementById('regIC')?.value.trim() || '';
  const email = document.getElementById('regEmail')?.value.trim() || '';
  const phone = document.getElementById('regPhone')?.value.trim() || '';
  const pw    = document.getElementById('regPw')?.value || '';

  if (!first || !email || !pw) {
    showError('Please fill in all required fields.');
    return;
  }

  if (pw.length < 8) {
    showError('Password must be at least 8 characters.');
    return;
  }

  setLoading(true);

  const formData = new FormData();
  formData.append('full_name', full);
  formData.append('ic_number', ic);
  formData.append('email', email);
  formData.append('phone', phone);
  formData.append('password', pw);

  fetch('patient/patientregister.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
      setLoading(false);
      if (data.success) {
        showSuccess(data.message);
        setTimeout(() => switchLoginTab('signin'), 1500);
      } else {
        showError(data.message || 'Registration failed.');
      }
    })
    .catch((err) => {
      console.error(err);
      setLoading(false);
      showError('Server error. Please try again.');
    });
}
 
// ── UI helpers ──────────────────────────────────────────────
function showError(msg) {
  document.getElementById('loginErrorText').textContent = msg;
  document.getElementById('loginError').classList.add('show');
  document.getElementById('loginSuccess').classList.remove('show');
}
 
function showSuccess(msg) {
  document.getElementById('loginSuccessText').textContent = msg;
  document.getElementById('loginSuccess').classList.add('show');
  document.getElementById('loginError').classList.remove('show');
}
 
function setLoading(on) {
  const btn     = document.getElementById('loginBtn');
  const text    = document.getElementById('loginBtnText');
  const icon    = document.getElementById('loginBtnIcon');
  const spinner = document.getElementById('loginSpinner');
  btn.disabled         = on;
  text.style.display   = on ? 'none' : 'inline';
  icon.style.display   = on ? 'none' : 'inline';
  spinner.style.display = on ? 'block' : 'none';
}
 
function togglePw(id) {
  const input = document.getElementById(id);
  input.type  = input.type === 'text' ? 'password' : 'text';
}
 
// ── Forgot password (frontend flow) ─────────────────────────
function showForgot() { showScreen('screenForgot'); }
 
function fpSendEmail() {
  const email = document.getElementById('fpEmail').value.trim();
  if (!email) { alert('Please enter your email.'); return; }
 
  const fd = new FormData();
  fd.append('email', email);
  fd.append('role',  currentRole);
 
  fetch('forgot_password.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(() => {
      // Always show "check email" screen regardless (security best practice)
      document.getElementById('fpEmailSent').textContent = email;
      document.getElementById('fpStep1Screen').style.display = 'none';
      document.getElementById('fpStep2Screen').style.display = 'block';
      document.getElementById('fpStep2').classList.add('done');
    })
    .catch(() => alert('Server error. Please try again.'));
}
 
function fpShowReset() {
  document.getElementById('fpStep2Screen').style.display = 'none';
  document.getElementById('fpStep3Screen').style.display = 'block';
  document.getElementById('fpStep3').classList.add('done');
}
 
function fpComplete() {
  const pw      = document.getElementById('newPw').value;
  const confirm = document.getElementById('confirmPw').value;
  if (pw.length < 8)  { alert('Password must be at least 8 characters.'); return; }
  if (pw !== confirm) { alert('Passwords do not match.'); return; }
 
  document.getElementById('fpStep3Screen').style.display = 'none';
  document.getElementById('fpDoneScreen').style.display  = 'block';
}
 
// ── Google OAuth stub ────────────────────────────────────────
function googleLogin() {
  // Wire up your Google OAuth client ID here:
  // window.location.href = 'google_oauth.php';
  alert('Google login coming soon!');
}