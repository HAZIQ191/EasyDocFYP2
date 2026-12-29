// ── Role tab switching ─────
const ROLE_CLASSES = {
  patient: 'active-patient',
  clinic:  'active-clinic',
  doctor:  'active-doctor',
};

function switchRole(role) {
  // Update tab styles
  ['patient','clinic','doctor'].forEach(r => {
    const tab = document.getElementById('tab-' + r);
    tab.classList.remove('active-patient','active-clinic','active-doctor');
    if (r === role) tab.classList.add(ROLE_CLASSES[role]);
  });

  // Show correct panel
  document.querySelectorAll('.reg-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('panel-' + role).classList.add('active');

  // Clear alerts when switching role
  hideAlerts();
}

// ── On page load: read ?role= query param ──────────────────
window.addEventListener('DOMContentLoaded', () => {
  const params = new URLSearchParams(window.location.search);
  const role   = params.get('role');
  if (role && ['patient','clinic','doctor'].includes(role)) {
    switchRole(role);
  } else {
    switchRole('patient'); // default
  }
});

// ── Google Places Autocomplete ──────────────────────────────
// Called by the Maps API once it loads (callback=initPlaces)
let placesService = null;

function initPlaces() {
  // AutocompleteService does text search; we use it to search dental clinics
  placesService = new google.maps.places.AutocompleteService();
}

let placesTimer = null;

function onPlacesSearch(query, prefix) {
  clearTimeout(placesTimer);

  const results  = document.getElementById(prefix + '-clinicResults');
  const selected = document.getElementById(prefix + '-clinicSelected');

  // Reset any previous selection
  document.getElementById(prefix + '-clinicNameVal').value = '';
  document.getElementById(prefix + '-clinicAddrVal').value = '';
  selected.style.display = 'none';

  if (query.trim().length < 2) {
    results.style.display = 'none';
    return;
  }

  placesTimer = setTimeout(() => {
    if (!placesService) {
      // Fallback if API not loaded yet
      results.innerHTML = '<div class="clinic-no-results">Places API not loaded. Check your API key.</div>';
      results.style.display = 'block';
      return;
    }

    placesService.getPlacePredictions(
      {
        input: query,
        types: ['health'],          // filters to health / clinic type locations
        componentRestrictions: {},  // remove this line to search globally
      },
      (predictions, status) => {
        if (status !== google.maps.places.PlacesServiceStatus.OK || !predictions) {
          results.innerHTML = '<div class="clinic-no-results">No clinics found for that search.</div>';
          results.style.display = 'block';
          return;
        }

        results.innerHTML = predictions.map(p => `
          <div class="clinic-result-item"
               onclick="selectClinic('${prefix}', '${esc(p.structured_formatting.main_text)}', '${esc(p.structured_formatting.secondary_text || '')}')">
            <div class="clinic-result-name">${p.structured_formatting.main_text}</div>
            <div class="clinic-result-addr">${p.structured_formatting.secondary_text || ''}</div>
          </div>
        `).join('');
        results.style.display = 'block';
      }
    );
  }, 350);
}

function selectClinic(prefix, name, addr) {
  // Hide dropdown, clear search input
  document.getElementById(prefix + '-clinicResults').style.display = 'none';
  document.getElementById(prefix + '-clinicSearch').value = '';

  // Store values in hidden fields
  document.getElementById(prefix + '-clinicNameVal').value = name;
  document.getElementById(prefix + '-clinicAddrVal').value = addr;

  // Show selected badge
  document.getElementById(prefix + '-clinicName').textContent = name;
  document.getElementById(prefix + '-clinicAddr').textContent = addr;
  document.getElementById(prefix + '-clinicSelected').style.display = 'flex';
}

function clearClinic(prefix) {
  document.getElementById(prefix + '-clinicNameVal').value    = '';
  document.getElementById(prefix + '-clinicAddrVal').value    = '';
  document.getElementById(prefix + '-clinicSelected').style.display = 'none';
  document.getElementById(prefix + '-clinicResults').style.display  = 'none';
  const search = document.getElementById(prefix + '-clinicSearch');
  search.value = '';
  search.focus();
}

// Escape single quotes for inline onclick strings
function esc(s) {
  return (s || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

// ── Form submission ─────────────────────────────────────────
function doRegister(role) {
  hideAlerts();

  const prefix = role === 'patient' ? 'p' : role === 'clinic' ? 'c' : 'd';

  const name  = document.getElementById(prefix + '-name')?.value.trim()  || '';
  const email = document.getElementById(prefix + '-email')?.value.trim() || '';
  const pw    = document.getElementById(prefix + '-pw')?.value           || '';

  // Common validation
  if (!name)           { showError('Full name is required.');             return; }
  if (!email)          { showError('Email address is required.');         return; }
  if (pw.length < 8)   { showError('Password must be at least 8 characters.'); return; }

  // Clinic / doctor: must have selected a clinic from Places
  if (role === 'clinic' || role === 'doctor') {
    const clinicName = document.getElementById(prefix + '-clinicNameVal').value;
    if (!clinicName) { showError('Please search and select your clinic.'); return; }
  }

  const fd = new FormData();
  fd.append('full_name', name);
  fd.append('email',     email);
  fd.append('password',  pw);

  if (role === 'patient') {
    fd.append('ic_number', document.getElementById('p-ic')?.value.trim()    || '');
    fd.append('phone',     document.getElementById('p-phone')?.value.trim() || '');
  }

  if (role === 'clinic' || role === 'doctor') {
    fd.append('clinic_name',    document.getElementById(prefix + '-clinicNameVal').value);
    fd.append('clinic_address', document.getElementById(prefix + '-clinicAddrVal').value);
  }

  if (role === 'doctor') {
    fd.append('specialty', document.getElementById('d-specialty')?.value.trim() || '');
  }

  const endpoints = {
    patient: 'patientregister.php',
    clinic:  'clinicregister.php',
    doctor:  'doctorregister.php',
  };

  setLoading(prefix, true);

  fetch(endpoints[role], { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      setLoading(prefix, false);
      if (data.success) {
        showSuccess(data.message || 'Account created! Redirecting to sign in…');
        setTimeout(() => {
          window.location.href = 'login.html?role=' + role;
        }, 1800);
      } else {
        showError(data.message || 'Registration failed. Please try again.');
      }
    })
    .catch(() => {
      setLoading(prefix, false);
      showError('Server error. Please try again.');
    });
}

// ── UI helpers ──────────────────────────────────────────────
function showError(msg) {
  document.getElementById('regErrorText').textContent = msg;
  document.getElementById('regError').classList.add('show');
  document.getElementById('regSuccess').classList.remove('show');
  document.getElementById('regError').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function showSuccess(msg) {
  document.getElementById('regSuccessText').textContent = msg;
  document.getElementById('regSuccess').classList.add('show');
  document.getElementById('regError').classList.remove('show');
}

function hideAlerts() {
  document.getElementById('regError').classList.remove('show');
  document.getElementById('regSuccess').classList.remove('show');
}

function setLoading(prefix, on) {
  const btn     = document.getElementById(prefix + '-submitBtn');
  const text    = document.getElementById(prefix + '-btnText');
  const spinner = document.getElementById(prefix + '-spinner');
  btn.disabled          = on;
  text.style.display    = on ? 'none'  : 'inline';
  spinner.style.display = on ? 'block' : 'none';
}

function togglePw(id) {
  const input = document.getElementById(id);
  input.type  = input.type === 'text' ? 'password' : 'text';
}

// ── Google OAuth stub ────────────────────────────────────────
function googleRegister() {
  alert('Google sign-up coming soon!');
}