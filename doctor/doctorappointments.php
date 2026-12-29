<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$currentPage='appointments';

$doctorStmt=$db->prepare("
    SELECT d.id,d.full_name,d.clinic_id,c.name AS clinic_name
    FROM doctors d
    LEFT JOIN clinics c ON d.clinic_id=c.id
    WHERE d.id=?
    LIMIT 1
");
$doctorStmt->execute([$_SESSION['user_id']]);
$doctor=$doctorStmt->fetch(PDO::FETCH_ASSOC);

if(!$doctor){
    die('Doctor not found.');
}

$doctorId=(int)$doctor['id'];
$clinicId=(int)$doctor['clinic_id'];
$doctorName=htmlspecialchars($doctor['full_name']);
$doctorInitial=strtoupper(substr($doctor['full_name'],0,1));
$clinicName=htmlspecialchars($doctor['clinic_name']??'Clinic');


/* GET DOCTOR APPOINTMENTS */
$stmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        a.patient_phone,
        a.notes,
        p.full_name AS patient_name,
        p.email AS patient_email,
        p.phone AS patient_phone_db
    FROM appointments a
    JOIN patients p ON a.patient_id=p.id
    WHERE a.doctor_id=?
    AND a.clinic_id=?
    AND a.status IN('pending','approved','completed')
    ORDER BY a.appointment_date DESC,a.appointment_time DESC,a.id DESC
");
$stmt->execute([$doctorId,$clinicId]);
$appointments=$stmt->fetchAll(PDO::FETCH_ASSOC);


/* GET HEALTH RECORDS */
$recordStmt=$db->prepare("
    SELECT
        hr.id,
        hr.patient_id,
        hr.clinic_id,
        hr.appointment_id,
        hr.treatment,
        hr.diagnosis,
        hr.prescription,
        hr.notes,
        hr.attachment,
        hr.created_at,
        p.full_name AS patient_name,
        c.name AS clinic_name
    FROM health_records hr
    JOIN appointments a ON hr.appointment_id=a.id
    JOIN patients p ON hr.patient_id=p.id
    LEFT JOIN clinics c ON hr.clinic_id=c.id
    WHERE a.doctor_id=?
    AND a.clinic_id=?
    ORDER BY hr.created_at DESC
");
$recordStmt->execute([$doctorId,$clinicId]);
$healthRecords=$recordStmt->fetchAll(PDO::FETCH_ASSOC);

$recordsByAppointment=[];

foreach($healthRecords as $record){
    $recordsByAppointment[(int)$record['appointment_id']]=$record;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Doctor Appointments - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
.page-header{margin-bottom:28px}
.page-title{font-size:36px;font-weight:800;margin:0 0 8px;color:#0f172a}
.page-subtitle{margin:0;color:#64748b}

.filter-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.toolbar{display:flex;gap:12px;align-items:center}
.search-box{flex:1;position:relative}
.search-box input{width:100%;box-sizing:border-box;padding:13px 15px 13px 42px;border:1px solid #dbe5e7;border-radius:10px;font-size:14px;background:#fff}
.search-box input:focus{outline:none;border-color:#0a7b6c}
.search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748b}
.status-filter{width:170px;padding:13px 14px;border:1px solid #dbe5e7;border-radius:10px;background:#fff;color:#334155;font-size:14px}
.status-filter:focus{outline:none;border-color:#0a7b6c}

.result-count{font-size:13px;color:#64748b;margin:0 0 12px}

.table-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.table-wrap{overflow-x:auto}
.table-card table{width:100%;min-width:1150px;border-collapse:collapse}
.table-card thead{background:#f5faf9}
.table-card th{padding:17px 16px;text-align:left;font-size:12px;color:#00695c;font-weight:700;text-transform:uppercase;white-space:nowrap}
.table-card td{padding:18px 16px;border-top:1px solid #eef2f7;font-size:13px;color:#334155;vertical-align:middle}
.table-card tbody tr:hover{background:#fafdfc}

.patient-name{font-weight:700;color:#0f172a}
.notes-cell{max-width:220px;line-height:18px;word-break:break-word}
.read-more{border:none;background:none;color:#0a7b6c;font-size:12px;font-weight:700;padding:4px 0 0;cursor:pointer}

.status{display:inline-block;padding:7px 12px;border-radius:999px;font-size:10px;font-weight:800;text-transform:uppercase;white-space:nowrap}
.pending{background:#fef3c7;color:#92400e}
.approved{background:#dcfce7;color:#166534}
.completed{background:#dbeafe;color:#1d4ed8}

.action-wrap{display:flex;gap:7px;align-items:center;flex-wrap:wrap}
.action-btn{border:none;border-radius:8px;padding:9px 12px;font-size:11px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;white-space:nowrap}

.complete-btn{background:#0a7b6c;color:#fff}
.complete-btn:hover{background:#08685d}

.view-btn{background:#eff6ff;color:#1d4ed8}
.view-btn:hover{background:#dbeafe}

.edit-btn{background:#f0fdf4;color:#15803d}
.edit-btn:hover{background:#dcfce7}

.cancel-btn{background:#fff;color:#475569;border:1px solid #dbe5e7}
.cancel-btn:hover{background:#f8fafc}

.waiting{color:#64748b;font-size:12px;font-weight:600}

.empty-state{text-align:center;padding:70px 20px;color:#64748b}
.no-result{display:none;text-align:center;padding:40px;color:#64748b}


/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}
.modal-overlay.open{display:flex}
.modal{width:100%;max-width:620px;max-height:90vh;overflow-y:auto;background:#fff;border-radius:20px;padding:26px;box-shadow:0 20px 50px rgba(0,0,0,.18)}

.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
.modal-head h3{margin:0;font-size:22px;color:#0f172a}

.close-btn{border:none;background:#f1f5f9;width:35px;height:35px;border-radius:50%;font-size:18px;cursor:pointer}
.close-btn:hover{background:#e2e8f0}

.modal-intro{color:#64748b;font-size:13px;line-height:1.6;margin:-8px 0 20px}

.record-meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px}
.meta-box{background:#f8fafc;border-radius:10px;padding:12px}
.meta-label{font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:5px}
.meta-value{font-size:14px;color:#0f172a;font-weight:600}

.detail-section{margin-bottom:17px}
.detail-label{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:6px}
.detail-value{font-size:14px;line-height:1.7;color:#334155;white-space:pre-wrap;word-break:break-word}

.attachment-btn{display:inline-block;border:none;background:#0a7b6c;color:#fff;border-radius:9px;padding:10px 14px;font-size:12px;font-weight:700;cursor:pointer}
.attachment-btn:hover{background:#08685d}

.modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:20px;padding-top:18px;border-top:1px solid #eef2f7}


/* FORM */
.form-group{margin-bottom:17px}
.form-label{display:block;font-size:12px;color:#334155;font-weight:800;margin-bottom:7px}
.required{color:#dc2626}

.form-input,.form-textarea{width:100%;box-sizing:border-box;border:1px solid #dbe5e7;border-radius:10px;padding:12px 13px;font-size:13px;font-family:inherit;color:#0f172a;background:#fff;outline:none}

.form-input:focus,.form-textarea:focus{border-color:#0a7b6c;box-shadow:0 0 0 3px rgba(10,123,108,.08)}

.form-textarea{min-height:100px;resize:vertical;line-height:1.5}

.file-input{width:100%;box-sizing:border-box;border:1px dashed #cbd5e1;background:#f8fafc;padding:13px;border-radius:10px;font-size:12px}
.file-help{display:block;font-size:10px;color:#64748b;margin-top:5px}

.patient-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:15px;margin-bottom:20px}
.patient-card-name{font-size:17px;font-weight:800;color:#0f172a;margin-bottom:5px}
.patient-card-info{font-size:12px;color:#64748b}

.attachment-modal{max-width:900px;height:85vh;display:flex;flex-direction:column}
.attachment-modal iframe{width:100%;height:100%;border:none;border-radius:12px;background:#f8fafc}

@media(max-width:700px){
    .toolbar{flex-direction:column}
    .search-box,.status-filter{width:100%;min-width:0}
    .record-meta{grid-template-columns:1fr}
    .modal-actions{flex-direction:column-reverse}
    .modal-actions button{width:100%}
    .modal{padding:20px}
}
</style>
</head>

<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">

<?php if(isset($_GET['success'])): ?>
<div style="background:#dcfce7;color:#166534;border:1px solid #bbf7d0;padding:13px 16px;border-radius:10px;margin-bottom:18px;font-size:13px;font-weight:600;">
Health record saved and appointment completed successfully.
</div>
<?php endif; ?>


<div class="filter-card">

<div class="toolbar">

<div class="search-box">

<span class="search-icon">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<circle cx="11" cy="11" r="7"></circle>
<path d="m20 20-3.5-3.5"></path>
</svg>
</span>

<input type="text" id="appointmentSearch" placeholder="Search patient, phone or service...">

</div>

<select id="statusFilter" class="status-filter">
<option value="all">All Status</option>
<option value="pending">Request</option>
<option value="approved">Approved</option>
<option value="completed">Completed</option>
</select>

</div>
</div>


<div class="result-count" id="resultCount"></div>


<div class="table-card">

<div class="table-wrap">

<table id="appointmentTable">

<thead>
<tr>
<th>PATIENT</th>
<th>SERVICE</th>
<th>DATE</th>
<th>START</th>
<th>END</th>
<th>DURATION</th>
<th>PHONE</th>
<th>NOTES</th>
<th>STATUS</th>
<th>ACTION</th>
</tr>
</thead>

<tbody>

<?php if(count($appointments)>0): ?>

<?php foreach($appointments as $a): ?>

<?php
$status=strtolower($a['status']??'pending');

if(!in_array($status,['pending','approved','completed'],true)){
    continue;
}

$searchText=strtolower(
    ($a['patient_name']??'').' '.
    ($a['patient_phone']??'').' '.
    ($a['service']??'')
);

$record=$recordsByAppointment[(int)$a['id']]??null;
?>

<tr class="appointment-row" data-status="<?php echo htmlspecialchars($status); ?>" data-search="<?php echo htmlspecialchars($searchText); ?>">

<td>
<div class="patient-name">
<?php echo htmlspecialchars($a['patient_name']); ?>
</div>
</td>

<td>
<?php echo htmlspecialchars($a['service']??'-'); ?>
</td>

<td>
<?php echo htmlspecialchars($a['appointment_date']); ?>
</td>

<td>
<?php echo !empty($a['appointment_time'])?htmlspecialchars(date('g:i A',strtotime($a['appointment_time']))):'-'; ?>
</td>

<td>
<?php echo !empty($a['end_time'])?htmlspecialchars(date('g:i A',strtotime($a['end_time']))):'-'; ?>
</td>

<td>
<?php echo (int)$a['duration_minutes']; ?> min
</td>

<td>
<?php echo htmlspecialchars($a['patient_phone']??$a['patient_phone_db']??'-'); ?>
</td>

<td>

<?php if(!empty($a['notes'])): ?>

<div class="notes-cell">
<?php echo htmlspecialchars(mb_strimwidth($a['notes'],0,90,'...')); ?>
</div>

<?php if(mb_strlen($a['notes'])>90): ?>

<button
type="button"
class="read-more"
onclick='openNoteModal(<?php echo json_encode($a["notes"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>)'
>
Read more
</button>

<?php endif; ?>

<?php else: ?>

<span style="color:#94a3b8">No notes</span>

<?php endif; ?>

</td>

<td>

<span class="status <?php echo $status; ?>">
<?php echo strtoupper($status==='pending'?'REQUEST':$status); ?>
</span>

</td>

<td>

<div class="action-wrap">

<?php if($status==='approved'): ?>

<button
type="button"
class="action-btn complete-btn"
onclick='openCompleteModal(
<?php echo (int)$a["id"]; ?>,
<?php echo json_encode($a["patient_name"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
<?php echo json_encode($a["appointment_date"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
<?php echo json_encode($a["appointment_time"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
<?php echo json_encode($a["end_time"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
<?php echo json_encode($a["service"]??'-',JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>
)'
>
Complete
</button>

<?php elseif($status==='completed'): ?>

<?php if($record): ?>

<button
type="button"
class="action-btn view-btn"
onclick="openRecordModal(<?php echo (int)$a['id']; ?>)"
>
View Record
</button>

<?php else: ?>

<span class="waiting">Completed</span>

<?php endif; ?>

<?php elseif($status==='pending'): ?>

<span class="waiting">Waiting for clinic</span>

<?php endif; ?>

</div>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="10">

<div class="empty-state">
No appointments assigned to you.
</div>

</td>

</tr>

<?php endif; ?>

</tbody>

</table>


<div class="no-result" id="noResult">
No matching appointments found.
</div>

</div>
</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>
</div>


<!-- COMPLETE APPOINTMENT MODAL -->

<div class="modal-overlay" id="completeModal">

<div class="modal">

<div class="modal-head">

<h3>Complete Appointment</h3>

<button
type="button"
class="close-btn"
onclick="closeCompleteModal()"
>
×
</button>

</div>


<p class="modal-intro">
Complete this appointment by recording the treatment and clinical information.
</p>


<div class="patient-card">

<div class="patient-card-name" id="completePatientName">
Patient
</div>

<div class="patient-card-info">

<span id="completeDate">-</span>
·
<span id="completeTime">-</span>
·
<span id="completeService">-</span>

</div>

</div>


<form
method="POST"
action="doctorcompleteappointment.php"
enctype="multipart/form-data"
>

<input
type="hidden"
name="appointment_id"
id="completeAppointmentId"
value=""
>


<div class="form-group">

<label class="form-label">
Treatment <span class="required">*</span>
</label>

<input
type="text"
name="treatment"
id="completeTreatment"
class="form-input"
placeholder="Enter treatment provided..."
required
>

</div>


<div class="form-group">

<label class="form-label">
Diagnosis
</label>

<textarea
name="diagnosis"
id="completeDiagnosis"
class="form-textarea"
placeholder="Enter diagnosis..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Prescription
</label>

<textarea
name="prescription"
id="completePrescription"
class="form-textarea"
placeholder="Enter prescription or medication details..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Notes
</label>

<textarea
name="notes"
id="completeNotes"
class="form-textarea"
placeholder="Enter additional clinical notes..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Attachment
</label>

<input
type="file"
name="attachment"
id="completeAttachment"
class="file-input"
accept=".pdf,.jpg,.jpeg,.png"
>

<span class="file-help">
PDF, JPG, JPEG or PNG. Maximum 10MB.
</span>

</div>


<div class="modal-actions">

<button
type="button"
class="action-btn cancel-btn"
onclick="closeCompleteModal()"
>
Cancel
</button>

<button
type="submit"
class="action-btn complete-btn"
>
Complete Appointment
</button>

</div>

</form>

</div>
</div>


<!-- VIEW HEALTH RECORD MODAL -->

<div class="modal-overlay" id="recordModal">

<div class="modal">

<div class="modal-head">

<h3>Health Record</h3>

<button
type="button"
class="close-btn"
onclick="closeRecordModal()"
>
×
</button>

</div>


<div class="record-meta">

<div class="meta-box">

<div class="meta-label">
Patient
</div>

<div
class="meta-value"
id="recordPatient"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Date
</div>

<div
class="meta-value"
id="recordDate"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Treatment
</div>

<div
class="meta-value"
id="recordTreatment"
>
-
</div>

</div>


<div class="meta-box">

<div class="meta-label">
Clinic
</div>

<div
class="meta-value"
id="recordClinic"
>
-
</div>

</div>

</div>


<div class="detail-section">

<div class="detail-label">
Diagnosis
</div>

<div
class="detail-value"
id="recordDiagnosis"
>
No diagnosis recorded.
</div>

</div>


<div class="detail-section">

<div class="detail-label">
Prescription
</div>

<div
class="detail-value"
id="recordPrescription"
>
No prescription recorded.
</div>

</div>


<div class="detail-section">

<div class="detail-label">
Notes
</div>

<div
class="detail-value"
id="recordNotes"
>
No notes.
</div>

</div>


<div
class="detail-section"
id="recordAttachmentSection"
style="display:none"
>

<div class="detail-label">
Attachment
</div>

<button
type="button"
class="attachment-btn"
onclick="openAttachmentModal()"
>
View Attachment
</button>

</div>


<div class="modal-actions">

<button
type="button"
class="action-btn cancel-btn"
onclick="closeRecordModal()"
>
Close
</button>

<button
type="button"
class="action-btn edit-btn"
onclick="openEditModal()"
>
Edit
</button>

</div>

</div>
</div>


<!-- EDIT HEALTH RECORD MODAL -->

<div class="modal-overlay" id="editModal">

<div class="modal">

<div class="modal-head">

<h3>Edit Health Record</h3>

<button
type="button"
class="close-btn"
onclick="closeEditModal()"
>
×
</button>

</div>


<p class="modal-intro">
Update the clinical information for this health record.
</p>


<form
method="POST"
action="edithealthrecord.php"
enctype="multipart/form-data"
>

<input
type="hidden"
name="record_id"
id="editRecordId"
value=""
>


<div class="form-group">

<label class="form-label">
Treatment <span class="required">*</span>
</label>

<input
type="text"
name="treatment"
id="editTreatment"
class="form-input"
placeholder="Enter treatment provided..."
required
>

</div>


<div class="form-group">

<label class="form-label">
Diagnosis
</label>

<textarea
name="diagnosis"
id="editDiagnosis"
class="form-textarea"
placeholder="Enter diagnosis..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Prescription
</label>

<textarea
name="prescription"
id="editPrescription"
class="form-textarea"
placeholder="Enter prescription or medication details..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Notes
</label>

<textarea
name="notes"
id="editNotes"
class="form-textarea"
placeholder="Enter additional clinical notes..."
></textarea>

</div>


<div class="form-group">

<label class="form-label">
Attachment
</label>

<input
type="file"
name="attachment"
id="editAttachment"
class="file-input"
accept=".pdf,.jpg,.jpeg,.png"
>

<span class="file-help">
Leave empty to keep the current attachment. PDF, JPG, JPEG or PNG. Maximum 10MB.
</span>

</div>


<div class="modal-actions">

<button
type="button"
class="action-btn cancel-btn"
onclick="closeEditModal()"
>
Cancel
</button>

<button
type="submit"
class="action-btn edit-btn"
>
Save Changes
</button>

</div>

</form>

</div>
</div>


<!-- ATTACHMENT MODAL -->

<div class="modal-overlay" id="attachmentModal">

<div class="modal attachment-modal">

<div class="modal-head">

<h3>Attachment</h3>

<button
type="button"
class="close-btn"
onclick="closeAttachmentModal()"
>
×
</button>

</div>

<iframe
id="attachmentFrame"
src=""
></iframe>

</div>

</div>


<!-- NOTE MODAL -->

<div class="modal-overlay" id="noteModal">

<div
class="modal"
style="max-width:520px"
>

<div class="modal-head">

<h3>Patient Note</h3>

<button
type="button"
class="close-btn"
onclick="closeNoteModal()"
>
×
</button>

</div>

<div
class="detail-value"
id="noteText"
></div>

</div>

</div>


<script>

const APPOINTMENTS=<?php echo json_encode($appointments,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;

const HEALTH_RECORDS=<?php echo json_encode($recordsByAppointment,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;

const searchInput=document.getElementById('appointmentSearch');
const statusFilter=document.getElementById('statusFilter');
const rows=[...document.querySelectorAll('.appointment-row')];
const resultCount=document.getElementById('resultCount');
const noResult=document.getElementById('noResult');

let currentAttachment='';
let currentRecord=null;


/* FILTER */
function filterAppointments(){

    const search=searchInput.value.trim().toLowerCase();
    const status=statusFilter.value;

    let visible=0;

    rows.forEach(row=>{

        const matchesSearch=
            !search||
            row.dataset.search.includes(search);

        const matchesStatus=
            status==='all'||
            row.dataset.status===status;

        if(matchesSearch&&matchesStatus){

            row.style.display='';
            visible++;

        }else{

            row.style.display='none';

        }

    });

    resultCount.textContent=
        visible===1
        ?'1 appointment found'
        :visible+' appointments found';

    noResult.style.display=
        rows.length>0&&visible===0
        ?'block'
        :'none';
}


/* COMPLETE APPOINTMENT */
function openCompleteModal(
    id,
    patient,
    date,
    startTime,
    endTime,
    service
){

    document.getElementById('completeAppointmentId').value=id;

    document.getElementById('completePatientName').textContent=
        patient||'Patient';

    document.getElementById('completeDate').textContent=
        date
        ?formatDisplayDate(date)
        :'-';

    let time='-';

    if(startTime){

        time=formatDisplayTime(startTime);

        if(endTime){
            time+=' - '+formatDisplayTime(endTime);
        }

    }

    document.getElementById('completeTime').textContent=time;

    document.getElementById('completeService').textContent=
        service||'-';

    document.getElementById('completeTreatment').value='';
    document.getElementById('completeDiagnosis').value='';
    document.getElementById('completePrescription').value='';
    document.getElementById('completeNotes').value='';
    document.getElementById('completeAttachment').value='';

    document.getElementById('completeModal').classList.add('open');

    document.body.style.overflow='hidden';

    setTimeout(()=>{
        document.getElementById('completeTreatment').focus();
    },50);
}


function closeCompleteModal(){

    document.getElementById('completeModal').classList.remove('open');

    document.body.style.overflow='';

}


/* VIEW HEALTH RECORD */
function openRecordModal(id){

    const record=HEALTH_RECORDS[id];

    if(!record)return;

    currentRecord=record;

    document.getElementById('recordPatient').textContent=
        record.patient_name||'Patient';

    document.getElementById('recordDate').textContent=
        record.created_at
        ?formatDate(record.created_at)
        :'-';

    document.getElementById('recordTreatment').textContent=
        record.treatment||'Treatment';

    document.getElementById('recordClinic').textContent=
        record.clinic_name||'Clinic';

    document.getElementById('recordDiagnosis').textContent=
        record.diagnosis||'No diagnosis recorded.';

    document.getElementById('recordPrescription').textContent=
        record.prescription||'No prescription recorded.';

    document.getElementById('recordNotes').textContent=
        record.notes||'No notes.';

    const attachmentSection=
        document.getElementById('recordAttachmentSection');

    if(record.attachment){

        currentAttachment=record.attachment;

        attachmentSection.style.display='block';

    }else{

        currentAttachment='';

        attachmentSection.style.display='none';

    }

    document.getElementById('recordModal').classList.add('open');

    document.body.style.overflow='hidden';
}


function closeRecordModal(){

    document.getElementById('recordModal').classList.remove('open');

    document.body.style.overflow='';

}


/* EDIT HEALTH RECORD */
function openEditModal(){

    if(!currentRecord)return;

    document.getElementById('editRecordId').value=
        currentRecord.id;

    document.getElementById('editTreatment').value=
        currentRecord.treatment||'';

    document.getElementById('editDiagnosis').value=
        currentRecord.diagnosis||'';

    document.getElementById('editPrescription').value=
        currentRecord.prescription||'';

    document.getElementById('editNotes').value=
        currentRecord.notes||'';

    document.getElementById('editAttachment').value='';

    document.getElementById('recordModal').classList.remove('open');

    document.getElementById('editModal').classList.add('open');

    document.body.style.overflow='hidden';
}


function closeEditModal(){

    document.getElementById('editModal').classList.remove('open');

    document.body.style.overflow='';

}


/* ATTACHMENT */
function openAttachmentModal(){

    if(!currentAttachment)return;

    document.getElementById('attachmentFrame').src=
        '../uploads/healthrecords/'+
        encodeURIComponent(currentAttachment);

    document.getElementById('attachmentModal').classList.add('open');

    document.body.style.overflow='hidden';
}


function closeAttachmentModal(){

    document.getElementById('attachmentModal').classList.remove('open');

    document.getElementById('attachmentFrame').src='';

    document.body.style.overflow='';

}


/* NOTE */
function openNoteModal(note){

    document.getElementById('noteText').textContent=note;

    document.getElementById('noteModal').classList.add('open');

    document.body.style.overflow='hidden';
}


function closeNoteModal(){

    document.getElementById('noteModal').classList.remove('open');

    document.body.style.overflow='';

}


/* DATE */
function formatDate(value){

    const d=new Date(
        value.replace(' ','T')
    );

    if(isNaN(d))return value;

    return d.toLocaleDateString('en-MY',{
        day:'2-digit',
        month:'short',
        year:'numeric'
    });
}


function formatDisplayDate(value){

    const d=new Date(
        value+'T00:00:00'
    );

    if(isNaN(d))return value;

    return d.toLocaleDateString('en-MY',{
        day:'2-digit',
        month:'short',
        year:'numeric'
    });
}


/* TIME */
function formatDisplayTime(value){

    if(!value)return'-';

    const parts=value.split(':');

    if(parts.length<2)return value;

    let hour=parseInt(parts[0],10);

    const minute=parts[1];

    const suffix=
        hour>=12
        ?'PM'
        :'AM';

    hour=hour%12||12;

    return hour+':'+minute+' '+suffix;
}


/* BACKDROP */
document.getElementById('completeModal').addEventListener(
    'click',
    function(e){

        if(e.target===this){
            closeCompleteModal();
        }

    }
);


document.getElementById('recordModal').addEventListener(
    'click',
    function(e){

        if(e.target===this){
            closeRecordModal();
        }

    }
);


document.getElementById('editModal').addEventListener(
    'click',
    function(e){

        if(e.target===this){
            closeEditModal();
        }

    }
);


document.getElementById('attachmentModal').addEventListener(
    'click',
    function(e){

        if(e.target===this){
            closeAttachmentModal();
        }

    }
);


document.getElementById('noteModal').addEventListener(
    'click',
    function(e){

        if(e.target===this){
            closeNoteModal();
        }

    }
);


/* ESC */
document.addEventListener(
    'keydown',
    function(e){

        if(e.key!=='Escape')return;

        if(document.getElementById('attachmentModal').classList.contains('open')){
            closeAttachmentModal();
            return;
        }

        if(document.getElementById('editModal').classList.contains('open')){
            closeEditModal();
            return;
        }

        if(document.getElementById('completeModal').classList.contains('open')){
            closeCompleteModal();
            return;
        }

        if(document.getElementById('recordModal').classList.contains('open')){
            closeRecordModal();
            return;
        }

        if(document.getElementById('noteModal').classList.contains('open')){
            closeNoteModal();
        }

    }
);


/* FILTER EVENTS */
searchInput.addEventListener(
    'input',
    filterAppointments
);

statusFilter.addEventListener(
    'change',
    filterAppointments
);

filterAppointments();

</script>

</body>
</html>