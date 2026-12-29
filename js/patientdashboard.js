const CLINICS_PER_PAGE = 6;
let currentClinicPage = 1;
const CLINICS_DATA = window.CLINICS_DATA || [];

let filteredClinics = [...CLINICS_DATA];
let currentView = 'grid';
let userLocation = null;
let activeFilters = { open: false, favorite: false, available: false };
let selectedClinic = null;
let leafletMap = null;
let leafletMarkers = [];
let userMarker = null;
let galleryImages = [];
let galleryIndex = 0;

// ── INIT ──────────────────────────────────────────────────────────────────────
(function init() {
  const hour = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  const nameEl = document.getElementById('heroGreeting');
  if (nameEl) nameEl.textContent = greet + ', ' + (window.PATIENT_NAME || 'Ahmad') + ' 👋';
  renderClinics(filteredClinics);
})();

// ── NAV DROPDOWN ──────────────────────────────────────────────────────────────

// ── SEARCH ────
let debounceTimer;
function debouncedSearch() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(doSearch, 300);
}

function doSearch() { applyFilters(); }
function quickSearch(term) {
  document.getElementById('searchInput').value = term;
  applyFilters();
}

function applyFilters() {
  currentClinicPage = 1;
  const q = document.getElementById('searchInput').value.toLowerCase();
  const specialty = document.getElementById('filterSpecialty').value.toLowerCase();
  const state = document.getElementById('filterState').value.toLowerCase();

  filteredClinics = CLINICS_DATA.filter(c => {

    const clinicName =
      (c.name || '').toLowerCase();

    const clinicAddress =
      (c.address || '').toLowerCase();

    const clinicCity =
      (c.city || '').toLowerCase();

    const clinicState =
      (c.state || '').toLowerCase();

    const clinicSpecialty =
      (c.specialty || '').toLowerCase();

    const clinicRating =
      Number(c.rating || 0);

    const radius =
      Number(document.getElementById('radiusFilter').value || 10);

    const matchQ =
      !q ||

      clinicName.includes(q) ||

      clinicAddress.includes(q) ||

      clinicCity.includes(q) ||

      clinicState.includes(q) ||

      clinicSpecialty.includes(q);

    const matchSp =
      !specialty ||

      clinicSpecialty.includes(specialty);

    const matchSt =
      !state ||

      clinicState === state;

    const matchFav =
      !activeFilters.favorite ||

      c.isFavorite;

    const matchRadius =
      !userLocation ||
      c.distance <= radius;

    return (
      matchQ &&
      matchSp &&
      matchSt &&
      matchFav &&
      matchRadius
    );
  });

  if (userLocation) {
    filteredClinics.sort((a, b) => (a.distance || 99) - (b.distance || 99));
  }

  renderClinics(filteredClinics);
  if (currentView === 'map') {
    renderMapMarkers(filteredClinics);
    renderMapList(filteredClinics);
  }
}

// ── RENDER GRID & PAGINATION ────────────────────────────────────────────────
function renderClinics(list, page = currentClinicPage) {
  const grid = document.getElementById('clinicsGrid');
  const empty = document.getElementById('emptyState');
  const countEl = document.getElementById('resultsCount');
  const paginationEl = document.getElementById('clinicsPagination');

  if (!list || !list.length) {
    grid.innerHTML = '';
    empty.style.display = 'block';
    if (countEl) countEl.textContent = 'Showing 0 clinics';
    if (paginationEl) paginationEl.innerHTML = '';
    return;
  }
  empty.style.display = 'none';

  const total = list.length;
  const totalPages = Math.ceil(total / CLINICS_PER_PAGE);
  currentClinicPage = Math.max(1, Math.min(page, totalPages));

  const startIdx = (currentClinicPage - 1) * CLINICS_PER_PAGE;
  const endIdx = Math.min(startIdx + CLINICS_PER_PAGE, total);
  const pagedList = list.slice(startIdx, endIdx);

  if (countEl) {
    if (total <= CLINICS_PER_PAGE) {
      countEl.textContent = `Showing ${total} clinic${total !== 1 ? 's' : ''}`;
    } else {
      countEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} clinics`;
    }
  }

  grid.innerHTML = pagedList.map((c) => `
    <div class="clinic-card" onclick="openModal(${c.id})">
      <button
        class="favorite-btn ${c.isFavorite ? 'active' : ''}"
        title="${c.isFavorite ? 'Remove from favorites' : 'Add to favorites'}"
        onclick="event.stopPropagation();toggleFavorite(${c.id})">
        ${c.isFavorite ? '❤️' : '🤍'}
      </button>
      <div class="clinic-card-img">
        ${c.image
      ? `
          <img
            src="../clinic/uploads/clinics/${c.image}"
            alt="${c.name}"
            class="clinic-banner-image"
            onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\\'clinic-placeholder\\'><svg viewBox=\\'0 0 24 24\\'><path d=\\'M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z\\'/></svg></div>';"
          >
          `
      : `
          <div class="clinic-placeholder">
            <svg viewBox="0 0 24 24">
              <path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/>
            </svg>
          </div>
          `
    }
      </div>
      <div class="clinic-card-body">
        ${userLocation && c.distance != null ? `<div class="dist-badge"><svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/></svg>${c.distance.toFixed(1)} km away</div>` : ''}
        <div class="clinic-name" title="${c.name}">${c.name}</div>
        <div class="clinic-address">
          <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
          <span>${c.address || 'Address not available'}, ${[c.city, c.state].filter(Boolean).join(', ') || 'Location not available'}</span>
        </div>
        <div class="clinic-meta">
          <div class="clinic-rating">
            <span class="star">★</span>
            <strong>${c.rating}</strong>
            <span class="review-count">(${c.reviews})</span>
          </div>
          <div class="clinic-doctors">${c.doctors} doctors</div>
        </div>
      </div>
      <div class="clinic-card-footer">
        <button class="card-btn card-btn-outline" onclick="event.stopPropagation();openModal(${c.id})">Details</button>
        <button class="card-btn card-btn-teal" onclick="event.stopPropagation();openBooking(${c.id})">Book Now</button>
      </div>
    </div>
  `).join('');

  renderPaginationControls(totalPages);
}

function renderPaginationControls(totalPages) {
  const paginationEl = document.getElementById('clinicsPagination');
  if (!paginationEl) return;

  if (totalPages <= 1) {
    paginationEl.innerHTML = '';
    return;
  }

  let html = '';
  html += `<button class="page-btn" ${currentClinicPage === 1 ? 'disabled' : ''} onclick="changeClinicPage(${currentClinicPage - 1})">« Prev</button>`;

  for (let i = 1; i <= totalPages; i++) {
    html += `<button class="page-btn ${i === currentClinicPage ? 'active' : ''}" onclick="changeClinicPage(${i})">${i}</button>`;
  }

  html += `<button class="page-btn" ${currentClinicPage === totalPages ? 'disabled' : ''} onclick="changeClinicPage(${currentClinicPage + 1})">Next »</button>`;
  paginationEl.innerHTML = html;
}

function changeClinicPage(page) {
  renderClinics(filteredClinics, page);
  const gridEl = document.getElementById('gridView');
  if (gridEl) {
    gridEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

// ── FAV) ───────────────────────────────────────────────────
function toggleFavorite(clinicId) {

  fetch('togglefavorite.php', {

    method: 'POST',

    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },

    body: new URLSearchParams({
      clinic_id: clinicId
    })

  })
    .then(res => res.json())
    .then(data => {

      if (data.success) {

        location.reload();

      } else {

        alert(data.message || 'Failed to update favorite.');
      }
    })
    .catch(() => {

      alert('Server error.');
    });
}

// ── MAP VIEW (REAL LEAFLET) ───────────────────────────────────────────────────
function setView(view) {
  currentView = view;
  document.getElementById('tabGrid').classList.toggle('active', view === 'grid');
  document.getElementById('tabMap').classList.toggle('active', view === 'map');
  document.getElementById('gridView').style.display = view === 'grid' ? 'block' : 'none';
  document.getElementById('mapView').classList.toggle('active', view === 'map');

  if (view === 'map') {

    setTimeout(() => {

      if (!leafletMap) {

        initLeafletMap();

      }

      leafletMap.invalidateSize();

      renderMapMarkers(filteredClinics);

      renderMapList(filteredClinics);

    }, 300);
  }
}

function initLeafletMap() {
  // Centre on Klang Valley
  leafletMap = L.map('leafletMap', {
    preferCanvas: true,
    attributionControl: false
  }).setView([3.1200, 101.6500], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 18,
  }).addTo(leafletMap);
}

const PIN_COLORS = ['#0A7B6C', '#2563A8', '#B45309', '#6D28D9', '#DC2626', '#16A34A'];

function makeClinicIcon(index) {
  const color = PIN_COLORS[index % PIN_COLORS.length];
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 40" width="32" height="40">
    <path fill="${color}" d="M16 0C9.37 0 4 5.37 4 12c0 9.33 12 28 12 28S28 21.33 28 12C28 5.37 22.63 0 16 0z"/>
    <circle cx="16" cy="12" r="7" fill="white" opacity="0.25"/>
    <text x="16" y="16" text-anchor="middle" font-size="10" font-weight="700" fill="white" font-family="sans-serif">${index + 1}</text>
  </svg>`;
  return L.divIcon({
    html: svg,
    className: '',
    iconSize: [32, 40],
    iconAnchor: [16, 40],
    popupAnchor: [0, -40]
  });
}

function makeUserIcon() {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28" width="28" height="28">
    <circle cx="14" cy="14" r="10" fill="#2563A8" stroke="white" stroke-width="3"/>
    <circle cx="14" cy="14" r="4" fill="white"/>
  </svg>`;
  return L.divIcon({
    html: svg,
    className: '',
    iconSize: [28, 28],
    iconAnchor: [14, 14]
  });
}

function renderMapMarkers(list) {
  if (!leafletMap) return;

  // Remove old markers
  leafletMarkers.forEach(m => leafletMap.removeLayer(m));

  // USER LOCATION MARKER
  if (userLocation) {

    if (userMarker) {

      leafletMap.removeLayer(userMarker);

    }

    userMarker = L.marker(
      [
        userLocation.lat,
        userLocation.lng
      ],
      {
        icon: makeUserIcon()
      }
    )
      .addTo(leafletMap)
      .bindPopup(
        '<strong>📍 You are here</strong>'
      );
  }

  list.forEach((c, i) => {
    const distText = c.distance != null ? `<br><span style="color:#2563A8;font-weight:600">📍 ${c.distance.toFixed(1)} km from you</span>` : '';
    const popup = `
      <div style="min-width:180px;font-family:'DM Sans',sans-serif">
        <strong style="font-size:13px">${c.name}</strong><br>
        <span style="font-size:11px;color:#666">${c.address}, ${[c.city, c.state].filter(Boolean).join(', ')}</span>${distText}<br>
        <span style="font-size:11px;color:#F59E0B">★ ${c.rating}</span>
        <span style="font-size:11px;color:#888"> (${c.reviews} reviews) · ${c.doctors} doctors</span><br>
        <button onclick="openBooking(${c.id})" style="margin-top:8px;background:#0A7B6C;color:white;border:none;border-radius:6px;padding:6px 14px;font-size:12px;cursor:pointer;font-family:inherit;font-weight:500">Book Appointment</button>
      </div>`;


    if (!c.lat || !c.lng) return;

    const marker = L.marker([c.lat, c.lng], { icon: makeClinicIcon(i) })
      .addTo(leafletMap)
      .bindPopup(popup);

    marker.on('click', () => {
      highlightMapItem(c.id);
    });

    leafletMarkers.push(marker);
  });

  // Fit map bounds to show all clinics
  const validClinics = list.filter(
    c => c.lat && c.lng
  );

  if (validClinics.length > 0) {

    const bounds = L.latLngBounds(
      validClinics.map(c => [
        parseFloat(c.lat),
        parseFloat(c.lng)
      ])
    );
    if (userLocation) bounds.extend([userLocation.lat, userLocation.lng]);
    leafletMap.fitBounds(bounds, { padding: [40, 40] });
  }
}

function highlightMapItem(id) {
  document.querySelectorAll('.map-list-item').forEach(el => el.classList.remove('selected'));
  const el = document.getElementById('mapItem-' + id);
  if (el) { el.classList.add('selected'); el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
}

function renderMapList(list) {
  document.getElementById('mapListTitle').textContent = `${list.length} clinic${list.length !== 1 ? 's' : ''} found`;
  document.getElementById('mapList').innerHTML = list.map((c, i) => {
    const dist = c.distance != null ? `<span class="map-dist-badge">📍 ${c.distance.toFixed(1)} km</span>` : '';
    return `
    <div class="map-list-item" id="mapItem-${c.id}" onclick="selectMapItem(${c.id},${i})">
      <div class="map-num" style="background:${PIN_COLORS[i % PIN_COLORS.length]}">${i + 1}</div>
      <div style="flex:1">
        <div class="map-item-name">${c.name}</div>
        <div class="map-item-sub">${[c.city, c.state].filter(Boolean).join(', ')}</div>
        <div class="map-item-badges">
          ${dist}
          <span class="map-rating-badge">★ ${c.rating}</span>
        </div>
      </div>
      <button style="background:var(--teal);color:white;border:none;border-radius:7px;padding:6px 10px;font-size:11px;cursor:pointer;font-family:inherit;white-space:nowrap;font-weight:500" onclick="event.stopPropagation();openBooking(${c.id})">Book</button>
    </div>`;
  }).join('');
}

function selectMapItem(id, index) {
  highlightMapItem(id);
  // Open popup on that marker
  if (leafletMarkers[index]) {
    leafletMarkers[index].openPopup();
    leafletMap.setView([filteredClinics[index].lat, filteredClinics[index].lng], 14, { animate: true });
  }
}

// ── HAVERSINE DISTANCE ────────────────────────────────────────────────────────
function haversine(lat1, lng1, lat2, lng2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// ── NEAR ME ───────────────────────────────────────────────────────────────────
function getNearMe() {
  const btn = document.getElementById('nearMeBtn');
  const label = document.getElementById('nearMeLabel');
  btn.classList.add('loading');
  label.textContent = 'Getting location…';
  document.getElementById('locationLabel').textContent = 'Getting…';

  if (!navigator.geolocation) {
    alert('Geolocation is not supported by your browser.');
    btn.classList.remove('loading');
    return;
  }

  navigator.geolocation.getCurrentPosition(
    pos => {
      userLocation = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      btn.classList.remove('loading');
      label.textContent = 'Near Me ✓';
      document.getElementById('locationLabel').textContent = 'Location set ✓';

      // Compute real distances
      CLINICS_DATA.forEach(c => {
        c.distance = haversine(userLocation.lat, userLocation.lng, c.lat, c.lng);
      });

      const banner = document.getElementById('locationBanner');
      banner.classList.add('show');
      document.getElementById('locationBannerText').textContent =
        `Showing clinics near you — distances calculated in real-time`;

      filteredClinics = [...CLINICS_DATA].sort((a, b) => a.distance - b.distance);
      document.getElementById('filterSpecialty').value = '';
      document.getElementById('filterState').value = '';
      document.getElementById('radiusFilter').style.display = 'block';

      renderClinics(filteredClinics);
      setView('map');

      // Place user marker on real map
      if (leafletMap) {
        if (userMarker) leafletMap.removeLayer(userMarker);
        userMarker = L.marker([userLocation.lat, userLocation.lng], { icon: makeUserIcon() })
          .addTo(leafletMap)
          .bindPopup('<strong>📍 You are here</strong>');
      }
      renderMapMarkers(filteredClinics);
      renderMapList(filteredClinics);

    },
    err => {
      btn.classList.remove('loading');
      label.textContent = 'Find Clinics Near Me';
      document.getElementById('locationLabel').textContent = 'Near Me';
      alert('Could not get your location. Please allow location access and try again.');
    },
    { enableHighAccuracy: true, timeout: 10000 }
  );
}

function clearLocation() {
  userLocation = null;
  CLINICS_DATA.forEach(c => c.distance = null);
  document.getElementById('locationBanner').classList.remove('show');
  document.getElementById('nearMeLabel').textContent = 'Find Clinics Near Me';
  document.getElementById('locationLabel').textContent = 'Near Me';
  document.getElementById('radiusFilter').style.display = 'none';
  if (userMarker && leafletMap) { leafletMap.removeLayer(userMarker); userMarker = null; }
  filteredClinics = [...CLINICS_DATA];
  renderClinics(filteredClinics);
  if (currentView === 'map') { renderMapMarkers(filteredClinics); renderMapList(filteredClinics); }
}

// ── CHIPS ─────────────────────────────────────────────────────────────────────
function toggleChip(el, filter) {
  const isActive = el.classList.toggle('active');
  activeFilters[filter] = isActive;
  applyFilters();
}

// ── CLINIC IMAGE GALLERY (modal) ──────────────────────────────────────────────
const PLACEHOLDER_SVG = `
  <div class="clinic-placeholder">
    <svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg>
  </div>
`;

function renderGallery(clinic) {
  const images = (window.CLINIC_IMAGES && window.CLINIC_IMAGES[clinic.id]) || [];
  galleryImages = images;
  galleryIndex = 0;

  const box = document.getElementById('modalGallery');
  if (!box) return;

  if (!images.length) {
    box.innerHTML = `<div class="clinic-gallery-main">${PLACEHOLDER_SVG}</div>`;
    return;
  }

  const nav = images.length > 1 ? `
    <button class="clinic-gallery-nav prev" onclick="event.stopPropagation();shiftGallery(-1)">‹</button>
    <button class="clinic-gallery-nav next" onclick="event.stopPropagation();shiftGallery(1)">›</button>
    <div class="clinic-gallery-dots">
      ${images.map((_, i) => `<span class="clinic-gallery-dot${i === 0 ? ' active' : ''}" onclick="event.stopPropagation();setGalleryIndex(${i})"></span>`).join('')}
    </div>
  ` : '';

  box.innerHTML = `
    <div class="clinic-gallery-main">
      <img id="modalGalleryMainImg" src="../uploads/clinics/${images[0]}" alt="${clinic.name}">
      ${images.length > 1 ? `<div class="clinic-gallery-count" id="modalGalleryCount">1 / ${images.length}</div>` : ''}
      ${nav}
    </div>
    ${images.length > 1 ? `
      <div class="clinic-gallery-thumbs">
        ${images.map((img, i) => `
          <div class="clinic-gallery-thumb${i === 0 ? ' active' : ''}" data-idx="${i}" onclick="event.stopPropagation();setGalleryIndex(${i})">
            <img src="../uploads/clinics/${img}" alt="${clinic.name} photo ${i + 1}">
          </div>
        `).join('')}
      </div>
    ` : ''}
  `;
}

function setGalleryIndex(idx) {
  if (!galleryImages.length) return;
  galleryIndex = ((idx % galleryImages.length) + galleryImages.length) % galleryImages.length;

  const mainImg = document.getElementById('modalGalleryMainImg');
  if (mainImg) mainImg.src = '../uploads/clinics/' + galleryImages[galleryIndex];

  const count = document.getElementById('modalGalleryCount');
  if (count) count.textContent = `${galleryIndex + 1} / ${galleryImages.length}`;

  document.querySelectorAll('.clinic-gallery-dot').forEach((d, i) => d.classList.toggle('active', i === galleryIndex));
  document.querySelectorAll('.clinic-gallery-thumb').forEach((t, i) => t.classList.toggle('active', i === galleryIndex));
}

function shiftGallery(delta) {
  setGalleryIndex(galleryIndex + delta);
}

// ── CLINIC DETAIL MODAL ───────────────────────────────────────────────────────
function openModal(id) {
  const c = CLINICS_DATA.find(x => x.id === id);
  if (!c) return;

  selectedClinic = c;
  document.getElementById('modalClinicName').textContent = c.name;
  renderGallery(c);

  const specialties =
    (c.specialty || 'General Dentistry')
      .split(',')
      .map(s => `
  <span class="doctor-chip">
    ${s.trim()}
  </span>
`)
      .join('');

  const reviewCount = Number(c.reviews || 0);

  const ratingHtml = reviewCount > 0
    ? `<span class="rating-stars">${renderStars(c.rating)}</span> ${Number(c.rating).toFixed(1)} <span style="color:var(--text3);font-size:12px">(${reviewCount} review${reviewCount === 1 ? '' : 's'})</span>`
    : `<span class="no-reviews-text">No reviews yet</span>`;

  document.getElementById('modalBody').innerHTML = `
    <div class="detail-row">
      <div class="detail-icon"><svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13C19 5.13 15.87 2 12 2zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" fill="var(--teal)"/></svg></div>
      <div>
        <div class="detail-label">Address</div>
        <div class="detail-value">
          ${c.address || 'Address not available'},
          ${[c.city, c.state].filter(Boolean).join(', ') || 'Location not available'}
        </div>
        ${c.distance != null ? `<div style="font-size:12px;color:var(--blue);margin-top:3px">📍 ${c.distance.toFixed(1)} km from your location</div>` : ''}
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon"><svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z" fill="var(--teal)"/></svg></div>
      <div>
        <div class="detail-label">Phone</div>
        <div class="detail-value">${c.phone}</div>
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon"><svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z" fill="var(--teal)"/></svg></div>
      <div>
        <div class="detail-label">Operating Hours</div>
        <div class="detail-value">${c.operating_hours || 'Operating hours not available'}</div>
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon"><svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="var(--teal)"/></svg></div>
      <div>
        <div class="detail-label">Doctors (${c.doctors} total) · Specialties</div>
        <div class="doctor-chips">${specialties}</div>
        <button
          type="button"
          class="view-price-link"
          onclick="openTreatmentModal(${c.id})"
        >
          View more &amp; price →
        </button>
      </div>
    </div>

    <div class="detail-row">
      <div class="detail-icon">
        <svg viewBox="0 0 24 24">
          <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" fill="var(--teal)"/>
        </svg>
      </div>

      <div style="width:100%">
        <div class="detail-label">Rating</div>
        <div class="detail-value">
          ${ratingHtml}
        </div>

        <div>
    <button
      type="button"
      class="review-more-link"
      onclick="openAllReviewsModal(${c.id})"
    >
      Reviews >
    </button>
      </div>
    </div>
  `;

  document.getElementById('clinicModal').classList.add('open');
  document.body.style.overflow = 'hidden';

}

function loadReviewPreview(clinicId) {
  const preview = document.getElementById('reviewPreview');
  const moreBtn = document.getElementById('moreReviewsBtn');

  if (!preview) return;

  fetch(`getreviews.php?clinic_id=${encodeURIComponent(clinicId)}`, {
    method: 'GET',
    headers: {
      'Accept': 'application/json'
    }
  })
    .then(res => res.json())
    .then(data => {

      if (!data.success) {
        preview.innerHTML = `
        <div style="font-size:12px;color:var(--text3)">
          Unable to load reviews.
        </div>
      `;
        return;
      }

      const reviews = data.data || [];

      if (!reviews.length) {
        preview.innerHTML = `
        <div style="font-size:12px;color:var(--text3)">
          No reviews yet.
        </div>
      `;
        moreBtn.style.display = 'none';
        return;
      }

      const previewReviews = reviews.slice(0, 2);

      preview.innerHTML = previewReviews.map(review => `
      <div
        style="
          padding:10px 0;
          border-top:1px solid #eef2f2;
        "
      >

        <div
          style="
            font-size:13px;
            color:#F59E0B;
            letter-spacing:1px;
            margin-bottom:3px;
          "
        >
          ${renderStars(review.rating)}
        </div>

        <div
          style="
            font-size:12.5px;
            color:var(--text);
            line-height:1.5;
          "
        >
          ${escapeReviewHtml(review.review_text || 'No written review.')}
        </div>

        <div
          style="
            font-size:11px;
            color:var(--text3);
            margin-top:4px;
          "
        >
          — ${escapeReviewHtml(review.patient_name || 'Patient')}
        </div>

      </div>
    `).join('');

      moreBtn.style.display =
        reviews.length > 2
          ? 'inline-flex'
          : 'inline-flex';

    })
    .catch(() => {

      preview.innerHTML = `
      <div style="font-size:12px;color:var(--text3)">
        Unable to load reviews.
      </div>
    `;

    });
}

function escapeReviewHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function openAllReviewsModal(clinicId) {
  fetch(`getreviews.php?clinic_id=${encodeURIComponent(clinicId)}`, {
    method: 'GET',
    headers: {
      'Accept': 'application/json'
    }
  })
    .then(res => res.json())
    .then(data => {

      if (!data.success) {
        alert(data.message || 'Unable to load reviews.');
        return;
      }

      const reviews = data.data || [];

      let modal = document.getElementById('allReviewsModal');

      if (!modal) {

        modal = document.createElement('div');

        modal.id = 'allReviewsModal';

        modal.innerHTML = `
        <div
          style="
            position:fixed;
            inset:0;
            background:rgba(15,32,42,.55);
            display:flex;
            align-items:center;
            justify-content:center;
            padding:20px;
            z-index:2000;
          "
          onclick="if(event.target===this)closeAllReviewsModal()"
        >

          <div
            style="
              background:#fff;
              border-radius:16px;
              width:100%;
              max-width:520px;
              max-height:80vh;
              overflow:hidden;
              display:flex;
              flex-direction:column;
            "
          >

            <div
              style="
                display:flex;
                align-items:center;
                justify-content:space-between;
                padding:18px 22px;
                border-bottom:1px solid #eef2f2;
              "
            >

              <div
                style="
                  font-family:'Playfair Display',serif;
                  font-size:19px;
                  font-weight:600;
                  color:var(--text);
                "
                id="allReviewsTitle"
              >
                Reviews
              </div>

              <button
                type="button"
                onclick="closeAllReviewsModal()"
                style="
                  background:none;
                  border:none;
                  font-size:22px;
                  color:var(--text3);
                  cursor:pointer;
                "
              >
                ×
              </button>

            </div>

            <div
              id="allReviewsBody"
              style="
                padding:18px 22px;
                overflow-y:auto;
              "
            ></div>

          </div>

        </div>
      `;

        document.body.appendChild(modal);
      }

      const body =
        document.getElementById('allReviewsBody');

      const title =
        document.getElementById('allReviewsTitle');

      title.textContent =
        `${data.clinic.name} Reviews`;

      if (!reviews.length) {

        body.innerHTML = `
        <div
          style="
            text-align:center;
            padding:30px 10px;
            color:var(--text3);
            font-size:13px;
          "
        >
          No reviews yet.
        </div>
      `;

      } else {

        body.innerHTML = reviews.map(review => `
        <div
          style="
            padding:15px 0;
            border-bottom:1px solid #eef2f2;
          "
        >

          <div
            style="
              display:flex;
              justify-content:space-between;
              align-items:center;
              gap:10px;
            "
          >

            <div
              style="
                font-size:13px;
                color:#F59E0B;
                letter-spacing:1px;
              "
            >
              ${renderStars(review.rating)}
            </div>

            <div
              style="
                font-size:10px;
                color:var(--text3);
              "
            >
              ${escapeReviewHtml(formatReviewDate(review.created_at))}
            </div>

          </div>

          <div
            style="
              margin-top:7px;
              font-size:13px;
              color:var(--text);
              line-height:1.6;
            "
          >
            ${escapeReviewHtml(review.review_text || 'No written review.')}
          </div>

          <div
            style="
              margin-top:6px;
              font-size:11px;
              color:var(--text3);
            "
          >
            — ${escapeReviewHtml(review.patient_name || 'Patient')}
          </div>

        </div>
      `).join('');
      }

      modal.style.display = 'block';
      document.body.style.overflow = 'hidden';

    })
    .catch(() => {

      alert('Unable to load reviews.');

    });
}

function closeAllReviewsModal() {
  const modal =
    document.getElementById('allReviewsModal');

  if (modal) {
    modal.remove();
  }

  document.body.style.overflow =
    document.getElementById('clinicModal').classList.contains('open')
      ? 'hidden'
      : '';
}


function formatReviewDate(value) {

  if (!value) return '';

  const date =
    new Date(
      String(value).replace(' ', 'T')
    );

  if (isNaN(date.getTime())) {
    return value;
  }

  return date.toLocaleDateString(
    'en-MY',
    {
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    }
  );
}

function renderStars(rating) {
  const rounded = Math.round(Number(rating) || 0);
  let out = '';
  for (let i = 1; i <= 5; i++) {
    out += i <= rounded ? '★' : '<span class="star-empty">★</span>';
  }
  return out;
}

function closeModal() {
  document.getElementById('clinicModal').classList.remove('open');
  document.body.style.overflow = '';
}

// ── TREATMENT & PRICE MODAL ────────────────────────────────────────────────────
function formatPrice(v) {
  return 'RM ' + Number(v).toLocaleString('en-MY', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function formatVariantPrice(variant) {
  let price = variant.type === 'range' && variant.max != null
    ? `${formatPrice(variant.min)} – ${formatPrice(variant.max)}`
    : formatPrice(variant.min);

  if (variant.unit) price += ` ${variant.unit}`;
  return price;
}

function openTreatmentModal(id) {
  const clinicId = id || (selectedClinic && selectedClinic.id);
  const c = CLINICS_DATA.find(x => x.id === clinicId);
  if (!c) return;

  document.getElementById('treatmentModalClinicName').textContent = `${c.name} — Treatment & Price`;

  const services = (window.CLINIC_SERVICES && window.CLINIC_SERVICES[clinicId]) || [];
  const hasAnyPricing = services.some(s => Array.isArray(s.variants) && s.variants.length > 0);

  const body = document.getElementById('treatmentModalBody');

  if (!services.length || !hasAnyPricing) {
    body.innerHTML = `<div class="treatment-empty">This clinic has not provided treatment prices yet.</div>`;
  } else {
    body.innerHTML = services.map(s => `
      <div class="treatment-item">
        <div class="treatment-item-name">${s.name}</div>
        ${Array.isArray(s.variants) && s.variants.length
        ? s.variants.map(v => `
                <div class="treatment-variant-row">
                  <span class="treatment-variant-name">${v.variant ? v.variant : 'Standard'}</span>
                  <span class="treatment-variant-price">${formatVariantPrice(v)}</span>
                </div>
              `).join('')
        : `<div class="treatment-no-price">Price not listed for this treatment</div>`
      }
      </div>
    `).join('');
  }

  document.getElementById('treatmentModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeTreatmentModal() {
  document.getElementById('treatmentModal').classList.remove('open');
  document.body.style.overflow = document.getElementById('clinicModal').classList.contains('open') ? 'hidden' : '';
}

// ── LEAVE A REVIEW MODAL ───────────────────────────────────────────────────────
let selectedReviewRating = 0;

function openReviewModal(id) {
  const clinicId = id || (selectedClinic && selectedClinic.id);
  if (!clinicId) return;
  selectedClinic = CLINICS_DATA.find(x => x.id === clinicId) || selectedClinic;

  selectedReviewRating = 0;
  document.getElementById('reviewText').value = '';
  updateReviewStars();

  document.getElementById('reviewModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeReviewModal() {
  document.getElementById('reviewModal').classList.remove('open');
  document.body.style.overflow = document.getElementById('clinicModal').classList.contains('open') ? 'hidden' : '';
}

function updateReviewStars() {
  document.querySelectorAll('#reviewStarPicker .review-star').forEach(star => {
    star.classList.toggle('active', Number(star.dataset.value) <= selectedReviewRating);
  });
}

document.querySelectorAll('#reviewStarPicker .review-star').forEach(star => {
  star.addEventListener('click', function () {
    selectedReviewRating = Number(this.dataset.value);
    updateReviewStars();
  });
});

function submitReview() {
  if (!selectedClinic) return;

  if (!selectedReviewRating) {
    alert('Please select a star rating before submitting.');
    return;
  }

  const reviewText =
    document.getElementById('reviewText')?.value.trim() || '';

  const submitBtn =
    document.querySelector('#reviewModal .review-btn-teal');

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';
  }

  fetch('submitreview.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: new URLSearchParams({
      clinic_id: selectedClinic.id,
      rating: selectedReviewRating,
      review_text: reviewText
    })
  })
    .then(res => res.json())
    .then(data => {

      if (!data.success) {
        alert(data.message || 'Failed to submit review.');

        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Submit Review';
        }

        return;
      }

      location.reload();

    })
    .catch(error => {

      console.error('Review submission error:', error);

      alert('Server error. Please try again.');

      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Review';
      }
    });
}

// ── BOOKING MODAL ─────────────────────────────────────────────────────────────
const TIME_SLOTS = ['8:00 AM', '8:30 AM', '9:00 AM', '9:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM', '2:00 PM', '2:30 PM', '3:00 PM', '3:30 PM', '4:00 PM', '4:30 PM', '5:00 PM', '5:30 PM'];
let UNAVAILABLE = [];
let selectedTime = null;
let selectedServices = [];

function openBooking(id) {
  const c = id ? CLINICS_DATA.find(x => x.id === id) : selectedClinic;
  if (!c) return;
  selectedClinic = c;
  selectedTime = null;
  selectedServices = [];
  closeModal();

  // Set today as default date
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');
  const todayStr = `${yyyy}-${mm}-${dd}`;
  const maxDate = new Date(today);
  maxDate.setDate(today.getDate() + 60);
  const maxStr = maxDate.toISOString().split('T')[0];

  document.getElementById('bookingClinicName').textContent = c.name;
  document.getElementById('bookingContent').innerHTML = `
    <div class="booking-body" id="bookingForm">
      <div class="booking-section-title">Patient Information</div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input class="form-input" id="bkName" type="text" placeholder="Your full name" value="${window.PATIENT_NAME || ''}">
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input class="form-input" id="bkPhone" type="tel" placeholder="+601X-XXXXXXX" value="${window.PATIENT_PHONE || ''}">
        </div>
      </div>

      <div class="booking-section-title" style="margin-top:4px">Appointment Details</div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Appointment Date</label>
          <input class="form-input" id="bkDate" type="date" min="${todayStr}" max="${maxStr}" value="${todayStr}" onchange="loadAvailability()">
        </div>
        <div class="form-group">
<label class="form-label">Service Type</label>
<div style="position:relative;">
  <button type="button" class="form-input" onclick="toggleServiceDropdown()" style="text-align:left;cursor:pointer;background:#fff;">
    <span id="serviceSelectText">Select service(s)...</span>
    <span style="float:right;color:#8aa0ae;">▾</span>
  </button>

  <div id="serviceDropdown" style="display:none;position:absolute;z-index:1000;left:0;right:0;top:calc(100% + 4px);background:#fff;border:1px solid #c9dfe2;border-radius:10px;padding:6px;max-height:220px;overflow-y:auto;box-shadow:0 8px 20px rgba(0,0,0,.08);">
    ${(window.CLINIC_SERVICES[selectedClinic.id] || []).map(service => `
      <label style="display:flex;align-items:center;gap:8px;padding:9px 10px;border-radius:7px;cursor:pointer;font-size:13px;">
        <input type="checkbox" value="${service.name}" data-duration="${service.duration}" onclick="toggleSelectedService(this)">
        <span>${service.name}</span>
      </label>
    `).join('')}
  </div>
</div>

<div id="selectedServicesText" style="margin-top:6px;font-size:12px;color:var(--text3);">
  No service selected
</div>
        </div>
      </div>

      <div class="form-group full">
        <label class="form-label">Preferred Time Slot</label>
        <div class="time-slots">
          ${TIME_SLOTS.map((t, i) => `
            <div class="time-slot ${UNAVAILABLE.includes(i) ? 'unavailable' : ''}" 
                 onclick="selectTimeSlot(this,'${t}',${UNAVAILABLE.includes(i)})">${t}</div>
          `).join('')}
        </div>
      </div>

      <div class="form-group full">
        <label class="form-label">Notes / Symptoms (optional)</label>
        <textarea class="form-textarea" id="bkNotes" placeholder="Describe your concern or any relevant medical history…"></textarea>
      </div>
    </div>
    <div class="booking-footer">
      <button class="book-cancel-btn" onclick="closeBooking()">Cancel</button>
      <button class="book-submit-btn" onclick="submitBooking()">
        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        Confirm Booking
      </button>
    </div>
  `;

  document.getElementById('bookingOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function toggleServiceDropdown() {
  const box = document.getElementById('serviceDropdown');
  if (!box) return;
  box.style.display = box.style.display === 'block' ? 'none' : 'block';
}

function toggleSelectedService(checkbox) {
  const name = checkbox.value;
  const duration = Number(checkbox.dataset.duration) || 0;

  if (checkbox.checked) {
    if (!selectedServices.some(s => s.name === name)) {
      selectedServices.push({ name, duration });
    }
  } else {
    selectedServices = selectedServices.filter(s => s.name !== name);
  }

  const text = document.getElementById('selectedServicesText');

  text.textContent = selectedServices.length
    ? selectedServices.map(s => s.name).join(', ')
    : 'No service selected';
  loadAvailability();
}

function loadAvailability() {
  const date = document.getElementById('bkDate')?.value;
  if (!date || !selectedServices.length) return;

  const url = 'getavailability.php?clinic_id=' +
    encodeURIComponent(selectedClinic.id) +
    '&date=' + encodeURIComponent(date) +
    '&services_json=' + encodeURIComponent(JSON.stringify(selectedServices));

  fetch(url)
    .then(res => res.json())
    .then(data => {
      const slots = data.slots || [];
      document.querySelectorAll('.time-slot').forEach(slot => {
        const time = slot.textContent.trim();
        const found = slots.find(s => s.time === time);
        const available = found?.available === true;

        slot.classList.toggle('unavailable', !available);
        slot.style.opacity = available ? '1' : '0.45';
        slot.style.cursor = available ? 'pointer' : 'not-allowed';
        slot.onclick = available
          ? () => selectTimeSlot(slot, time, false)
          : null;
      });

      selectedTime = null;
    })
    .catch(() => {
      console.error('Failed to load availability.');
    });
}

function selectTimeSlot(el, time, unavail) {
  if (unavail) return;
  document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
  el.classList.add('selected');
  selectedTime = time;
}

function closeBooking() {
  document.getElementById('bookingOverlay').classList.remove('open');
  document.body.style.overflow = '';
}

function submitBooking() {
  const name = document.getElementById('bkName')?.value?.trim();
  const phone = document.getElementById('bkPhone')?.value?.trim();
  const date = document.getElementById('bkDate')?.value;
  const services = selectedServices;

  if (!services.length) {
    alert('Please select at least one service.');
    return;
  }

  const serviceText = services
    .map(service => service.name)
    .join(', ');

  const totalDuration = services
    .reduce(
      (total, service) =>
        total + Number(service.duration || 0),
      0
    );
  const notes = document.getElementById('bkNotes')?.value || '';

  if (!name) { alert('Please enter your name.'); return; }
  if (!phone) { alert('Please enter your phone number.'); return; }
  if (!date) { alert('Please select a date.'); return; }
  if (!selectedTime) { alert('Please select a time slot.'); return; }

  // Format date for display
  const d = new Date(date);
  const formatted = d.toLocaleDateString('en-MY', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

  // Show success state
  document.getElementById('bookingContent').innerHTML = `
    <div class="booking-success">
      <div class="booking-success-icon">
        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
      </div>
      <h3>Booking Confirmed! 🎉</h3>
      <p>Your appointment request has been sent to <strong>${selectedClinic.name}</strong>. You'll receive a confirmation shortly.</p>
      <div class="booking-success-details">
        <div><span>Clinic</span><span>${selectedClinic.name}</span></div>
        <div><span>Services</span><span>${serviceText}</span></div>
        <div><span>Date</span><span>${formatted}</span></div>
        <div><span>Time</span><span>${selectedTime}</span></div>
        <div><span>Patient</span><span>${name}</span></div>
        <div><span>Phone</span><span>${phone}</span></div>
      </div>
      <p style="font-size:12px;color:var(--text3)">Reference: APT-${Date.now().toString().slice(-6)}</p>
      <div class="booking-footer" style="padding:16px 0 0">
        <button class="book-submit-btn" onclick="closeBooking()">Done</button>
      </div>
    </div>
  `;

  fetch('bookappointment.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: new URLSearchParams({
      clinic_id: selectedClinic.id,
      appointment_date: date,
      appointment_time: selectedTime,
      service: serviceText,
      services_json: JSON.stringify(services),
      total_duration_minutes: totalDuration,
      patient_phone: phone,
      notes: notes,
    })
  })
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        alert(data.message || 'Booking failed.');
        return;
      }

      const d = new Date(date);
      const formatted = d.toLocaleDateString('en-MY', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
      });

      document.getElementById('bookingContent').innerHTML = `
    <div class="booking-success">
      <div class="booking-success-icon">
        <svg viewBox="0 0 24 24">
          <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7 9 16.17z"/>
        </svg>
      </div>

      <h3>Booking Confirmed! 🎉</h3>

      <p>
        Your appointment request has been sent to
        <strong>${selectedClinic.name}</strong>.
        You'll receive a confirmation shortly.
      </p>

      <div class="booking-success-details">
        <div>
          <span>Clinic</span>
          <span>${selectedClinic.name}</span>
        </div>

        <div>
          <span>Services</span>
          <span>${serviceText}</span>
        </div>

        <div>
          <span>Date</span>
          <span>${formatted}</span>
        </div>

        <div>
          <span>Time</span>
          <span>${selectedTime}</span>
        </div>

        <div>
          <span>Patient</span>
          <span>${name}</span>
        </div>

        <div>
          <span>Phone</span>
          <span>${phone}</span>
        </div>
      </div>

      <div class="booking-footer" style="padding:16px 0 0">
        <button class="book-submit-btn" onclick="closeBooking()">
          Done
        </button>
      </div>
    </div>
  `;
    })
    .catch(() => {
      alert('Server error. Please try again.');
    });
}

// Booking from the detail modal's "Book Appointment" button
function bookClinic(id) {
  const clinic = id ? CLINICS_DATA.find(c => c.id === id) : selectedClinic;
  closeModal();
  openBooking(clinic?.id);
}

// ESC to close
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeModal(); closeBooking(); }
});