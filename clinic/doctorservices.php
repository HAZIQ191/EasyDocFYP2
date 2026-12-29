<?php

require_once __DIR__ . '/../config/db.php';

startSecureSession();

/*
|--------------------------------------------------------------------------
| CLINIC ACCESS
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['role'] !== 'clinic'
) {
    header("Location: ../login.php");
    exit;
}

$db = getDB();

$clinicId = (int) $_SESSION['user_id'];

$currentPage = 'doctorservice';

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| GET CLINIC
|--------------------------------------------------------------------------
*/

$clinicStmt = $db->prepare("
    SELECT
        id,
        name
    FROM clinics
    WHERE id = ?
    LIMIT 1
");

$clinicStmt->execute([
    $clinicId
]);

$clinic = $clinicStmt->fetch(PDO::FETCH_ASSOC);

if (!$clinic) {
    die('Clinic information not found.');
}


/*
|--------------------------------------------------------------------------
| GET CLINIC SERVICES
|--------------------------------------------------------------------------
|
| Services now come from clinic_services.
|
*/

$clinicServicesStmt = $db->prepare("
    SELECT
        id,
        service_name,
        duration_minutes
    FROM clinic_services
    WHERE clinic_id = ?
    ORDER BY service_name ASC
");

$clinicServicesStmt->execute([
    $clinicId
]);

$clinicServices = $clinicServicesStmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
|--------------------------------------------------------------------------
| GET DOCTORS
|--------------------------------------------------------------------------
*/

$doctorStmt = $db->prepare("
    SELECT
        id,
        full_name,
        email
    FROM doctors
    WHERE clinic_id = ?
    AND is_active = 1
    ORDER BY full_name ASC
");

$doctorStmt->execute([
    $clinicId
]);

$doctors = $doctorStmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
|--------------------------------------------------------------------------
| ASSIGN MULTIPLE SERVICES
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['assign_services'])
) {

    $doctorId = (int) (
        $_POST['doctor_id'] ?? 0
    );

    $selectedServices =
        $_POST['clinic_service_ids'] ?? [];


    /*
    |--------------------------------------------------------------------------
    | NORMALIZE ARRAY
    |--------------------------------------------------------------------------
    */

    if (!is_array($selectedServices)) {
        $selectedServices = [];
    }

    $selectedServices = array_values(
        array_unique(
            array_map(
                'intval',
                $selectedServices
            )
        )
    );


    /*
    |--------------------------------------------------------------------------
    | VALIDATE
    |--------------------------------------------------------------------------
    */

    if ($doctorId <= 0) {

        $message =
            'Please select a doctor.';

        $messageType = 'error';

    }

    elseif (
        count($selectedServices) === 0
    ) {

        $message =
            'Please select at least one service.';

        $messageType = 'error';

    }

    else {

        /*
        |--------------------------------------------------------------------------
        | CHECK DOCTOR BELONGS TO THIS CLINIC
        |--------------------------------------------------------------------------
        */

        $doctorCheck = $db->prepare("
            SELECT
                id,
                full_name
            FROM doctors
            WHERE id = ?
            AND clinic_id = ?
            AND is_active = 1
            LIMIT 1
        ");

        $doctorCheck->execute([
            $doctorId,
            $clinicId
        ]);

        $doctor = $doctorCheck->fetch(
            PDO::FETCH_ASSOC
        );


        if (!$doctor) {

            $message =
                'Invalid doctor selected.';

            $messageType = 'error';

        }

        else {

            try {

                /*
                |--------------------------------------------------------------------------
                | START TRANSACTION
                |--------------------------------------------------------------------------
                */

                $db->beginTransaction();


                /*
                |--------------------------------------------------------------------------
                | PREPARE CHECK
                |--------------------------------------------------------------------------
                */

                $serviceCheck = $db->prepare("
                    SELECT
                        id,
                        service_name
                    FROM clinic_services
                    WHERE id = ?
                    AND clinic_id = ?
                    LIMIT 1
                ");


                $duplicateCheck = $db->prepare("
                    SELECT
                        id
                    FROM doctor_services
                    WHERE doctor_id = ?
                    AND clinic_service_id = ?
                    LIMIT 1
                ");


                /*
                |--------------------------------------------------------------------------
                | INSERT
                |--------------------------------------------------------------------------
                */

                $insertStmt = $db->prepare("
                    INSERT INTO doctor_services (
                        doctor_id,
                        clinic_service_id,
                        service
                    )
                    VALUES (?, ?, ?)
                ");


                $addedCount = 0;


                foreach (
                    $selectedServices
                    as $clinicServiceId
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | CHECK SERVICE BELONGS TO CLINIC
                    |--------------------------------------------------------------------------
                    */

                    $serviceCheck->execute([
                        $clinicServiceId,
                        $clinicId
                    ]);

                    $clinicService =
                        $serviceCheck->fetch(
                            PDO::FETCH_ASSOC
                        );


                    if (!$clinicService) {
                        continue;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | CHECK DUPLICATE
                    |--------------------------------------------------------------------------
                    */

                    $duplicateCheck->execute([
                        $doctorId,
                        $clinicServiceId
                    ]);

                    $alreadyExists =
                        $duplicateCheck->fetchColumn();


                    if ($alreadyExists) {
                        continue;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | INSERT
                    |--------------------------------------------------------------------------
                    |
                    | Keep "service" column for compatibility.
                    |
                    */

                    $insertStmt->execute([
                        $doctorId,
                        $clinicServiceId,
                        $clinicService['service_name']
                    ]);

                    $addedCount++;
                }


                /*
                |--------------------------------------------------------------------------
                | COMMIT
                |--------------------------------------------------------------------------
                */

                $db->commit();


                if ($addedCount > 0) {

                    header(
                        "Location: doctorservices.php?success=added&count="
                        . $addedCount
                    );

                    exit;

                }
                else {

                    header(
                        "Location: doctorservices.php?success=exists"
                    );

                    exit;
                }


            }
            catch (Exception $e) {

                if (
                    $db->inTransaction()
                ) {
                    $db->rollBack();
                }


                $message =
                    'Unable to assign the selected services.';

                $messageType = 'error';
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| DELETE SERVICE FROM DOCTOR
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_service'])
) {

    $serviceId =
        (int) ($_POST['service_id'] ?? 0);


    if ($serviceId > 0) {

        $deleteStmt = $db->prepare("
            DELETE ds
            FROM doctor_services ds

            INNER JOIN doctors d
                ON ds.doctor_id = d.id

            WHERE ds.id = ?
            AND d.clinic_id = ?
        ");

        $deleteStmt->execute([
            $serviceId,
            $clinicId
        ]);


        header(
            "Location: doctorservices.php?success=deleted"
        );

        exit;
    }
}


/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGES
|--------------------------------------------------------------------------
*/

if (
    isset($_GET['success'])
) {

    if (
        $_GET['success'] === 'added'
    ) {

        $count =
            (int) ($_GET['count'] ?? 1);

        $message =
            $count === 1
                ? '1 service assigned successfully.'
                : $count . ' services assigned successfully.';

        $messageType = 'success';
    }


    elseif (
        $_GET['success'] === 'exists'
    ) {

        $message =
            'The selected services are already assigned to this doctor.';

        $messageType = 'error';
    }


    elseif (
        $_GET['success'] === 'deleted'
    ) {

        $message =
            'Service removed successfully.';

        $messageType = 'success';
    }
}


/*
|--------------------------------------------------------------------------
| GET EXISTING DOCTOR SERVICES
|--------------------------------------------------------------------------
*/

$serviceStmt = $db->prepare("
    SELECT
        ds.id,
        ds.doctor_id,
        ds.clinic_service_id,
        cs.service_name,
        cs.duration_minutes,
        d.full_name AS doctor_name

    FROM doctor_services ds

    INNER JOIN doctors d
        ON ds.doctor_id = d.id

    INNER JOIN clinic_services cs
        ON ds.clinic_service_id = cs.id

    WHERE d.clinic_id = ?

    ORDER BY
        cs.service_name ASC,
        d.full_name ASC
");

$serviceStmt->execute([
    $clinicId
]);

$doctorServices =
    $serviceStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
|--------------------------------------------------------------------------
| BUILD ASSIGNMENT LOOKUP
|--------------------------------------------------------------------------
|
| Used to disable services that a doctor already has.
|
*/

$assignedLookup = [];

foreach (
    $doctorServices
    as $row
) {

    $doctorId =
        (int) $row['doctor_id'];

    $clinicServiceId =
        (int) $row['clinic_service_id'];


    if (
        !isset(
            $assignedLookup[$doctorId]
        )
    ) {

        $assignedLookup[$doctorId] = [];
    }


    $assignedLookup[$doctorId][$clinicServiceId] =
        true;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Doctor Services - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">
<style>
.doctor-service-page{width:100%}
.alert{display:flex;align-items:center;padding:13px 16px;border-radius:11px;margin-bottom:18px;font-size:13px;font-weight:600}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.service-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.04)}
.service-card-header{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:18px 20px;border-bottom:1px solid #eef2f7}
.service-title-area{min-width:0}
.service-title{margin:0;font-size:18px;font-weight:800;color:#172033}
.service-subtitle{margin:5px 0 0;font-size:12px;color:#64748b}
.header-actions{display:flex;align-items:center;gap:10px}
.search-box{position:relative;width:230px}
.search-box svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#94a3b8;pointer-events:none}
.search-input{width:100%;box-sizing:border-box;height:38px;padding:0 12px 0 36px;border:1px solid #dbe3e8;border-radius:9px;background:#fff;color:#334155;font-size:12px}
.search-input:focus{outline:none;border-color:#94a3b8;box-shadow:0 0 0 3px rgba(148,163,184,.10)}
.search-input::placeholder{color:#94a3b8}
.add-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;padding:0 15px;border:none;border-radius:9px;background:#087f70;color:#fff;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
.add-btn:hover{background:#066b5f}
.add-icon{font-size:16px;line-height:1}
.table-wrap{width:100%;overflow-x:auto}
.assignment-table{width:100%;min-width:700px;border-collapse:collapse;table-layout:fixed}
.assignment-table thead{background:#f8fafc}
.assignment-table th{padding:12px 18px;text-align:left;border-bottom:1px solid #e5eaf0;color:#64748b;font-size:10px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.assignment-table td{padding:14px 18px;border-bottom:1px solid #edf1f4;font-size:12px;color:#334155;vertical-align:middle}
.assignment-table tbody tr:hover{background:#fafcfc}
.assignment-table tbody tr:last-child td{border-bottom:none}
.service-name-cell{font-weight:700;color:#172033}
.doctor-cell{display:flex;align-items:center;gap:10px;font-weight:700;color:#172033}
.doctor-avatar{width:32px;height:32px;border-radius:9px;background:#e8f5f2;color:#087f70;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0}
.duration-cell{color:#64748b}
.remove-button{display:inline-flex;align-items:center;justify-content:center;border:1px solid #fecaca;background:#fff5f5;color:#dc2626;border-radius:8px;padding:7px 11px;font-size:11px;font-weight:700;cursor:pointer}
.remove-button:hover{background:#fee2e2;border-color:#fca5a5;color:#b91c1c}
.table-footer{display:flex;justify-content:space-between;align-items:center;padding:12px 18px;border-top:1px solid #eef2f7;background:#fcfdfe;color:#94a3b8;font-size:11px}
.empty-state{text-align:center;padding:55px 20px;color:#94a3b8}
.empty-state strong{display:block;margin-bottom:6px;color:#334155;font-size:14px}
.modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.42);display:none;align-items:center;justify-content:center;padding:20px;z-index:9999;backdrop-filter:blur(2px)}
.modal-overlay.open{display:flex}
.service-modal{width:100%;max-width:480px;background:#fff;border-radius:18px;box-shadow:0 20px 55px rgba(15,23,42,.20);overflow:hidden;animation:modalIn .16s ease}
@keyframes modalIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid #eef2f7}
.modal-title{margin:0;color:#172033;font-size:17px;font-weight:800}
.modal-description{margin:4px 0 0;color:#94a3b8;font-size:11px}
.modal-close{width:32px;height:32px;border:none;border-radius:8px;background:#f8fafc;color:#64748b;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center}
.modal-close:hover{background:#f1f5f9;color:#334155}
.modal-body{padding:20px}
.form-group{margin-bottom:16px}
.form-group:last-child{margin-bottom:0}
.form-label{display:block;margin-bottom:7px;color:#334155;font-size:12px;font-weight:700}
.form-required{color:#dc2626}
.form-select{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid #dbe3e8;border-radius:9px;background:#fff;color:#334155;font-size:13px}
.form-select:focus{outline:none;border-color:#087f70;box-shadow:0 0 0 3px rgba(8,127,112,.08)}
.services-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:9px}
.services-heading-title{font-size:12px;font-weight:800;color:#334155}
.services-heading-note{font-size:10px;color:#94a3b8}
.service-checkbox-list{display:grid;grid-template-columns:1fr 1fr;gap:8px;max-height:230px;overflow-y:auto}
.service-option{position:relative}
.service-option input{position:absolute;opacity:0;pointer-events:none}
.service-option label{display:flex;align-items:center;min-height:42px;padding:9px 12px;border:1px solid #dce5e8;border-radius:9px;background:#fff;color:#334155;font-size:12px;font-weight:600;cursor:pointer}
.service-option label:hover{border-color:#0a7b6c;background:#f5fbf9}
.service-option input:checked+label{background:#effaf7;border-color:#0a7b6c;color:#08695d;box-shadow:inset 0 0 0 1px #0a7b6c}
.service-option input:disabled+label{background:#f3f4f6;border-color:#e5e7eb;color:#94a3b8;cursor:not-allowed;text-decoration:line-through}
.modal-footer{display:flex;justify-content:flex-end;gap:9px;padding:15px 20px;border-top:1px solid #eef2f7;background:#fcfdfe}
.cancel-btn{height:38px;padding:0 15px;border:1px solid #dbe3e8;border-radius:9px;background:#fff;color:#64748b;font-size:12px;font-weight:700;cursor:pointer}
.cancel-btn:hover{background:#f8fafc}
.save-btn{height:38px;padding:0 17px;border:none;border-radius:9px;background:#087f70;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.save-btn:disabled{background:#94a3b8;cursor:not-allowed}
@media(max-width:800px){.service-card-header{align-items:flex-start;flex-direction:column}.header-actions{width:100%}.search-box{flex:1;width:auto}}
@media(max-width:550px){.header-actions{flex-direction:column;align-items:stretch}.search-box{width:100%}.add-btn{width:100%}.modal-overlay{padding:12px}.service-modal{max-height:90vh;overflow-y:auto}.service-checkbox-list{grid-template-columns:1fr}.modal-footer{flex-direction:column-reverse}.cancel-btn,.save-btn{width:100%}}
</style>
</head>
<body>
<div class="layout">
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
<?php include 'includes/header.php'; ?>
<div class="page-content doctor-service-page">

<?php if($message!==''): ?>
<div class="alert <?php echo $messageType==='success'?'alert-success':'alert-error'; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="service-card">
<div class="service-card-header">
<div class="service-title-area">
<h2 class="service-title">Doctor Services</h2>
<p class="service-subtitle">Manage services assigned to your doctors</p>
</div>
<div class="header-actions">
<div class="search-box">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
<input type="text" id="serviceSearch" class="search-input" placeholder="Search doctor or service..." autocomplete="off">
</div>
<button type="button" class="add-btn" onclick="openServiceModal()"><span class="add-icon">+</span>Assign Service</button>
</div>
</div>

<div class="table-wrap">
<table class="assignment-table">
<thead><tr><th>Service</th><th>Doctor</th><th>Duration</th><th>Action</th></tr></thead>
<tbody id="serviceTableBody">
<?php if(count($doctorServices)>0): ?>
<?php foreach($doctorServices as $row): ?>
<?php $doctorName=$row['doctor_name'];$initial=strtoupper(substr(trim($doctorName),0,1)); ?>
<tr class="service-row" data-search="<?php echo htmlspecialchars(strtolower($row['service_name'].' '.$doctorName.' '.$row['duration_minutes'])); ?>">
<td class="service-name-cell"><?php echo htmlspecialchars($row['service_name']); ?></td>
<td><div class="doctor-cell"><span class="doctor-avatar"><?php echo htmlspecialchars($initial); ?></span><?php echo htmlspecialchars($doctorName); ?></div></td>
<td class="duration-cell"><?php echo (int)$row['duration_minutes']; ?> min</td>
<td>
<form method="POST" onsubmit="return confirm('Are you sure you want to remove this service from this doctor?');">
<input type="hidden" name="service_id" value="<?php echo (int)$row['id']; ?>">
<button type="submit" name="delete_service" class="remove-button">× Remove</button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="4" class="empty-state"><strong>No Service Assignments Yet</strong>Assign services to your doctors using the button above.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<div class="table-footer"><span id="recordCount"><?php echo count($doctorServices); ?> record<?php echo count($doctorServices)!==1?'s':''; ?></span><span>Doctor Services</span></div>
</div>

<div class="modal-overlay" id="serviceModal">
<div class="service-modal">
<div class="modal-header">
<div><h3 class="modal-title">Assign Doctor Services</h3><p class="modal-description">Select a doctor and one or more services.</p></div>
<button type="button" class="modal-close" onclick="closeServiceModal()" aria-label="Close">×</button>
</div>

<form method="POST" id="assignServicesForm">
<input type="hidden" name="assign_services" value="1">
<div class="modal-body">
<div class="form-group">
<label class="form-label" for="doctor_id">Doctor <span class="form-required">*</span></label>
<select name="doctor_id" id="doctor_id" class="form-select" required>
<option value="">Select Doctor</option>
<?php foreach($doctors as $doctor): ?>
<option value="<?php echo (int)$doctor['id']; ?>"><?php echo htmlspecialchars($doctor['full_name']); ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="form-group">
<div class="services-heading"><span class="services-heading-title">Services</span><span class="services-heading-note">You can select multiple</span></div>
<div class="service-checkbox-list">
<?php foreach($clinicServices as $service):$serviceId=(int)$service['id']; ?>
<div class="service-option">
<input type="checkbox" id="service_<?php echo $serviceId; ?>" name="clinic_service_ids[]" value="<?php echo $serviceId; ?>" data-service-id="<?php echo $serviceId; ?>">
<label for="service_<?php echo $serviceId; ?>"><?php echo htmlspecialchars($service['service_name']); ?></label>
</div>
<?php endforeach; ?>
</div>
</div>
</div>

<div class="modal-footer">
<button type="button" class="cancel-btn" onclick="closeServiceModal()">Cancel</button>
<button type="submit" class="save-btn" id="assignButton" disabled>Assign Services</button>
</div>
</form>
</div>
</div>

</div>
<?php include 'includes/footer.php'; ?>
</div>
</div>

<script>
const doctorSelect=document.getElementById('doctor_id');
const serviceCheckboxes=document.querySelectorAll('input[name="clinic_service_ids[]"]');
const assignButton=document.getElementById('assignButton');
const assignedLookup=<?php echo json_encode($assignedLookup,JSON_UNESCAPED_UNICODE); ?>;
const modal=document.getElementById('serviceModal');

function openServiceModal(){modal.classList.add('open');document.body.style.overflow='hidden';setTimeout(()=>{if(doctorSelect)doctorSelect.focus()},100)}
function closeServiceModal(){modal.classList.remove('open');document.body.style.overflow=''}
modal.addEventListener('click',e=>{if(e.target===modal)closeServiceModal()});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeServiceModal()});

function updateServiceAvailability(){
if(!doctorSelect)return;
const doctorId=doctorSelect.value;
serviceCheckboxes.forEach(checkbox=>{
const serviceId=checkbox.dataset.serviceId;
const alreadyAssigned=doctorId&&assignedLookup[doctorId]&&assignedLookup[doctorId][serviceId];
if(alreadyAssigned){checkbox.checked=false;checkbox.disabled=true}else{checkbox.disabled=false}
});
updateAssignButton();
}
function updateAssignButton(){
if(!assignButton)return;
const selected=document.querySelectorAll('input[name="clinic_service_ids[]"]:checked');
assignButton.disabled=!doctorSelect.value||selected.length===0;
}
if(doctorSelect)doctorSelect.addEventListener('change',updateServiceAvailability);
serviceCheckboxes.forEach(checkbox=>checkbox.addEventListener('change',updateAssignButton));
const searchInput=document.getElementById('serviceSearch');
const rows=document.querySelectorAll('.service-row');
if(searchInput){searchInput.addEventListener('input',function(){const keyword=this.value.toLowerCase().trim();let visible=0;rows.forEach(row=>{const show=!keyword||(row.dataset.search||'').includes(keyword);row.style.display=show?'':'none';if(show)visible++});const count=document.getElementById('recordCount');if(count)count.textContent=visible+' record'+(visible!==1?'s':'')});}
updateServiceAvailability();
</script>
</body>
</html>