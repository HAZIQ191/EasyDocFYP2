<?php
require_once __DIR__ . '/../config/db.php';

startSecureSession();

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$db = getDB();

// Handle Clinic Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $clinicId = (int)($_POST['clinic_id'] ?? 0);

    if ($clinicId > 0) {
        try {
            $db->beginTransaction();

            // Fetch clinic name for feedback message
            $nameStmt = $db->prepare("SELECT name FROM clinics WHERE id = ?");
            $nameStmt->execute([$clinicId]);
            $clinicRow = $nameStmt->fetch(PDO::FETCH_ASSOC);
            $deletedName = $clinicRow ? $clinicRow['name'] : 'Clinic #' . $clinicId;

            // 1. Delete appointment_services for appointments of this clinic
            $db->prepare("
                DELETE aps FROM appointment_services aps
                INNER JOIN appointments a ON aps.appointment_id = a.id
                WHERE a.clinic_id = ?
            ")->execute([$clinicId]);

            // 2. Delete appointments belonging to this clinic
            $db->prepare("DELETE FROM appointments WHERE clinic_id = ?")->execute([$clinicId]);

            // 3. Delete doctor_leaves for this clinic
            $db->prepare("DELETE FROM doctor_leaves WHERE clinic_id = ?")->execute([$clinicId]);

            // 4. Delete the clinic itself (foreign keys cascade to doctors, clinic_images, clinic_notifications, clinic_reviews, clinic_services, etc.)
            $db->prepare("DELETE FROM clinics WHERE id = ?")->execute([$clinicId]);

            $db->commit();
            $_SESSION['flash_success'] = 'Clinic "' . htmlspecialchars($deletedName) . '" and all associated records have been successfully deleted.';
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Failed to delete clinic: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to delete clinic: ' . $e->getMessage();
        }
    }
    header("Location: manageclinics.php");
    exit;
}

// Handle Status Toggle (Activate / Deactivate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $clinicId = (int)($_POST['clinic_id'] ?? 0);
    $newStatus = (int)($_POST['new_status'] ?? 1);

    if ($clinicId > 0) {
        try {
            $stmt = $db->prepare("UPDATE clinics SET is_active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $clinicId]);
            $_SESSION['flash_success'] = 'Clinic status successfully ' . ($newStatus ? 'activated' : 'deactivated') . '.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to update status: ' . $e->getMessage();
        }
    }
    header("Location: manageclinics.php");
    exit;
}

// Filters & Search
$statusFilter = $_GET['status'] ?? 'all';
$stateFilter = trim($_GET['state'] ?? '');
$searchQuery = trim($_GET['search'] ?? '');

$whereClauses = [];
$params = [];

if ($statusFilter === 'active') {
    $whereClauses[] = "COALESCE(c.is_active, 1) = 1";
} elseif ($statusFilter === 'inactive') {
    $whereClauses[] = "COALESCE(c.is_active, 1) = 0";
}

if ($stateFilter !== '') {
    $whereClauses[] = "c.state = ?";
    $params[] = $stateFilter;
}

if ($searchQuery !== '') {
    $whereClauses[] = "(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.city LIKE ? OR c.state LIKE ? OR c.specialty LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
}

$whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Fetch Clinics with doctor and appointment counts
$stmt = $db->prepare("
    SELECT
        c.id,
        c.name,
        c.email,
        c.phone,
        c.address,
        c.city,
        c.state,
        c.specialty,
        c.image,
        COALESCE(c.is_active, 1) AS is_active,
        c.operating_hours,
        c.moh_attachment,
        c.created_at,
        (SELECT COUNT(*) FROM doctors d WHERE d.clinic_id = c.id) AS doctor_count,
        (SELECT COUNT(*) FROM appointments a WHERE a.clinic_id = c.id) AS appointment_count
    FROM clinics c
    $whereSql
    ORDER BY c.created_at DESC
");

$stmt->execute($params);
$clinics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Overall Statistics
$totalClinics = 0;
$activeCount = 0;
$inactiveCount = 0;
$totalDoctors = 0;

try {
    $totalClinics = (int)$db->query("SELECT COUNT(*) FROM clinics")->fetchColumn();
    $activeCount = (int)$db->query("SELECT COUNT(*) FROM clinics WHERE COALESCE(is_active, 1) = 1")->fetchColumn();
    $inactiveCount = (int)$db->query("SELECT COUNT(*) FROM clinics WHERE COALESCE(is_active, 1) = 0")->fetchColumn();
    $totalDoctors = (int)$db->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
} catch (Exception $e) {
    // Ignore error
}

// Fetch distinct states for filter
$states = [];
try {
    $stateStmt = $db->query("SELECT DISTINCT state FROM clinics WHERE state IS NOT NULL AND state != '' ORDER BY state");
    $states = $stateStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Ignore error
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
$currentPage = 'clinics';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Clinics - EasyDoc Admin</title>
<link rel="stylesheet" href="css/adminstyle.css">
<style>
    .table-wrapper {
        overflow-x: auto;
    }
    .table-wrapper table {
        width: 100%;
    }
    .table-wrapper th,
    .table-wrapper td {
        padding: 12px 10px;
    }
    .clinic-info-specialty {
        max-width: 170px;
    }
    .contact-email {
        display: block;
        max-width: 210px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #0A7B6C;
        text-decoration: none;
        font-weight: 500;
    }
    .contact-email:hover {
        text-decoration: underline;
    }
    .contact-phone {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 3px;
        white-space: nowrap;
    }
    .table-wrapper td:nth-child(4),
    .table-wrapper td:nth-child(6),
    .table-wrapper td:nth-child(7) {
        white-space: nowrap;
    }
    .action-group {
        flex-wrap: nowrap;
        gap: 6px;
    }
    .action-btn {
        padding: 7px 10px;
        font-size: 12.5px;
    }
</style>
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container">

    <div class="welcome-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div>
            <h2>Clinic Management</h2>
            <p>View registered clinics, review clinic details, or manage active clinic status.</p>
        </div>
        <a href="admindashboard.php" class="btn-reset" style="padding:10px 18px;">
            &larr; Back to Dashboard
        </a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success">
            <span>&#10003;</span>
            <div><?php echo $flashSuccess; ?></div>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-error">
            <span>&#9888;</span>
            <div><?php echo $flashError; ?></div>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-title">Total Registered Clinics</div>
            <div class="stat-value"><?php echo $totalClinics; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Active Clinics</div>
            <div class="stat-value" style="color:#16A34A;"><?php echo $activeCount; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Deactivated Clinics</div>
            <div class="stat-value" style="color:#DC2626;"><?php echo $inactiveCount; ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-title">Total Associated Doctors</div>
            <div class="stat-value" style="color:#D97706;"><?php echo $totalDoctors; ?></div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="top-actions">
        <form method="GET" class="filter-form">
            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search clinic name, email, phone, city, specialty..."
                value="<?php echo htmlspecialchars($searchQuery); ?>"
            >

            <select name="status" class="filter-select">
                <option value="all" <?php if($statusFilter==='all') echo 'selected'; ?>>All Status</option>
                <option value="active" <?php if($statusFilter==='active') echo 'selected'; ?>>Active</option>
                <option value="inactive" <?php if($statusFilter==='inactive') echo 'selected'; ?>>Inactive</option>
            </select>

            <select name="state" class="filter-select">
                <option value="">All States</option>
                <?php foreach($states as $st): ?>
                    <option value="<?php echo htmlspecialchars($st); ?>" <?php if($stateFilter===$st) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($st); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">
                Filter
            </button>

            <?php if($searchQuery !== '' || $statusFilter !== 'all' || $stateFilter !== ''): ?>
                <a href="manageclinics.php" class="btn-reset">
                    Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Clinics Table -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>CLINIC</th>
                    <th>CONTACT</th>
                    <th>LOCATION</th>
                    <th>HOURS</th>
                    <th>DOCTORS</th>
                    <th>STATUS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>

            <tbody>
            <?php if(count($clinics) > 0): ?>
                <?php foreach($clinics as $c): ?>
                    <tr>
                        <td>
                            <div class="clinic-cell">
                                <div class="clinic-thumb">
                                    <?php if(!empty($c['image'])): ?>
                                        <img src="../uploads/clinics/<?php echo htmlspecialchars($c['image']); ?>" alt="Logo" onerror="this.parentElement.innerHTML='&#127973;';">
                                    <?php else: ?>
                                        &#127973;
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="clinic-info-name">
                                        <?php echo htmlspecialchars($c['name']); ?>
                                    </div>
                                    <div class="clinic-info-specialty" title="<?php echo htmlspecialchars($c['specialty'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($c['specialty'] ?? 'General Dentistry'); ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <a href="mailto:<?php echo htmlspecialchars($c['email']); ?>" class="contact-email" title="<?php echo htmlspecialchars($c['email']); ?>">
                                <?php echo htmlspecialchars($c['email']); ?>
                            </a>
                            <div class="contact-phone">
                                <?php echo htmlspecialchars($c['phone'] ?: 'N/A'); ?>
                            </div>
                        </td>

                        <td>
                            <div style="font-weight:600; color:#111827;">
                                <?php echo htmlspecialchars($c['city'] ?: '-'); ?>, <?php echo htmlspecialchars($c['state'] ?: '-'); ?>
                            </div>
                            <div style="font-size:12px; color:#64748b; max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo htmlspecialchars($c['address'] ?? ''); ?>">
                                <?php echo htmlspecialchars($c['address'] ?: 'No address specified'); ?>
                            </div>
                        </td>

                        <td>
                            <span style="font-size:13px; color:#334155;">
                                <?php echo htmlspecialchars($c['operating_hours'] ?: 'Not set'); ?>
                            </span>
                        </td>

                        <td>
                            <span class="badge-count">
                                &#128104;&#8205;&#9877;&#65039; <?php echo (int)$c['doctor_count']; ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($c['is_active']): ?>
                                <span class="badge badge-active">ACTIVE</span>
                            <?php else: ?>
                                <span class="badge badge-inactive">INACTIVE</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="action-group">
                                <!-- View Details Modal Trigger -->
                                <button
                                    type="button"
                                    class="action-btn btn-view"
                                    onclick='openClinicModal(<?php echo json_encode($c, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'
                                    title="View full clinic information"
                                >
                                    &#128065; View
                                </button>

                                <!-- Toggle Status with Double Confirmation -->
                                <?php if ($c['is_active']): ?>
                                    <button
                                        type="button"
                                        class="action-btn btn-toggle"
                                        onclick='requestDoubleConfirm("disable", <?php echo $c['id']; ?>, <?php echo json_encode($c['name']); ?>, 0)'
                                        title="Disable / Deactivate this clinic"
                                    >
                                        &#9208; Disable
                                    </button>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="action-btn btn-toggle"
                                        onclick='requestDoubleConfirm("enable", <?php echo $c['id']; ?>, <?php echo json_encode($c['name']); ?>, 1)'
                                        title="Enable / Activate this clinic"
                                    >
                                        &#9654; Enable
                                    </button>
                                <?php endif; ?>

                                <!-- Delete Clinic with Double Confirmation -->
                                <button
                                    type="button"
                                    class="action-btn btn-delete"
                                    onclick='requestDoubleConfirm("delete", <?php echo $c['id']; ?>, <?php echo json_encode($c['name']); ?>)'
                                    title="Permanently delete this clinic"
                                >
                                    &#128465; Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            No clinics found matching your criteria.
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- HIDDEN FORM FOR DOUBLE CONFIRMED ACTIONS -->
<form id="confirmedActionForm" method="POST" style="display:none;">
    <input type="hidden" name="action" id="confirmedAction" value="">
    <input type="hidden" name="clinic_id" id="confirmedClinicId" value="">
    <input type="hidden" name="new_status" id="confirmedNewStatus" value="">
</form>

<!-- DOUBLE CONFIRMATION MODAL -->
<div class="modal-overlay" id="doubleConfirmModal" onclick="if(event.target===this) closeDoubleConfirmModal();">
    <div class="modal-content" style="max-width:520px; border-radius:20px; overflow:hidden;">
        <div class="modal-header" id="doubleConfirmHeader" style="background:#DC2626; color:white; padding:20px 24px;">
            <h3 id="doubleConfirmTitle" style="font-size:18px; display:flex; align-items:center; gap:8px;">&#9888; Double Confirmation Required</h3>
            <button class="modal-close" onclick="closeDoubleConfirmModal()">&times;</button>
        </div>

        <div class="modal-body" style="padding:26px 24px;">
            <!-- Step Tracker Indicator -->
            <div style="display:flex; justify-content:center; align-items:center; gap:8px; margin-bottom:22px;">
                <span id="badgeStep1" style="background:#DC2626; color:white; padding:5px 14px; border-radius:20px; font-size:12px; font-weight:700;">1. First Check</span>
                <span style="color:#94a3b8; font-weight:bold;">&rarr;</span>
                <span id="badgeStep2" style="background:#f1f5f9; color:#94a3b8; padding:5px 14px; border-radius:20px; font-size:12px; font-weight:700;">2. Double Confirmation</span>
            </div>

            <!-- STEP 1 CONTAINER -->
            <div id="confirmStep1Container">
                <div style="text-align:center; padding:10px 0;">
                    <div id="step1Icon" style="font-size:48px; margin-bottom:12px;">&#9888;</div>
                    <h4 id="step1PromptTitle" style="font-size:19px; color:#0f172a; margin-bottom:10px; font-weight:700;">Confirm Action</h4>
                    <p id="step1PromptDesc" style="color:#64748b; font-size:14px; line-height:1.6; margin-bottom:14px;"></p>
                    <div id="step1ClinicCard" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px; text-align:left; font-size:13.5px; margin-top:12px;">
                        <span style="color:#64748b; font-size:11px; text-transform:uppercase; font-weight:bold; letter-spacing:0.5px; display:block; margin-bottom:4px;">Target Clinic</span>
                        <strong id="step1ClinicName" style="color:#0f172a; font-size:15px; display:block;"></strong>
                    </div>
                </div>
            </div>

            <!-- STEP 2 CONTAINER (Double Confirmation) -->
            <div id="confirmStep2Container" style="display:none;">
                <div style="text-align:center; padding:10px 0;">
                    <div id="step2Icon" style="font-size:48px; margin-bottom:12px;">&#128680;</div>
                    <h4 id="step2PromptTitle" style="font-size:19px; color:#DC2626; margin-bottom:10px; font-weight:800;">FINAL CONFIRMATION</h4>
                    <p id="step2PromptDesc" style="color:#475569; font-size:14px; line-height:1.6; margin-bottom:14px;"></p>
                    <div id="step2WarningBox" style="background:#FEF2F2; border:1.5px solid #FCA5A5; border-radius:12px; padding:14px; text-align:left; font-size:13px; color:#991B1B; margin-top:10px; line-height:1.5;">
                        <strong>&#9888; Warning:</strong> <span id="step2WarningText"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer" style="padding:16px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
            <button type="button" class="btn-reset" onclick="closeDoubleConfirmModal()">
                Cancel
            </button>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn-reset" id="btnBackToStep1" style="display:none;" onclick="backToStep1()">
                    &larr; Back
                </button>
                <button type="button" class="btn-filter" id="btnProceedStep2" style="background:#DC2626;" onclick="proceedToStep2()">
                    Proceed to Double Confirmation &rarr;
                </button>
                <button type="button" class="btn-filter" id="btnFinalExecute" style="background:#DC2626; display:none;" onclick="executeConfirmedAction()">
                    Yes, Final Confirmation
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Clinic Information Modal -->
<div class="modal-overlay" id="clinicModal" onclick="if(event.target===this) closeClinicModal();">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalClinicTitle">Clinic Details</h3>
            <button class="modal-close" onclick="closeClinicModal()">&times;</button>
        </div>

        <div class="modal-body">
            <div id="modalBannerWrap" class="modal-banner" style="display:none;">
                <img id="modalBannerImg" src="" alt="Clinic Banner">
            </div>

            <div class="modal-grid">
                <div class="modal-field">
                    <span class="modal-label">Clinic ID</span>
                    <span class="modal-value" id="modalClinicId">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Status</span>
                    <span class="modal-value" id="modalClinicStatus">-</span>
                </div>

                <div class="modal-field full">
                    <span class="modal-label">Clinic Name</span>
                    <span class="modal-value" id="modalClinicName" style="font-size:17px; font-weight:700; color:#0A7B6C;">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Email Address</span>
                    <span class="modal-value" id="modalClinicEmail">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Phone Number</span>
                    <span class="modal-value" id="modalClinicPhone">-</span>
                </div>

                <div class="modal-field full">
                    <span class="modal-label">Full Address</span>
                    <span class="modal-value" id="modalClinicAddress">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">City</span>
                    <span class="modal-value" id="modalClinicCity">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">State</span>
                    <span class="modal-value" id="modalClinicState">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Operating Hours</span>
                    <span class="modal-value" id="modalClinicHours">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Registration Date</span>
                    <span class="modal-value" id="modalClinicRegistered">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Total Doctors</span>
                    <span class="modal-value" id="modalClinicDoctors">-</span>
                </div>

                <div class="modal-field">
                    <span class="modal-label">Total Appointments</span>
                    <span class="modal-value" id="modalClinicAppointments">-</span>
                </div>

                <div class="modal-field full">
                    <span class="modal-label">Specialties Offered</span>
                    <span class="modal-value" id="modalClinicSpecialties">-</span>
                </div>

                <div class="modal-field full">
                    <span class="modal-label">MOH Document / Certificate</span>
                    <span class="modal-value" id="modalClinicMoh">-</span>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-reset" onclick="closeClinicModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
let pendingAction = {
    type: '', // 'delete', 'disable', 'enable'
    clinicId: 0,
    clinicName: '',
    newStatus: 0
};

function requestDoubleConfirm(type, clinicId, clinicName, newStatus = 0) {
    pendingAction = { type, clinicId, clinicName, newStatus };

    // Reset to step 1
    document.getElementById('confirmStep1Container').style.display = 'block';
    document.getElementById('confirmStep2Container').style.display = 'none';
    document.getElementById('btnBackToStep1').style.display = 'none';
    document.getElementById('btnProceedStep2').style.display = 'inline-flex';
    document.getElementById('btnFinalExecute').style.display = 'none';

    const header = document.getElementById('doubleConfirmHeader');
    const title = document.getElementById('doubleConfirmTitle');
    const badge1 = document.getElementById('badgeStep1');
    const badge2 = document.getElementById('badgeStep2');
    const proceedBtn = document.getElementById('btnProceedStep2');
    const finalBtn = document.getElementById('btnFinalExecute');
    const step1Name = document.getElementById('step1ClinicName');

    step1Name.textContent = clinicName;

    if (type === 'delete') {
        header.style.background = '#DC2626';
        title.innerHTML = '&#9888; Confirm Deletion (Step 1 of 2)';
        badge1.style.background = '#DC2626';
        badge1.style.color = 'white';
        badge2.style.background = '#f1f5f9';
        badge2.style.color = '#94a3b8';
        proceedBtn.style.background = '#DC2626';
        finalBtn.style.background = '#DC2626';

        document.getElementById('step1Icon').innerHTML = '&#128465;';
        document.getElementById('step1PromptTitle').textContent = 'Delete Clinic';
        document.getElementById('step1PromptDesc').innerHTML = 'Are you sure you want to delete <strong>' + escapeHtml(clinicName) + '</strong>? This will initiate the permanent deletion process.';
    } else if (type === 'disable') {
        header.style.background = '#D97706';
        title.innerHTML = '&#9888; Confirm Deactivation (Step 1 of 2)';
        badge1.style.background = '#D97706';
        badge1.style.color = 'white';
        badge2.style.background = '#f1f5f9';
        badge2.style.color = '#94a3b8';
        proceedBtn.style.background = '#D97706';
        finalBtn.style.background = '#D97706';

        document.getElementById('step1Icon').innerHTML = '&#9208;';
        document.getElementById('step1PromptTitle').textContent = 'Disable Clinic';
        document.getElementById('step1PromptDesc').innerHTML = 'Are you sure you want to disable <strong>' + escapeHtml(clinicName) + '</strong>? Patients will no longer be able to find or book appointments at this clinic.';
    } else { // enable
        header.style.background = '#0A7B6C';
        title.innerHTML = '&#9888; Confirm Activation (Step 1 of 2)';
        badge1.style.background = '#0A7B6C';
        badge1.style.color = 'white';
        badge2.style.background = '#f1f5f9';
        badge2.style.color = '#94a3b8';
        proceedBtn.style.background = '#0A7B6C';
        finalBtn.style.background = '#0A7B6C';

        document.getElementById('step1Icon').innerHTML = '&#9654;';
        document.getElementById('step1PromptTitle').textContent = 'Enable Clinic';
        document.getElementById('step1PromptDesc').innerHTML = 'Are you sure you want to activate <strong>' + escapeHtml(clinicName) + '</strong>? It will become publicly visible immediately.';
    }

    document.getElementById('doubleConfirmModal').classList.add('open');
}

function proceedToStep2() {
    document.getElementById('confirmStep1Container').style.display = 'none';
    document.getElementById('confirmStep2Container').style.display = 'block';
    document.getElementById('btnBackToStep1').style.display = 'inline-flex';
    document.getElementById('btnProceedStep2').style.display = 'none';
    document.getElementById('btnFinalExecute').style.display = 'inline-flex';

    const title = document.getElementById('doubleConfirmTitle');
    const badge1 = document.getElementById('badgeStep1');
    const badge2 = document.getElementById('badgeStep2');
    const warningText = document.getElementById('step2WarningText');

    badge1.style.background = '#f1f5f9';
    badge1.style.color = '#94a3b8';

    if (pendingAction.type === 'delete') {
        title.innerHTML = '&#128680; FINAL CONFIRMATION (Step 2 of 2)';
        badge2.style.background = '#DC2626';
        badge2.style.color = 'white';

        document.getElementById('step2Icon').innerHTML = '&#128680;';
        document.getElementById('step2PromptTitle').textContent = 'Double Confirmation: Permanent Deletion';
        document.getElementById('step2PromptDesc').innerHTML = 'This is your <strong>second and final confirmation</strong>. Deleting <strong>' + escapeHtml(pendingAction.clinicName) + '</strong> cannot be undone.';
        warningText.textContent = 'All doctors, appointments, medical records, and reviews associated with this clinic will be PERMANENTLY deleted from the database.';
        document.getElementById('btnFinalExecute').textContent = 'Yes, Permanently Delete Clinic';
    } else if (pendingAction.type === 'disable') {
        title.innerHTML = '&#128274; FINAL CONFIRMATION (Step 2 of 2)';
        badge2.style.background = '#D97706';
        badge2.style.color = 'white';

        document.getElementById('step2Icon').innerHTML = '&#128274;';
        document.getElementById('step2PromptTitle').textContent = 'Double Confirmation: Deactivate Clinic';
        document.getElementById('step2PromptDesc').innerHTML = 'Please confirm for the <strong>second time</strong>: Do you really want to set <strong>' + escapeHtml(pendingAction.clinicName) + '</strong> to INACTIVE?';
        warningText.textContent = 'Patients will no longer be able to discover this clinic or book new appointments until an admin re-enables it.';
        document.getElementById('btnFinalExecute').textContent = 'Yes, Confirm Deactivation';
    } else {
        title.innerHTML = '&#10003; FINAL CONFIRMATION (Step 2 of 2)';
        badge2.style.background = '#0A7B6C';
        badge2.style.color = 'white';

        document.getElementById('step2Icon').innerHTML = '&#10003;';
        document.getElementById('step2PromptTitle').textContent = 'Double Confirmation: Activate Clinic';
        document.getElementById('step2PromptDesc').innerHTML = 'Please confirm for the <strong>second time</strong>: Re-activate <strong>' + escapeHtml(pendingAction.clinicName) + '</strong>?';
        warningText.textContent = 'This clinic will be immediately visible and open for patient bookings.';
        document.getElementById('btnFinalExecute').textContent = 'Yes, Confirm Activation';
    }
}

function backToStep1() {
    document.getElementById('confirmStep1Container').style.display = 'block';
    document.getElementById('confirmStep2Container').style.display = 'none';
    document.getElementById('btnBackToStep1').style.display = 'none';
    document.getElementById('btnProceedStep2').style.display = 'inline-flex';
    document.getElementById('btnFinalExecute').style.display = 'none';

    const badge1 = document.getElementById('badgeStep1');
    const badge2 = document.getElementById('badgeStep2');

    if (pendingAction.type === 'delete') {
        badge1.style.background = '#DC2626';
    } else if (pendingAction.type === 'disable') {
        badge1.style.background = '#D97706';
    } else {
        badge1.style.background = '#0A7B6C';
    }
    badge1.style.color = 'white';
    badge2.style.background = '#f1f5f9';
    badge2.style.color = '#94a3b8';
}

function executeConfirmedAction() {
    const form = document.getElementById('confirmedActionForm');
    const actionInput = document.getElementById('confirmedAction');
    const clinicIdInput = document.getElementById('confirmedClinicId');
    const statusInput = document.getElementById('confirmedNewStatus');

    if (pendingAction.type === 'delete') {
        actionInput.value = 'delete';
        clinicIdInput.value = pendingAction.clinicId;
        form.submit();
    } else if (pendingAction.type === 'disable' || pendingAction.type === 'enable') {
        actionInput.value = 'toggle_status';
        clinicIdInput.value = pendingAction.clinicId;
        statusInput.value = pendingAction.newStatus;
        form.submit();
    }
}

function closeDoubleConfirmModal() {
    document.getElementById('doubleConfirmModal').classList.remove('open');
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function openClinicModal(clinic) {
    document.getElementById('modalClinicTitle').textContent = clinic.name || 'Clinic Details';
    document.getElementById('modalClinicId').textContent = '#' + clinic.id;
    document.getElementById('modalClinicName').textContent = clinic.name || '-';
    document.getElementById('modalClinicEmail').textContent = clinic.email || '-';
    document.getElementById('modalClinicPhone').textContent = clinic.phone || '-';
    document.getElementById('modalClinicAddress').textContent = clinic.address || 'No detailed address provided.';
    document.getElementById('modalClinicCity').textContent = clinic.city || '-';
    document.getElementById('modalClinicState').textContent = clinic.state || '-';
    document.getElementById('modalClinicHours').textContent = clinic.operating_hours || 'Not set';
    document.getElementById('modalClinicRegistered').textContent = clinic.created_at || '-';
    document.getElementById('modalClinicDoctors').textContent = (clinic.doctor_count || 0) + ' doctor(s)';
    document.getElementById('modalClinicAppointments').textContent = (clinic.appointment_count || 0) + ' appointment(s)';
    document.getElementById('modalClinicSpecialties').textContent = clinic.specialty || 'General Dentistry';

    // Status
    const statusEl = document.getElementById('modalClinicStatus');
    if (parseInt(clinic.is_active, 10) === 1) {
        statusEl.innerHTML = '<span class="badge badge-active">ACTIVE</span>';
    } else {
        statusEl.innerHTML = '<span class="badge badge-inactive">INACTIVE</span>';
    }

    // Banner image
    const bannerWrap = document.getElementById('modalBannerWrap');
    const bannerImg = document.getElementById('modalBannerImg');
    if (clinic.image) {
        bannerImg.src = '../uploads/clinics/' + encodeURIComponent(clinic.image);
        bannerWrap.style.display = 'block';
    } else {
        bannerWrap.style.display = 'none';
    }

    // MOH document
    const mohEl = document.getElementById('modalClinicMoh');
    if (clinic.moh_attachment) {
        const mohUrl = '../uploads/clinics/moh/' + encodeURIComponent(clinic.moh_attachment);
        mohEl.innerHTML = '<a href="' + mohUrl + '" target="_blank" style="color:#0A7B6C; font-weight:700; text-decoration:underline;">&#128196; View Uploaded MOH Document (' + clinic.moh_attachment + ')</a>';
    } else {
        mohEl.textContent = 'No MOH document uploaded.';
    }

    document.getElementById('clinicModal').classList.add('open');
}

function closeClinicModal() {
    document.getElementById('clinicModal').classList.remove('open');
}

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeClinicModal();
        closeDoubleConfirmModal();
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
