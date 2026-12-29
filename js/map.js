let map = null;
let markersLayer = [];
let userMarker = null;


function initMap() {

    if (map) return;

    map = L.map('leafletMap').setView(
        [3.1390, 101.6869],
        7
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution:
                '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    renderMapMarkers(filteredClinics);
    renderMapList(filteredClinics);

    setTimeout(() => {

        map.invalidateSize();

    }, 200);
}


function setView(view) {

    currentView = view;

    document
        .getElementById('tabGrid')
        .classList
        .toggle('active', view === 'grid');

    document
        .getElementById('tabMap')
        .classList
        .toggle('active', view === 'map');

    document
        .getElementById('gridView')
        .style
        .display = view === 'grid'
        ? 'block'
        : 'none';

    document
        .getElementById('mapView')
        .classList
        .toggle('active', view === 'map');

    if (view === 'map') {

        setTimeout(() => {

            initMap();

            refreshMap();

        }, 100);
    }
}

function renderMapMarkers(clinics) {

    if (!map) return;

    markersLayer.forEach(marker => {

        map.removeLayer(marker);

    });

    markersLayer = [];

    const bounds = [];

    clinics.forEach((c, index) => {

        if (!c.lat || !c.lng) return;

        const lat = parseFloat(c.lat);
        const lng = parseFloat(c.lng);

        const popupHTML = `
            <div style="min-width:220px">

                <div style="
                    font-size:18px;
                    font-weight:700;
                    margin-bottom:6px;
                ">
                    ${c.name}
                </div>

                <div style="
                    color:#64748B;
                    margin-bottom:8px;
                    font-size:14px;
                ">
                    ${c.address || 'Address not available'}
                </div>

                <div style="
                    display:flex;
                    gap:8px;
                    flex-wrap:wrap;
                    margin-bottom:10px;
                ">

                    <span style="
                        background:#ECFDF5;
                        color:#065F46;
                        padding:4px 10px;
                        border-radius:999px;
                        font-size:12px;
                    ">
                        ${c.city || 'Unknown city'}
                    </span>

                    ${
                        c.distance != null
                        ? `
                        <span style="
                            background:#EFF6FF;
                            color:#1D4ED8;
                            padding:4px 10px;
                            border-radius:999px;
                            font-size:12px;
                        ">
                            ${c.distance.toFixed(1)} km away
                        </span>
                        `
                        : ''
                    }

                </div>

                <button
                    onclick="openBooking(${c.id})"
                    style="
                        width:100%;
                        border:none;
                        background:#0F766E;
                        color:white;
                        padding:10px;
                        border-radius:12px;
                        cursor:pointer;
                        font-weight:600;
                    "
                >
                    Book Appointment
                </button>

            </div>
        `;

        const marker = L.marker([
            lat,
            lng
        ])
        .addTo(map)
        .bindPopup(popupHTML);

        markersLayer.push(marker);

        bounds.push([lat, lng]);
    });

    if (bounds.length > 0) {

        const mapBounds = L.latLngBounds(bounds);

        if (userLocation) {

            mapBounds.extend([
                userLocation.lat,
                userLocation.lng
            ]);
        }

        map.fitBounds(mapBounds, {
            padding: [50, 50]
        });
    }
}

function renderMapList(list) {

    const title =
        document.getElementById('mapListTitle');

    const wrap =
        document.getElementById('mapList');

    if (!title || !wrap) return;

    title.textContent =
        `${list.length} clinic${list.length !== 1 ? 's' : ''} found`;

    wrap.innerHTML = list.map(c => `

        <div
            class="map-list-item"
            onclick="openModal(${c.id})"
        >

            <div class="map-item-content">

                <div class="map-item-name">
                    ${c.name}
                </div>

                <div class="map-item-city">
                    ${c.city || 'Unknown city'}
                </div>

                ${
                    c.distance != null
                    ? `
                    <div class="map-item-distance">
                        📍 ${c.distance.toFixed(1)} km away
                    </div>
                    `
                    : ''
                }

            </div>

            <button
                class="map-book-btn"
                onclick="event.stopPropagation();openBooking(${c.id})"
            >
                Book
            </button>

        </div>

    `).join('');
}


function getNearMe() {

    if (!navigator.geolocation) {

        alert(
            'Geolocation not supported.'
        );

        return;
    }

    const nearBtn =
        document.getElementById('nearMeBtn');

    if (nearBtn) {

        nearBtn.classList.add('loading');
    }

    navigator.geolocation.getCurrentPosition(

        (position) => {

            userLocation = {

                lat: position.coords.latitude,
                lng: position.coords.longitude
            };

            if (userMarker) {

                map.removeLayer(userMarker);
            }

            userMarker = L.marker(
                [
                    userLocation.lat,
                    userLocation.lng
                ]
            )
            .addTo(map)
            .bindPopup(
                '<strong>Your Location</strong>'
            );

            CLINICS_DATA.forEach(c => {

                if (c.lat && c.lng) {

                    c.distance = haversine(

                        userLocation.lat,
                        userLocation.lng,

                        parseFloat(c.lat),
                        parseFloat(c.lng)
                    );
                }
            });

            applyFilters();

            if (nearBtn) {

                nearBtn.classList.remove('loading');
            }

            const banner =
                document.getElementById('locationBanner');

            if (banner) {

                banner.classList.add('show');
            }

            const text =
                document.getElementById('locationBannerText');

            if (text) {

                text.textContent =
                    'Showing clinics near your location';
            }

            setView('map');
        },

        () => {

            alert(
                'Unable to detect your location.'
            );

            if (nearBtn) {

                nearBtn.classList.remove('loading');
            }
        }
    );
}


function clearLocation() {

    userLocation = null;

    CLINICS_DATA.forEach(c => {

        c.distance = null;
    });

    if (userMarker && map) {

        map.removeLayer(userMarker);

        userMarker = null;
    }

    const banner =
        document.getElementById('locationBanner');

    if (banner) {

        banner.classList.remove('show');
    }

    filteredClinics = [...CLINICS_DATA];

    renderClinics(filteredClinics);

    refreshMap();
}


function haversine(
    lat1,
    lon1,
    lat2,
    lon2
) {

    const R = 6371;

    const dLat =
        (lat2 - lat1) * Math.PI / 180;

    const dLon =
        (lon2 - lon1) * Math.PI / 180;

    const a =

        Math.sin(dLat / 2) *
        Math.sin(dLat / 2) +

        Math.cos(lat1 * Math.PI / 180) *
        Math.cos(lat2 * Math.PI / 180) *

        Math.sin(dLon / 2) *
        Math.sin(dLon / 2);

    const c =

        2 * Math.atan2(
            Math.sqrt(a),
            Math.sqrt(1 - a)
        );

    return R * c;
}


function refreshMap() {

    renderMapMarkers(filteredClinics);

    renderMapList(filteredClinics);

    setTimeout(() => {

        if (map) {

            map.invalidateSize();
        }

    }, 100);
}