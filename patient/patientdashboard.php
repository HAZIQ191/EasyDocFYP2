<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../login.php");
    exit;
}

$patientName  = htmlspecialchars($_SESSION['user_name'] ?? 'Patient');
$patientEmail = htmlspecialchars($_SESSION['user_email'] ?? '');
$patientInitial = strtoupper(substr($patientName, 0, 1));

$clinics = [];
$favorites = [];
$clinicServices = [];
$clinicImages=[];


try {

    $db = getDB();

    // LOAD CLINICS
    $stmt = $db->query("
        SELECT
    c.id,
    c.name,
    c.address,
    c.city,
    c.state,
    c.phone,
    c.image,
    c.specialty,
    c.lat,
    c.lng,
    c.operating_hours,

    (
        SELECT COUNT(*)
        FROM doctors d
        WHERE d.clinic_id = c.id
          AND COALESCE(d.is_active, 1) = 1
    ) AS doctors

FROM clinics c

WHERE COALESCE(c.is_active, 1) = 1

ORDER BY c.name
    ");

    $clinics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // LOAD CLINIC IMAGES (up to 3 per clinic, ordered)
    $imageStmt = $db->query("
        SELECT
            ci.clinic_id,
            ci.image,
            ci.sort_order
        FROM clinic_images ci
        INNER JOIN clinics c ON c.id = ci.clinic_id
        WHERE COALESCE(c.is_active, 1) = 1
        ORDER BY ci.clinic_id, ci.sort_order, ci.id
    ");

    $clinicImages = [];

    foreach ($imageStmt->fetchAll(PDO::FETCH_ASSOC) as $img) {
        $clinicId = (int)$img['clinic_id'];

        if (!isset($clinicImages[$clinicId])) {
            $clinicImages[$clinicId] = [];
        }

        $clinicImages[$clinicId][] = $img['image'];
    }

    // Fallback: if a clinic has no rows in clinic_images yet, use its legacy cover image
    foreach ($clinics as $clinicRow) {
        $cid = (int)$clinicRow['id'];
        if (empty($clinicImages[$cid]) && !empty($clinicRow['image'])) {
            $clinicImages[$cid] = [$clinicRow['image']];
        }
    }

    // LOAD CLINIC SERVICES
    $serviceStmt = $db->query("
        SELECT
            cs.clinic_id,
            cs.id AS clinic_service_id,
            cs.service_name,
            cs.duration_minutes
        FROM clinic_services cs
        INNER JOIN clinics c ON c.id = cs.clinic_id
        WHERE COALESCE(c.is_active, 1) = 1
        ORDER BY cs.clinic_id, cs.service_name
    ");

    $clinicServices = [];

    foreach ($serviceStmt->fetchAll(PDO::FETCH_ASSOC) as $service) {
        $clinicId = (int)$service['clinic_id'];

        if (!isset($clinicServices[$clinicId])) {
            $clinicServices[$clinicId] = [];
        }

        $clinicServices[$clinicId][] = [
            'id' => (int)$service['clinic_service_id'],
            'name' => $service['service_name'],
            'duration' => (int)$service['duration_minutes'],
            'variants' => []
        ];
    }

    // LOAD TREATMENT PRICES (variants/options per service, if the clinic has added any)
    try {
        $priceStmt = $db->query("
            SELECT
                csp.clinic_service_id,
                csp.variant_name,
                csp.price_type,
                csp.price_min,
                csp.price_max,
                csp.price_unit
            FROM clinic_service_prices csp
            INNER JOIN clinic_services cs ON cs.id = csp.clinic_service_id
            INNER JOIN clinics c ON c.id = cs.clinic_id
            WHERE COALESCE(c.is_active, 1) = 1
            ORDER BY csp.clinic_service_id, csp.sort_order, csp.id
        ");

        $pricesByService = [];

        foreach ($priceStmt->fetchAll(PDO::FETCH_ASSOC) as $price) {
            $serviceId = (int)$price['clinic_service_id'];

            if (!isset($pricesByService[$serviceId])) {
                $pricesByService[$serviceId] = [];
            }

            $pricesByService[$serviceId][] = [
                'variant' => $price['variant_name'],
                'type' => $price['price_type'],
                'min' => $price['price_min'] !== null ? (float)$price['price_min'] : null,
                'max' => $price['price_max'] !== null ? (float)$price['price_max'] : null,
                'unit' => $price['price_unit']
            ];
        }

        // Attach variant price rows onto each clinic's services list
        foreach ($clinicServices as $clinicId => &$services) {
            foreach ($services as &$service) {
                if (isset($pricesByService[$service['id']])) {
                    $service['variants'] = $pricesByService[$service['id']];
                }
            }
            unset($service);
        }
        unset($services);

    } catch (Exception $e) {
        // clinic_service_prices table may not exist yet (migration not run) —
        // fail quietly, patient dashboard will show "not provided" fallback
        error_log('patientdashboard treatment prices load error: ' . $e->getMessage());
    }

    // LOAD CLINIC RATINGS (average rating + review count, if any reviews exist)
    $clinicRatings = [];

    try {
        $ratingStmt = $db->query("
            SELECT
                cr.clinic_id,
                ROUND(AVG(cr.rating), 1) AS avg_rating,
                COUNT(*) AS review_count
            FROM clinic_reviews cr
            INNER JOIN clinics c ON c.id = cr.clinic_id
            WHERE COALESCE(c.is_active, 1) = 1
            GROUP BY cr.clinic_id
        ");

        foreach ($ratingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $clinicRatings[(int)$row['clinic_id']] = [
                'avg' => (float)$row['avg_rating'],
                'count' => (int)$row['review_count']
            ];
        }

    } catch (Exception $e) {
        // clinic_reviews table may not exist yet (migration not run) —
        // fail quietly, patient dashboard will show "No reviews yet"
        error_log('patientdashboard ratings load error: ' . $e->getMessage());
    }

    // Merge rating summary onto each clinic row
    foreach ($clinics as &$clinic) {
        $cid = (int)$clinic['id'];
        $clinic['rating'] = $clinicRatings[$cid]['avg'] ?? null;
        $clinic['reviews'] = $clinicRatings[$cid]['count'] ?? 0;
    }
    unset($clinic);

    // LOAD FAVORITES
    $favStmt = $db->prepare("
        SELECT clinic_id
        FROM favorite_clinics
        WHERE patient_id = ?
    ");

    $favStmt->execute([
        $_SESSION['user_id']
    ]);

    $favorites = $favStmt->fetchAll(PDO::FETCH_COLUMN);

    // MARK FAVORITE CLINICS
    foreach ($clinics as &$clinic) {

        $clinic['isFavorite'] = in_array(
            $clinic['id'],
            $favorites
        );
    }

} catch (Exception $e) {

    error_log(
        'patientdashboard clinics load error: ' .
        $e->getMessage()
    );
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EasyDoc Dental — Patient Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<link rel="stylesheet" href="../css/patientdashboard.css">
<style>
.service-picker{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:8px}
.service-option{position:relative;display:flex;align-items:center;gap:10px;min-height:48px;padding:11px 13px;border:1px solid #c9dfe2;border-radius:12px;background:#fff;cursor:pointer;transition:.15s ease;color:var(--text,#183b5a);font-size:14px}
.service-option:hover{border-color:var(--teal,#0a8f83);background:#f5fbfa}
.service-option.selected{border-color:var(--teal,#0a8f83);background:#eaf8f6;box-shadow:0 0 0 1px var(--teal,#0a8f83)}
.service-option input{position:absolute;opacity:0;pointer-events:none}
.service-check{width:18px;height:18px;flex:0 0 18px;border:1.5px solid #b7cfd2;border-radius:5px;display:inline-flex;align-items:center;justify-content:center;color:transparent;background:#fff}
.service-option.selected .service-check{background:var(--teal,#0a8f83);border-color:var(--teal,#0a8f83);color:#fff}
.service-duration{display:block;margin-top:2px;font-size:11px;color:var(--text3,#718096)}
.selected-services-summary{margin-top:10px;padding:10px 12px;border-radius:10px;background:#f5f8f9;color:var(--text3,#526777);font-size:12px}
.selected-services-summary strong{color:var(--text,#183b5a)}
@media(max-width:600px){.service-picker{grid-template-columns:1fr}}

/* CLINIC IMAGE GALLERY (modal) */
.clinic-gallery{position:relative;border-radius:14px;overflow:hidden;background:#eef4f4}
.clinic-gallery-main{position:relative;width:100%;aspect-ratio:16/9;background:#e4edec;display:flex;align-items:center;justify-content:center;overflow:hidden}
.clinic-gallery-main img{width:100%;height:100%;object-fit:cover;display:block}
.clinic-gallery-main .clinic-placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#9fb8bb}
.clinic-gallery-main .clinic-placeholder svg{width:56px;height:56px;fill:#9fb8bb}
.clinic-gallery-nav{position:absolute;top:50%;transform:translateY(-50%);width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.9);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.18);color:var(--teal,#0a8f83);font-size:16px}
.clinic-gallery-nav:hover{background:#fff}
.clinic-gallery-nav.prev{left:10px}
.clinic-gallery-nav.next{right:10px}
.clinic-gallery-dots{position:absolute;bottom:10px;left:0;right:0;display:flex;justify-content:center;gap:6px}
.clinic-gallery-dot{width:7px;height:7px;border-radius:50%;background:rgba(255,255,255,.6);cursor:pointer;border:1px solid rgba(0,0,0,.15)}
.clinic-gallery-dot.active{background:var(--teal,#0a8f83);border-color:var(--teal,#0a8f83)}
.clinic-gallery-thumbs{display:flex;gap:8px;margin-top:8px;padding:0 2px}
.clinic-gallery-thumb{width:64px;height:48px;border-radius:8px;overflow:hidden;cursor:pointer;border:2px solid transparent;flex:0 0 auto;opacity:.7;transition:.15s ease}
.clinic-gallery-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.clinic-gallery-thumb.active{border-color:var(--teal,#0a8f83);opacity:1}
.clinic-gallery-count{position:absolute;top:10px;right:10px;background:rgba(0,0,0,.55);color:#fff;font-size:11px;padding:3px 8px;border-radius:20px}

/* SPECIALTIES → VIEW MORE & PRICE LINK */
.view-price-link{display:inline-flex;align-items:center;gap:4px;margin-top:8px;font-size:13px;font-weight:600;color:var(--teal,#0a8f83);background:none;border:none;cursor:pointer;padding:0}
.view-price-link:hover{text-decoration:underline}

/* RATING DISPLAY */
.rating-stars{color:#F59E0B;letter-spacing:1px}
.rating-stars .star-empty{color:#e0d7c4}
.no-reviews-text{color:var(--text3,#718096);font-size:13px}

/* TREATMENT & PRICE MODAL */
.treatment-modal-overlay{position:fixed;inset:0;background:rgba(15,32,42,.55);display:none;align-items:center;justify-content:center;z-index:1000;padding:20px}
.treatment-modal-overlay.open{display:flex}
.treatment-modal{background:#fff;border-radius:16px;max-width:560px;width:100%;max-height:85vh;display:flex;flex-direction:column;overflow:hidden}
.treatment-modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #eef2f2}
.treatment-modal-title{font-family:'Playfair Display',serif;font-size:19px;font-weight:600;color:var(--text,#183b5a)}
.treatment-modal-close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:var(--text3,#718096)}
.treatment-modal-body{padding:18px 22px;overflow-y:auto}
.treatment-empty{padding:20px 0;text-align:center;color:var(--text3,#718096);font-size:14px}
.treatment-item{padding:14px 0;border-bottom:1px solid #f0f3f3}
.treatment-item:last-child{border-bottom:none}
.treatment-item-name{font-weight:600;color:var(--text,#183b5a);font-size:14.5px;margin-bottom:6px}
.treatment-variant-row{display:flex;align-items:center;justify-content:space-between;padding:6px 0;font-size:13.5px;color:var(--text,#183b5a)}
.treatment-variant-name{color:var(--text3,#526777)}
.treatment-variant-price{font-weight:600;color:var(--teal,#0a8f83);white-space:nowrap;margin-left:12px}
.treatment-no-price{font-size:12.5px;color:var(--text3,#a0aab0);font-style:italic}

/* LEAVE A REVIEW MODAL */
.review-modal-overlay{position:fixed;inset:0;background:rgba(15,32,42,.55);display:none;align-items:center;justify-content:center;z-index:1000;padding:20px}
.review-modal-overlay.open{display:flex}
.review-modal{background:#fff;border-radius:16px;max-width:440px;width:100%;overflow:hidden}
.review-modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #eef2f2}
.review-modal-title{font-family:'Playfair Display',serif;font-size:19px;font-weight:600;color:var(--text,#183b5a)}
.review-modal-close{background:none;border:none;font-size:22px;line-height:1;cursor:pointer;color:var(--text3,#718096)}
.review-modal-body{padding:20px 22px}
.review-star-picker{display:flex;gap:6px;justify-content:center;margin-bottom:16px}
.review-star{font-size:34px;color:#e0d7c4;cursor:pointer;transition:.1s ease;line-height:1}
.review-star:hover, .review-star.active{color:#F59E0B}
.review-textarea{width:100%;min-height:90px;border:1px solid #d7e4e6;border-radius:10px;padding:10px 12px;font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--text,#183b5a);resize:vertical}
.review-textarea:focus{outline:none;border-color:var(--teal,#0a8f83)}
.review-modal-actions{display:flex;gap:10px;margin-top:16px}
.review-btn{flex:1;padding:11px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;border:none}
.review-btn-outline{background:#fff;border:1px solid #d7e4e6;color:var(--text,#183b5a)}
.review-btn-teal{background:var(--teal,#0a8f83);color:#fff}

/*review style*/
.view-price-link,
.review-more-link{
  display:inline-flex;
  align-items:center;
  gap:4px;
  margin-top:8px;
  padding:0;
  border:none;
  background:none;
  cursor:pointer;
  font-family:'Playfair Display',serif;
  font-size:13px;
  font-weight:600;
  color:var(--teal,#0a8f83);
  letter-spacing:.15px;
}

.view-price-link:hover,
.review-more-link:hover{
  text-decoration:underline;
}
</style>

</head>
<body>

<script>
  // Expose patient name to JS
  window.PATIENT_NAME = <?php echo json_encode($patientName); ?>;
  window.PATIENT_PHONE = <?php echo json_encode($_SESSION['user_phone'] ?? ''); ?>;
  window.CLINICS_DATA = <?php echo json_encode($clinics, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  window.CLINIC_SERVICES = <?php echo json_encode(
      $clinicServices,
      JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
  ); ?>;
  window.CLINIC_IMAGES = <?php echo json_encode(
      $clinicImages,
      JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
  ); ?>;
</script>

<!-- NAV -->
<?php
$currentPage='dashboard';
include 'includes/header.php';
?>

<!-- HERO -->
<div class="hero">
  <div class="hero-inner">
    <div class="hero-greeting" id="heroGreeting">Good morning, <?php echo $patientName; ?> 👋</div>
    <div class="hero-title">Find the right clinic,<br>right now</div>
    <div class="hero-sub">Search clinics across Malaysia by name, specialty, or location</div>

    <div class="search-box">
      <div class="search-input-wrap">
        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
        <input type="text" class="search-input" id="searchInput" placeholder="Clinic name, location, or specialty…" oninput="debouncedSearch()">
      </div>
      <div class="search-divider"></div>
      <div class="search-location" onclick="getNearMe()">
        <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
        <span id="locationLabel">Near Me</span>
      </div>
      <button class="search-btn" onclick="doSearch()">
        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5z"/></svg>
        Search
      </button>
    </div>
  </div>
</div>

<!-- MAIN -->
<div class="main">

  <!-- Location Banner -->
  <div class="location-banner" id="locationBanner">
    <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
    <div class="location-banner-text" id="locationBannerText">Showing clinics near your location</div>
    <button class="location-banner-close" onclick="clearLocation()">×</button>
  </div>

  <!-- VIEW TOGGLE + NEAR ME -->
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px">
    <div class="view-tabs">
      <div class="view-tab active" id="tabGrid" onclick="setView('grid')">
        <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z"/></svg>
        List View
      </div>
      <div class="view-tab" id="tabMap" onclick="setView('map')">
        <svg viewBox="0 0 24 24"><path d="M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z"/></svg>
        Map View
      </div>
    </div>
    <button class="near-me-btn" id="nearMeBtn" onclick="getNearMe()">
      <svg viewBox="0 0 24 24"><path d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3c-.46-4.17-3.77-7.48-7.94-7.94V1h-2v2.06C6.83 3.52 3.52 6.83 3.06 11H1v2h2.06c.46 4.17 3.77 7.48 7.94 7.94V23h2v-2.06c4.17-.46 7.48-3.77 7.94-7.94H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/></svg>
      <span id="nearMeLabel">Find Clinics Near Me</span>
    </button>
  </div>

  <!-- FILTERS -->
  <div class="filters-bar">
    <select class="filter-select" id="filterSpecialty" onchange="applyFilters()">
     <option value="">All Specialties</option>

<option value="Dental Crown(s) & Bridge(s)">
  Dental Crown(s) & Bridge(s)
</option>

<option value="Acrylic & Flexible Denture(s)">
  Acrylic & Flexible Denture(s)
</option>

<option value="Composite Filling & Direct Veneers">
  Composite Filling & Direct Veneers
</option>

<option value="Braces">
  Braces
</option>

<option value="Clear Aligner & Invisalign">
  Clear Aligner & Invisalign
</option>

<option value="Consultation & Check-up">
  Consultation & Check-up
</option>

<option value="Root Canal Treatment">
  Root Canal Treatment
</option>

<option value="Dental Teeth Whitening">
  Dental Teeth Whitening
</option>

<option value="Wisdom Tooth Removal">
  Wisdom Tooth Removal
</option>

<option value="Dental Implant">
  Dental Implant
</option>

<option value="3D Digital X-Rays">
  3D Digital X-Rays
</option>

<option value="Bruxism & Sport Mouth Guards">
  Bruxism & Sport Mouth Guards
</option>
    </select>
    <select class="filter-select" id="filterState" onchange="applyFilters()">
      <option value="">All States</option>

<option value="Johor">Johor</option>

<option value="Kedah">Kedah</option>

<option value="Kelantan">Kelantan</option>

<option value="Melaka">Melaka (Malacca)</option>

<option value="Negeri Sembilan">Negeri Sembilan</option>

<option value="Pahang">Pahang</option>

<option value="Pulau Pinang">Penang (Pulau Pinang)</option>

<option value="Perak">Perak</option>

<option value="Perlis">Perlis</option>

<option value="Selangor">Selangor</option>

<option value="Terengganu">Terengganu</option>

<option value="Sabah">Sabah</option>

<option value="Sarawak">Sarawak</option>

<option value="Kuala Lumpur">Kuala Lumpur (WP)</option>

<option value="Putrajaya">Putrajaya (WP)</option>

<option value="Labuan">Labuan (WP)</option>
    </select>
    <select class="filter-select" id="radiusFilter" onchange="applyFilters()" style="display:none">
      <!--<option value="me">Me</option> -->
      <option value="999999">All</option>
      <option value="5">Within 5 km</option>
      <option value="10" selected>Within 10 km</option>
      <option value="20">Within 20 km</option>
      <option value="50">Within 50 km</option>
      
    </select>
    <div class="filter-chip" id="chipFavorite" onclick="toggleChip(this,'favorite')">❤️ Favorites</div>
    <div class="results-count" id="resultsCount">Showing 6 clinics</div>
  </div>

  <!-- GRID VIEW -->
  <div id="gridView">
    <div class="clinics-grid" id="clinicsGrid"></div>
    <div id="clinicsPagination" class="pagination-bar"></div>
    <div id="emptyState" class="empty-state" style="display:none">
      <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
      <p>No clinics found</p>
      <small>Try adjusting your search or filters</small>
    </div>
  </div>

  <!-- MAP VIEW -->
  <div class="map-container" id="mapView">
    <div class="map-wrap">
      <!-- Real Leaflet map renders here -->
      <div id="leafletMap"></div>
        <!--<button
          class="locate-btn"
          onclick="getNearMe()"
        >
            📍 Locate Me

        </button>-->
    </div>
    <div>
      <div style="font-size:12px;color:var(--text3);margin-bottom:10px;font-weight:500;text-transform:uppercase;letter-spacing:0.05em" id="mapListTitle">Clinics nearby</div>
      <div class="map-list" id="mapList"></div>
    </div>
  </div>

</div>

<!-- CLINIC DETAIL MODAL -->
<div class="modal-overlay" id="clinicModal" onclick="if(event.target===this)closeModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modalClinicName">Klinik Damansara</div>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <div class="modal-body">
      <div class="clinic-gallery" id="modalGallery"></div>
      <div id="modalBody"></div>
      <div class="modal-actions">
        <button class="modal-btn modal-btn-outline" onclick="closeModal()">Close</button>
        <button class="modal-btn modal-btn-outline" onclick="openReviewModal()">⭐ Leave a Review</button>
        <button class="modal-btn modal-btn-teal" onclick="bookClinic()">Book Appointment</button>
      </div>
    </div>
  </div>
</div>

<!-- BOOKING MODAL -->
<div class="booking-overlay" id="bookingOverlay" onclick="if(event.target===this)closeBooking()">
  <div class="booking-modal">
    <div class="booking-header">
      <div>
        <div class="booking-title">Book Appointment</div>
        <div class="booking-clinic-name" id="bookingClinicName"></div>
      </div>
      <button class="booking-close" onclick="closeBooking()">×</button>
    </div>
    <div id="bookingContent"></div>
  </div>
</div>

<!-- TREATMENT & PRICE MODAL -->
<div class="treatment-modal-overlay" id="treatmentModal" onclick="if(event.target===this)closeTreatmentModal()">
  <div class="treatment-modal">
    <div class="treatment-modal-header">
      <div class="treatment-modal-title" id="treatmentModalClinicName">Treatment & Price</div>
      <button class="treatment-modal-close" onclick="closeTreatmentModal()">×</button>
    </div>
    <div class="treatment-modal-body" id="treatmentModalBody"></div>
  </div>
</div>

<!-- LEAVE A REVIEW MODAL -->
<div class="review-modal-overlay" id="reviewModal" onclick="if(event.target===this)closeReviewModal()">
  <div class="review-modal">
    <div class="review-modal-header">
      <div class="review-modal-title">Leave a Review</div>
      <button class="review-modal-close" onclick="closeReviewModal()">×</button>
    </div>
    <div class="review-modal-body">
      <div class="review-star-picker" id="reviewStarPicker">
        <span class="review-star" data-value="1">★</span>
        <span class="review-star" data-value="2">★</span>
        <span class="review-star" data-value="3">★</span>
        <span class="review-star" data-value="4">★</span>
        <span class="review-star" data-value="5">★</span>
      </div>
      <textarea class="review-textarea" id="reviewText" placeholder="Share your experience (optional)…"></textarea>
      <div class="review-modal-actions">
        <button class="review-btn review-btn-outline" onclick="closeReviewModal()">Cancel</button>
        <button class="review-btn review-btn-teal" onclick="submitReview()">Submit Review</button>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/ai-widget.php'; ?>

<?php include 'includes/footer.php'; ?>
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../js/patientdashboard.js"></script>
</body>
</html>