<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

// Assumes the same session pattern as the rest of the app:
// patient pages check $_SESSION['role'] === 'patient'; this page
// is for the clinic side, so it checks $_SESSION['role'] === 'clinic'
// and treats $_SESSION['user_id'] as the clinics.id. Adjust the
// role string / session key here if your clinic login sets
// something different.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'clinic') {
    header("Location: ../login.php");
    exit;
}

$clinicId   = (int)$_SESSION['user_id'];
$clinicName = htmlspecialchars($_SESSION['user_name'] ?? 'Your Clinic');

/* ------------------------------------------------------------------ */
/*  AJAX ACTIONS (add/edit/delete treatments & price rows)             */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    header('Content-Type: application/json');

    function jsonOut($success, $message = '', $data = null) {
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data
        ]);
        exit;
    }

    try {
        $db = getDB();
        $action = $_POST['action'];

        switch ($action) {

            case 'add_treatment': {
                $name = trim($_POST['service_name'] ?? '');

                if ($name === '') {
                    jsonOut(false, 'Please enter a treatment name.');
                }

                $duration = null;
                if (isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '') {
                    $duration = (int)$_POST['duration_minutes'];
                }

                $stmt = $db->prepare("
                    INSERT INTO clinic_services (clinic_id, service_name, duration_minutes)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$clinicId, $name, $duration]);

                jsonOut(true, 'Treatment added.', [
                    'id' => (int)$db->lastInsertId(),
                    'service_name' => $name,
                    'duration_minutes' => $duration
                ]);
                break;
            }

            case 'rename_treatment': {
                $id   = (int)($_POST['id'] ?? 0);
                $name = trim($_POST['service_name'] ?? '');

                if ($name === '') {
                    jsonOut(false, 'Please enter a treatment name.');
                }

                $duration = null;
                if (isset($_POST['duration_minutes']) && $_POST['duration_minutes'] !== '') {
                    $duration = (int)$_POST['duration_minutes'];
                }

                $stmt = $db->prepare("
                    UPDATE clinic_services
                    SET service_name = ?, duration_minutes = ?
                    WHERE id = ? AND clinic_id = ?
                ");
                $stmt->execute([$name, $duration, $id, $clinicId]);

                jsonOut(true, 'Treatment updated.');
                break;
            }

            case 'delete_treatment': {
                $id = (int)($_POST['id'] ?? 0);

                // clinic_service_prices rows are removed automatically via
                // ON DELETE CASCADE (see database_migration_treatment_prices_and_reviews.sql)
                $stmt = $db->prepare("
                    DELETE FROM clinic_services
                    WHERE id = ? AND clinic_id = ?
                ");
                $stmt->execute([$id, $clinicId]);

                jsonOut(true, 'Treatment removed.');
                break;
            }

            case 'add_price': {
                $serviceId = (int)($_POST['clinic_service_id'] ?? 0);

                $own = $db->prepare("
                    SELECT id FROM clinic_services
                    WHERE id = ? AND clinic_id = ?
                ");
                $own->execute([$serviceId, $clinicId]);

                if (!$own->fetch()) {
                    jsonOut(false, 'That treatment could not be found.');
                }

                [$variant, $type, $min, $max, $unit, $err] = parsePriceInput($_POST);

                if ($err) {
                    jsonOut(false, $err);
                }

                $sortStmt = $db->prepare("
                    SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_order
                    FROM clinic_service_prices
                    WHERE clinic_service_id = ?
                ");
                $sortStmt->execute([$serviceId]);
                $sortOrder = (int)$sortStmt->fetch(PDO::FETCH_ASSOC)['next_order'];

                $stmt = $db->prepare("
                    INSERT INTO clinic_service_prices
                        (clinic_service_id, variant_name, price_type, price_min, price_max, price_unit, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$serviceId, $variant, $type, $min, $max, $unit, $sortOrder]);

                jsonOut(true, 'Price added.', ['id' => (int)$db->lastInsertId()]);
                break;
            }

            case 'update_price': {
                $id = (int)($_POST['id'] ?? 0);

                $own = $db->prepare("
                    SELECT csp.id
                    FROM clinic_service_prices csp
                    INNER JOIN clinic_services cs ON cs.id = csp.clinic_service_id
                    WHERE csp.id = ? AND cs.clinic_id = ?
                ");
                $own->execute([$id, $clinicId]);

                if (!$own->fetch()) {
                    jsonOut(false, 'That price entry could not be found.');
                }

                [$variant, $type, $min, $max, $unit, $err] = parsePriceInput($_POST);

                if ($err) {
                    jsonOut(false, $err);
                }

                $stmt = $db->prepare("
                    UPDATE clinic_service_prices
                    SET variant_name = ?, price_type = ?, price_min = ?, price_max = ?, price_unit = ?
                    WHERE id = ?
                ");
                $stmt->execute([$variant, $type, $min, $max, $unit, $id]);

                jsonOut(true, 'Price updated.');
                break;
            }

            case 'delete_price': {
                $id = (int)($_POST['id'] ?? 0);

                $stmt = $db->prepare("
                    DELETE csp FROM clinic_service_prices csp
                    INNER JOIN clinic_services cs ON cs.id = csp.clinic_service_id
                    WHERE csp.id = ? AND cs.clinic_id = ?
                ");
                $stmt->execute([$id, $clinicId]);

                jsonOut(true, 'Price removed.');
                break;
            }

            default:
                jsonOut(false, 'Unknown action.');
        }

    } catch (Exception $e) {
        error_log('clinictreatments action error: ' . $e->getMessage());
        jsonOut(false, 'Something went wrong. Please try again.');
    }
}

/**
 * Shared validation for add_price / update_price.
 * Returns [variant, type, min, max, unit, errorMessageOrNull]
 */
function parsePriceInput(array $post): array {

    $variant = trim($post['variant_name'] ?? '');
    $variant = $variant === '' ? null : $variant;

    $type = ($post['price_type'] ?? 'fixed') === 'range' ? 'range' : 'fixed';

    $min = isset($post['price_min']) && $post['price_min'] !== ''
        ? (float)$post['price_min']
        : null;

    $max = null;
    if ($type === 'range' && isset($post['price_max']) && $post['price_max'] !== '') {
        $max = (float)$post['price_max'];
    }

    $unit = trim($post['price_unit'] ?? '');
    $unit = $unit === '' ? null : $unit;

    if ($min === null || $min <= 0) {
        return [null, null, null, null, null, 'Please enter a valid price.'];
    }

    if ($type === 'range' && ($max === null || $max <= $min)) {
        return [null, null, null, null, null, 'The higher price must be more than the lower price.'];
    }

    return [$variant, $type, $min, $max, $unit, null];
}

/* ------------------------------------------------------------------ */
/*  PAGE LOAD — fetch this clinic's treatments + price rows            */
/* ------------------------------------------------------------------ */
$treatments = [];

try {
    $db = getDB();

    $stmt = $db->prepare("
        SELECT id, service_name, duration_minutes
        FROM clinic_services
        WHERE clinic_id = ?
        ORDER BY service_name
    ");
    $stmt->execute([$clinicId]);
    $treatments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $priceStmt = $db->prepare("
        SELECT csp.id, csp.clinic_service_id, csp.variant_name, csp.price_type,
               csp.price_min, csp.price_max, csp.price_unit
        FROM clinic_service_prices csp
        INNER JOIN clinic_services cs ON cs.id = csp.clinic_service_id
        WHERE cs.clinic_id = ?
        ORDER BY csp.clinic_service_id, csp.sort_order, csp.id
    ");
    $priceStmt->execute([$clinicId]);

    $pricesByService = [];
    foreach ($priceStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $pricesByService[(int)$p['clinic_service_id']][] = [
            'id'      => (int)$p['id'],
            'variant' => $p['variant_name'],
            'type'    => $p['price_type'],
            'min'     => $p['price_min'] !== null ? (float)$p['price_min'] : null,
            'max'     => $p['price_max'] !== null ? (float)$p['price_max'] : null,
            'unit'    => $p['price_unit']
        ];
    }

    foreach ($treatments as &$t) {
        $t['id'] = (int)$t['id'];
        $t['prices'] = $pricesByService[$t['id']] ?? [];
    }
    unset($t);

} catch (Exception $e) {
    error_log('clinictreatments load error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Treatment & Price — <?php echo $clinicName; ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/clinicdashboard.css">
<style>
:root{
  --teal:#0a8f83;
  --teal-dark:#087067;
  --teal-lighter:#eafaf7;
  --pink:#f4c9d6;
  --pink-dark:#c96f8a;
  --text:#183b5a;
  --text2:#3c5164;
  --text3:#718096;
  --border:#e3ebeb;
  --bg:#f6f9f9;
  --radius:14px;
}
*{box-sizing:border-box}
body{margin:0;font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text)}
.page-wrap{max-width:960px;margin:0 auto;padding:32px 20px 80px}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px}
.page-title{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:var(--text)}
.page-sub{color:var(--text3);font-size:13.5px;margin-top:4px}
.btn{border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;padding:11px 18px;display:inline-flex;align-items:center;gap:6px}
.btn-teal{background:var(--teal);color:#fff}
.btn-teal:hover{background:var(--teal-dark)}
.btn-outline{background:#fff;border:1px solid var(--border);color:var(--text)}
.btn-outline:hover{border-color:var(--teal)}
.btn-ghost{background:none;color:var(--text3);padding:6px 8px}
.btn-ghost:hover{color:var(--text)}
.btn-danger{background:none;color:#c0392b;padding:6px 8px}
.btn-danger:hover{text-decoration:underline}
.btn-sm{padding:7px 12px;font-size:12.5px;border-radius:8px}

.empty-state{background:#fff;border:1px dashed var(--border);border-radius:var(--radius);padding:60px 20px;text-align:center;color:var(--text3)}
.empty-state strong{display:block;color:var(--text);font-size:16px;margin-bottom:6px;font-family:'Playfair Display',serif}

.treatment-card{background:#fff;border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px;overflow:hidden}
.treatment-card-header{display:flex;align-items:center;justify-content:space-between;padding:16px 18px;background:linear-gradient(0deg,#fff,#fff),var(--pink);background:#fdf1f4;border-bottom:1px solid var(--border)}
.treatment-name-wrap{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.treatment-name{font-weight:700;font-size:15.5px;color:var(--text)}
.treatment-duration{font-size:11.5px;color:var(--pink-dark);background:#fff;border:1px solid var(--pink);padding:2px 8px;border-radius:20px}
.treatment-actions{display:flex;gap:4px}

.price-table{width:100%;border-collapse:collapse}
.price-table th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--text3);padding:10px 18px;border-bottom:1px solid var(--border)}
.price-table td{padding:10px 18px;font-size:13.5px;border-bottom:1px solid #f2f5f5;vertical-align:middle}
.price-table tr:last-child td{border-bottom:none}
.price-variant{color:var(--text2)}
.price-variant.standard{color:var(--text3);font-style:italic}
.price-value{font-weight:600;color:var(--teal)}
.price-actions{text-align:right;white-space:nowrap}

.no-prices-row td{color:var(--text3);font-style:italic;font-size:13px;padding:16px 18px}

.add-price-row{padding:12px 18px;border-top:1px dashed var(--border)}
.add-price-link{background:none;border:none;color:var(--teal);font-weight:600;font-size:13px;cursor:pointer;padding:0}
.add-price-link:hover{text-decoration:underline}

/* inline price form */
.price-form{display:none;padding:14px 18px;background:var(--teal-lighter);border-top:1px solid var(--border)}
.price-form.open{display:block}
.price-form-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:10px;align-items:end}
.price-form .form-group{display:flex;flex-direction:column;gap:4px}
.price-form label{font-size:11px;color:var(--text3);font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.price-form input,.price-form select{padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;font-family:inherit;background:#fff}
.price-form input:focus,.price-form select:focus{outline:none;border-color:var(--teal)}
.price-type-toggle{display:flex;border:1px solid var(--border);border-radius:8px;overflow:hidden}
.price-type-toggle button{flex:1;border:none;background:#fff;padding:8px 0;font-size:12.5px;font-weight:600;color:var(--text3);cursor:pointer}
.price-type-toggle button.active{background:var(--teal);color:#fff}
.price-form-actions{display:flex;gap:8px;margin-top:12px;justify-content:flex-end}
@media(max-width:640px){.price-form-grid{grid-template-columns:1fr 1fr}}

/* new treatment modal */
.modal-overlay{position:fixed;inset:0;background:rgba(15,32,42,.55);display:none;align-items:center;justify-content:center;z-index:1000;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:16px;max-width:420px;width:100%;overflow:hidden}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border)}
.modal-title{font-family:'Playfair Display',serif;font-size:18px;font-weight:600}
.modal-close{background:none;border:none;font-size:22px;cursor:pointer;color:var(--text3)}
.modal-body{padding:20px 22px}
.form-group{margin-bottom:14px;display:flex;flex-direction:column;gap:5px}
.form-group label{font-size:12.5px;font-weight:600;color:var(--text2)}
.form-group input{padding:10px 12px;border:1px solid var(--border);border-radius:9px;font-size:14px;font-family:inherit}
.form-group input:focus{outline:none;border-color:var(--teal)}
.modal-actions{display:flex;gap:10px;margin-top:6px}
.modal-actions .btn{flex:1;justify-content:center}

.toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--text);color:#fff;padding:12px 20px;border-radius:10px;font-size:13.5px;opacity:0;pointer-events:none;transition:.2s ease;z-index:2000}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast.error{background:#c0392b}
</style>
</head>
<body>

<?php
$currentPage='prices';
$pageHeading='Treatment & Price';
?>

<div class="layout">

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <?php include 'includes/header.php'; ?>

        <div class="page-content">

            <div class="page-wrap">

                <div class="page-header">
                    <div>
                        <div class="page-title">Treatment & Price List</div>
                        <div class="page-sub">
                            <?php echo $clinicName; ?> — this list appears exactly as shown to patients on the Treatment &amp; Price screen.
                        </div>
                    </div>

                    <button class="btn btn-teal" onclick="openTreatmentModal()">
                        + Add Treatment
                    </button>
                </div>

                <div id="treatmentsList"></div>

            </div>

        </div>

    </div>

</div>

<!-- ADD / EDIT TREATMENT MODAL -->
<div class="modal-overlay" id="treatmentModal" onclick="if(event.target===this)closeTreatmentModal()">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="treatmentModalTitle">Add Treatment</div>
      <button class="modal-close" onclick="closeTreatmentModal()">×</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label>Treatment Name</label>
        <input type="text" id="treatmentNameInput" placeholder="e.g. Scaling + Polishing, Whitening, Crown…">
      </div>
      <div class="form-group">
        <label>Typical Duration (minutes) — optional</label>
        <input type="number" id="treatmentDurationInput" min="0" placeholder="e.g. 30">
      </div>
      <div class="modal-actions">
        <button class="btn btn-outline" onclick="closeTreatmentModal()">Cancel</button>
        <button class="btn btn-teal" id="treatmentSaveBtn" onclick="saveTreatment()">Save</button>
      </div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
let TREATMENTS = <?php echo json_encode($treatments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
let editingTreatmentId = null;
let openPriceForm = null; // { serviceId, priceId|null }

const UNIT_SUGGESTIONS = ['per tooth','per session','per cycle','per arch','per visit','per unit'];

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function formatPriceDisplay(p) {
  let out = p.type === 'range' && p.max != null
    ? `RM ${Number(p.min).toLocaleString()} – ${Number(p.max).toLocaleString()}`
    : `RM ${Number(p.min).toLocaleString()}`;
  if (p.unit) out += ` ${p.unit}`;
  return out;
}

function render() {
  const listEl = document.getElementById('treatmentsList');

  if (!TREATMENTS.length) {
    listEl.innerHTML = `
      <div class="empty-state">
        <strong>No treatments added yet</strong>
        Add your first treatment (e.g. "Scaling + Polishing" or "Whitening") and set its price —
        it will immediately show up on the patient's Treatment &amp; Price screen for your clinic.
      </div>
    `;
    return;
  }

  listEl.innerHTML = TREATMENTS.map(t => `
    <div class="treatment-card">
      <div class="treatment-card-header">
        <div class="treatment-name-wrap">
          <span class="treatment-name">${escapeHtml(t.service_name)}</span>
          ${t.duration_minutes ? `<span class="treatment-duration">${t.duration_minutes} min</span>` : ''}
        </div>
        <div class="treatment-actions">
          <button class="btn btn-ghost btn-sm" onclick="openTreatmentModal(${t.id})">Edit</button>
          <button class="btn btn-danger btn-sm" onclick="deleteTreatment(${t.id}, '${escapeHtml(t.service_name).replace(/'/g,"\\'")}')">Delete</button>
        </div>
      </div>

      ${t.prices.length ? `
        <table class="price-table">
          <thead>
            <tr><th>Option</th><th>Price</th><th></th></tr>
          </thead>
          <tbody>
            ${t.prices.map(p => `
              <tr>
                <td class="${p.variant ? 'price-variant' : 'price-variant standard'}">${p.variant ? escapeHtml(p.variant) : 'Standard'}</td>
                <td class="price-value">${formatPriceDisplay(p)}</td>
                <td class="price-actions">
                  <button class="btn btn-ghost btn-sm" onclick="openPriceEditForm(${t.id}, ${p.id})">Edit</button>
                  <button class="btn btn-danger btn-sm" onclick="deletePrice(${p.id})">Delete</button>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      ` : `
        <table class="price-table"><tbody>
          <tr class="no-prices-row"><td colspan="3">No price set yet for this treatment — patients will see "not provided" until you add one.</td></tr>
        </tbody></table>
      `}

      <div class="add-price-row">
        <button class="add-price-link" onclick="openPriceAddForm(${t.id})">+ Add price option (e.g. a variant like "2 Cycle" or just a single price)</button>
      </div>

      <div class="price-form" id="priceForm-${t.id}">
        <div class="price-form-grid">
          <div class="form-group">
            <label>Option name (optional)</label>
            <input type="text" id="pf-variant-${t.id}" placeholder='e.g. "1 Cycle" — leave blank for a single price'>
          </div>
          <div class="form-group">
            <label>Type</label>
            <div class="price-type-toggle">
              <button type="button" id="pf-type-fixed-${t.id}" class="active" onclick="setPriceType(${t.id},'fixed')">Fixed</button>
              <button type="button" id="pf-type-range-${t.id}" onclick="setPriceType(${t.id},'range')">Range</button>
            </div>
          </div>
          <div class="form-group">
            <label id="pf-min-label-${t.id}">Price (RM)</label>
            <input type="number" id="pf-min-${t.id}" min="0" step="0.01" placeholder="150">
          </div>
          <div class="form-group" id="pf-max-group-${t.id}" style="display:none">
            <label>Up to (RM)</label>
            <input type="number" id="pf-max-${t.id}" min="0" step="0.01" placeholder="200">
          </div>
        </div>
        <div class="form-group" style="margin-top:10px;max-width:240px">
          <label>Unit (optional)</label>
          <input type="text" id="pf-unit-${t.id}" list="unit-suggestions" placeholder="e.g. per tooth">
        </div>
        <div class="price-form-actions">
          <button class="btn btn-outline btn-sm" onclick="closePriceForm(${t.id})">Cancel</button>
          <button class="btn btn-teal btn-sm" onclick="submitPriceForm(${t.id})">Save Price</button>
        </div>
      </div>
    </div>
  `).join('');
}

document.body.insertAdjacentHTML('beforeend', `
  <datalist id="unit-suggestions">
    ${UNIT_SUGGESTIONS.map(u => `<option value="${u}">`).join('')}
  </datalist>
`);

// ── TREATMENT ADD/EDIT MODAL ──────────────────────────────────────────
function openTreatmentModal(id) {
  editingTreatmentId = id || null;
  const t = id ? TREATMENTS.find(x => x.id === id) : null;

  document.getElementById('treatmentModalTitle').textContent = t ? 'Edit Treatment' : 'Add Treatment';
  document.getElementById('treatmentNameInput').value = t ? t.service_name : '';
  document.getElementById('treatmentDurationInput').value = t && t.duration_minutes ? t.duration_minutes : '';
  document.getElementById('treatmentModal').classList.add('open');
}

function closeTreatmentModal() {
  document.getElementById('treatmentModal').classList.remove('open');
}

async function saveTreatment() {
  const name = document.getElementById('treatmentNameInput').value.trim();
  const duration = document.getElementById('treatmentDurationInput').value;

  if (!name) {
    showToast('Please enter a treatment name.', true);
    return;
  }

  const btn = document.getElementById('treatmentSaveBtn');
  btn.disabled = true;

  const body = new URLSearchParams({
    action: editingTreatmentId ? 'rename_treatment' : 'add_treatment',
    service_name: name,
    duration_minutes: duration
  });
  if (editingTreatmentId) body.append('id', editingTreatmentId);

  try {
    const res = await fetch(window.location.pathname, { method: 'POST', body });
    const json = await res.json();

    if (!json.success) {
      showToast(json.message || 'Could not save treatment.', true);
      return;
    }

    if (editingTreatmentId) {
      const t = TREATMENTS.find(x => x.id === editingTreatmentId);
      t.service_name = name;
      t.duration_minutes = duration ? Number(duration) : null;
    } else {
      TREATMENTS.push({
        id: json.data.id,
        service_name: name,
        duration_minutes: duration ? Number(duration) : null,
        prices: []
      });
    }

    render();
    closeTreatmentModal();
    showToast('Treatment saved.');

  } catch (e) {
    showToast('Network error — please try again.', true);
  } finally {
    btn.disabled = false;
  }
}

async function deleteTreatment(id, name) {
  if (!confirm(`Remove "${name}" and all its prices? This can't be undone.`)) return;

  const body = new URLSearchParams({ action: 'delete_treatment', id });

  try {
    const res = await fetch(window.location.pathname, { method: 'POST', body });
    const json = await res.json();

    if (!json.success) {
      showToast(json.message || 'Could not remove treatment.', true);
      return;
    }

    TREATMENTS = TREATMENTS.filter(t => t.id !== id);
    render();
    showToast('Treatment removed.');

  } catch (e) {
    showToast('Network error — please try again.', true);
  }
}

// ── PRICE OPTION FORM (add / edit) ────────────────────────────────────
function closeAnyOpenPriceForm() {
  if (openPriceForm) {
    const el = document.getElementById(`priceForm-${openPriceForm.serviceId}`);
    if (el) el.classList.remove('open');
  }
  openPriceForm = null;
}

function openPriceAddForm(serviceId) {
  const wasOpenForSame = openPriceForm && openPriceForm.serviceId === serviceId && !openPriceForm.priceId;
  closeAnyOpenPriceForm();
  if (wasOpenForSame) return;

  openPriceForm = { serviceId, priceId: null };
  resetPriceForm(serviceId);
  document.getElementById(`priceForm-${serviceId}`).classList.add('open');
}

function openPriceEditForm(serviceId, priceId) {
  closeAnyOpenPriceForm();
  openPriceForm = { serviceId, priceId };

  const t = TREATMENTS.find(x => x.id === serviceId);
  const p = t.prices.find(x => x.id === priceId);

  document.getElementById(`pf-variant-${serviceId}`).value = p.variant || '';
  document.getElementById(`pf-min-${serviceId}`).value = p.min ?? '';
  document.getElementById(`pf-max-${serviceId}`).value = p.max ?? '';
  document.getElementById(`pf-unit-${serviceId}`).value = p.unit || '';
  setPriceType(serviceId, p.type === 'range' ? 'range' : 'fixed');

  document.getElementById(`priceForm-${serviceId}`).classList.add('open');
}

function resetPriceForm(serviceId) {
  document.getElementById(`pf-variant-${serviceId}`).value = '';
  document.getElementById(`pf-min-${serviceId}`).value = '';
  document.getElementById(`pf-max-${serviceId}`).value = '';
  document.getElementById(`pf-unit-${serviceId}`).value = '';
  setPriceType(serviceId, 'fixed');
}

function closePriceForm(serviceId) {
  closeAnyOpenPriceForm();
}

function setPriceType(serviceId, type) {
  document.getElementById(`pf-type-fixed-${serviceId}`).classList.toggle('active', type === 'fixed');
  document.getElementById(`pf-type-range-${serviceId}`).classList.toggle('active', type === 'range');
  document.getElementById(`pf-max-group-${serviceId}`).style.display = type === 'range' ? 'flex' : 'none';
  document.getElementById(`pf-min-label-${serviceId}`).textContent = type === 'range' ? 'From (RM)' : 'Price (RM)';
  document.getElementById(`priceForm-${serviceId}`).dataset.type = type;
}

async function submitPriceForm(serviceId) {
  const type = document.getElementById(`priceForm-${serviceId}`).dataset.type || 'fixed';
  const variant = document.getElementById(`pf-variant-${serviceId}`).value.trim();
  const min = document.getElementById(`pf-min-${serviceId}`).value;
  const max = document.getElementById(`pf-max-${serviceId}`).value;
  const unit = document.getElementById(`pf-unit-${serviceId}`).value.trim();

  if (!min || Number(min) <= 0) {
    showToast('Please enter a valid price.', true);
    return;
  }
  if (type === 'range' && (!max || Number(max) <= Number(min))) {
    showToast('The higher price must be more than the lower price.', true);
    return;
  }

  const isEdit = openPriceForm && openPriceForm.priceId;

  const body = new URLSearchParams({
    action: isEdit ? 'update_price' : 'add_price',
    variant_name: variant,
    price_type: type,
    price_min: min,
    price_max: type === 'range' ? max : '',
    price_unit: unit
  });

  if (isEdit) {
    body.append('id', openPriceForm.priceId);
  } else {
    body.append('clinic_service_id', serviceId);
  }

  try {
    const res = await fetch(window.location.pathname, { method: 'POST', body });
    const json = await res.json();

    if (!json.success) {
      showToast(json.message || 'Could not save price.', true);
      return;
    }

    const t = TREATMENTS.find(x => x.id === serviceId);
    const priceObj = {
      id: isEdit ? openPriceForm.priceId : json.data.id,
      variant: variant || null,
      type,
      min: Number(min),
      max: type === 'range' ? Number(max) : null,
      unit: unit || null
    };

    if (isEdit) {
      const idx = t.prices.findIndex(x => x.id === priceObj.id);
      t.prices[idx] = priceObj;
    } else {
      t.prices.push(priceObj);
    }

    closeAnyOpenPriceForm();
    render();
    showToast('Price saved.');

  } catch (e) {
    showToast('Network error — please try again.', true);
  }
}

async function deletePrice(priceId) {
  if (!confirm('Remove this price option?')) return;

  const body = new URLSearchParams({ action: 'delete_price', id: priceId });

  try {
    const res = await fetch(window.location.pathname, { method: 'POST', body });
    const json = await res.json();

    if (!json.success) {
      showToast(json.message || 'Could not remove price.', true);
      return;
    }

    TREATMENTS.forEach(t => {
      t.prices = t.prices.filter(p => p.id !== priceId);
    });

    render();
    showToast('Price removed.');

  } catch (e) {
    showToast('Network error — please try again.', true);
  }
}

// ── TOAST ──────────────────────────────────────────────────────────────
let toastTimer = null;
function showToast(msg, isError) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.classList.toggle('error', !!isError);
  el.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 2600);
}

render();
</script>

<?php include 'includes/footer.php'; ?>

</div>

</body>
</html>