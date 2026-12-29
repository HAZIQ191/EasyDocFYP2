<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='patient'){
    header("Location: ../login.php");
    exit;
}

$currentPage='healthrecords';
$patientName=htmlspecialchars($_SESSION['user_name']??'Patient');
$patientEmail=htmlspecialchars($_SESSION['user_email']??'');
$patientInitial=strtoupper(substr($patientName,0,1));
$records=[];

try{
    $db=getDB();

    $stmt=$db->prepare("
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
            c.name AS clinic_name,
            a.appointment_date,
            a.appointment_time,
            d.full_name AS doctor_name
        FROM health_records hr
        LEFT JOIN clinics c ON hr.clinic_id=c.id
        LEFT JOIN appointments a ON hr.appointment_id=a.id
        LEFT JOIN doctors d ON a.doctor_id=d.id
        WHERE hr.patient_id=?
        ORDER BY hr.created_at DESC
    ");

    $stmt->execute([$_SESSION['user_id']]);
    $records=$stmt->fetchAll(PDO::FETCH_ASSOC);

}catch(Throwable $e){
    error_log('health records error: '.$e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Health Records - EasyDoc</title>
<link rel="stylesheet" href="../css/patientdashboard.css">

<style>
:root{--bg:#f6f8fb;--card:#fff;--text:#1e293b;--text2:#64748b;--border:#e2e8f0;--teal:#0a7b6c;--teal2:#0f8b7b}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);font-family:'DM Sans',sans-serif;color:var(--text)}
.page{max-width:1200px;margin:auto;padding:40px 24px}
.page-header{margin-bottom:28px}
.page-title{font-size:38px;font-family:'Playfair Display',serif;margin:0 0 8px;color:#0b2948}
.page-sub{font-size:15px;color:var(--text2);margin:0}
.table-card{background:#fff;border:1px solid var(--border);border-radius:18px;overflow:hidden;box-shadow:0 4px 18px rgba(15,23,42,.05)}
.records-table{width:100%;border-collapse:collapse}
.records-table thead{background:#f8fafc}
.records-table th{padding:17px 20px;text-align:left;font-size:12px;color:#475569;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
.records-table td{padding:18px 20px;border-top:1px solid #eef2f7;font-size:14px;vertical-align:middle}
.records-table tbody tr:hover{background:#fafdfc}
.treatment{font-weight:700;color:#0f172a}
.clinic{font-weight:600;color:var(--teal)}
.doctor{font-weight:600;color:#334155}
.date{color:#475569;white-space:nowrap}
.time{color:#64748b;white-space:nowrap}
.status{display:inline-block;padding:7px 14px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;font-weight:700}
.view-btn{border:none;background:#e6f6f3;color:#0a7b6c;padding:9px 14px;border-radius:9px;font-size:12px;font-weight:700;cursor:pointer}
.view-btn:hover{background:#0a7b6c;color:#fff}
.empty-state{padding:75px 25px;text-align:center;background:#fff}
.empty-state svg{width:75px;height:75px;fill:#cbd5e1;margin-bottom:15px}
.empty-title{font-size:22px;font-weight:700;margin-bottom:8px}
.empty-sub{color:var(--text2);font-size:14px}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}
.modal-overlay.open{display:flex}
.record-modal{width:100%;max-width:650px;max-height:90vh;overflow-y:auto;background:#fff;border-radius:22px;padding:28px;box-shadow:0 20px 50px rgba(0,0,0,.15)}
.attachment-modal{width:100%;max-width:900px;height:85vh;background:#fff;border-radius:22px;padding:20px;box-shadow:0 20px 50px rgba(0,0,0,.15);display:flex;flex-direction:column}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
.modal-head h3{margin:0;font-size:24px;color:#0f172a}
.close-btn{border:none;background:#f1f5f9;width:36px;height:36px;border-radius:50%;font-size:19px;cursor:pointer}
.record-meta{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:22px}
.meta-box{background:#f8fafc;border-radius:12px;padding:13px}
.meta-label{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:5px}
.meta-value{font-size:14px;font-weight:600;color:#1e293b}
.detail-section{margin-bottom:18px}
.detail-label{font-size:12px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:6px}
.detail-value{font-size:14px;line-height:1.7;color:#334155;white-space:pre-wrap;word-break:break-word}
.attachment-btn{display:inline-flex;align-items:center;gap:8px;margin-top:8px;border:none;background:#0a7b6c;color:#fff;padding:10px 14px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer}
.attachment-btn:hover{background:#0f8b7b}
#attachmentFrame{width:100%;height:100%;border:none;border-radius:12px;background:#f8fafc}
@media(max-width:1000px){.table-card{overflow-x:auto}.records-table{min-width:900px}}
@media(max-width:600px){.page{padding:25px 15px}.page-title{font-size:30px}.record-meta{grid-template-columns:1fr}.attachment-modal{height:82vh}}
</style>
</head>

<body>

<?php include 'includes/header.php'; ?>

<div class="page">

<div class="page-header">
<div class="page-title">My Health Records</div>
<div class="page-sub">View your completed dental treatment history and health records.</div>
</div>

<?php if(empty($records)): ?>

<div class="table-card">
<div class="empty-state">
<svg viewBox="0 0 24 24">
<path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/>
</svg>
<div class="empty-title">No Health Records Yet</div>
<div class="empty-sub">Your completed treatments and clinic records will appear here.</div>
</div>
</div>

<?php else: ?>

<div class="table-card">
<table class="records-table">
<thead>
<tr>
<th>DATE</th>
<th>CLINIC</th>
<th>DOCTOR</th>
<th>TREATMENT</th>
<th>STATUS</th>
<th>ACTION</th>
</tr>
</thead>

<tbody>

<?php foreach($records as $record): ?>

<tr>

<td class="date">
<?php echo !empty($record['created_at'])?date('d M Y',strtotime($record['created_at'])):'-'; ?>
</td>

<td class="clinic">
<?php echo htmlspecialchars($record['clinic_name']??'Unknown clinic'); ?>
</td>

<td class="doctor">
<?php echo htmlspecialchars($record['doctor_name']??'Unknown doctor'); ?>
</td>

<td class="treatment">
<?php echo htmlspecialchars($record['treatment']??'Treatment'); ?>
</td>

<td>
<span class="status">COMPLETED</span>
</td>

<td>
<button type="button" class="view-btn" onclick="openRecordModal(<?php echo (int)$record['id']; ?>)">View Record</button>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>

<?php endif; ?>

</div>


<!-- RECORD MODAL -->

<div class="modal-overlay" id="recordModal">

<div class="record-modal">

<div class="modal-head">
<h3>Health Record</h3>
<button type="button" class="close-btn" onclick="closeRecordModal()">×</button>
</div>

<div class="record-meta">

<div class="meta-box">
<div class="meta-label">Treatment</div>
<div class="meta-value" id="modalTreatment">-</div>
</div>

<div class="meta-box">
<div class="meta-label">Clinic</div>
<div class="meta-value" id="modalClinic">-</div>
</div>

<div class="meta-box">
<div class="meta-label">Doctor</div>
<div class="meta-value" id="modalDoctor">-</div>
</div>

<div class="meta-box">
<div class="meta-label">Date</div>
<div class="meta-value" id="modalDate">-</div>
</div>

</div>

<div class="detail-section">
<div class="detail-label">Appointment Time</div>
<div class="detail-value" id="modalTime">-</div>
</div>

<div class="detail-section">
<div class="detail-label">Diagnosis</div>
<div class="detail-value" id="modalDiagnosis">No diagnosis recorded.</div>
</div>

<div class="detail-section">
<div class="detail-label">Prescription</div>
<div class="detail-value" id="modalPrescription">No prescription recorded.</div>
</div>

<div class="detail-section">
<div class="detail-label">Notes</div>
<div class="detail-value" id="modalNotes">No notes.</div>
</div>

<div class="detail-section" id="modalAttachmentSection" style="display:none">
<div class="detail-label">Attachment</div>
<button type="button" class="attachment-btn" onclick="openAttachmentModal()">View Attachment</button>
</div>

</div>
</div>


<!-- ATTACHMENT MODAL -->

<div class="modal-overlay" id="attachmentModal">

<div class="attachment-modal">

<div class="modal-head">
<h3>Attachment</h3>
<button type="button" class="close-btn" onclick="closeAttachmentModal()">×</button>
</div>

<iframe id="attachmentFrame" src=""></iframe>

</div>
</div>


<script>
const HEALTH_RECORDS=<?php echo json_encode($records,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
let currentAttachment='';

function openRecordModal(id){
    const record=HEALTH_RECORDS.find(r=>Number(r.id)===Number(id));
    if(!record)return;

    document.getElementById('modalTreatment').textContent=record.treatment||'Treatment';
    document.getElementById('modalClinic').textContent=record.clinic_name||'Unknown clinic';
    document.getElementById('modalDoctor').textContent=record.doctor_name||'Unknown doctor';
    document.getElementById('modalDate').textContent=record.created_at?formatDate(record.created_at):'-';
    document.getElementById('modalTime').textContent=record.appointment_time?formatTime(record.appointment_time):'-';
    document.getElementById('modalDiagnosis').textContent=record.diagnosis||'No diagnosis recorded.';
    document.getElementById('modalPrescription').textContent=record.prescription||'No prescription recorded.';
    document.getElementById('modalNotes').textContent=record.notes||'No notes.';

    const attachmentSection=document.getElementById('modalAttachmentSection');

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

function openAttachmentModal(){
    if(!currentAttachment)return;

    document.getElementById('attachmentFrame').src='../uploads/healthrecords/'+encodeURIComponent(currentAttachment);
    document.getElementById('attachmentModal').classList.add('open');
    document.body.style.overflow='hidden';
}

function closeAttachmentModal(){
    document.getElementById('attachmentModal').classList.remove('open');
    document.getElementById('attachmentFrame').src='';
    document.body.style.overflow='';
}

function formatDate(value){
    const d=new Date(value.replace(' ','T'));
    if(isNaN(d))return value;

    return d.toLocaleDateString('en-MY',{
        day:'2-digit',
        month:'short',
        year:'numeric'
    });
}

function formatTime(value){
    if(!value)return'-';

    const d=new Date('1970-01-01T'+value);
    if(isNaN(d))return value;

    return d.toLocaleTimeString('en-MY',{
        hour:'numeric',
        minute:'2-digit',
        hour12:true
    });
}

document.getElementById('recordModal').addEventListener('click',function(e){
    if(e.target===this)closeRecordModal();
});

document.getElementById('attachmentModal').addEventListener('click',function(e){
    if(e.target===this)closeAttachmentModal();
});

document.addEventListener('keydown',function(e){
    if(e.key==='Escape'){
        if(document.getElementById('attachmentModal').classList.contains('open')){
            closeAttachmentModal();
        }else{
            closeRecordModal();
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
<?php include 'includes/ai-widget.php'; ?>
</body>
</html>