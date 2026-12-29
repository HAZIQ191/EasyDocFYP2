<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='patient'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();

$stmt=$db->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.service,
        a.notes,
        a.patient_phone,
        a.created_at,
        a.clinic_id,
        c.name AS clinic_name,
        c.operating_hours,
        d.full_name AS doctor_name
    FROM appointments a
    JOIN clinics c ON a.clinic_id=c.id
    LEFT JOIN doctors d ON a.doctor_id=d.id
    WHERE a.patient_id=?
    AND a.status IN('pending','approved')
    ORDER BY a.created_at DESC,a.appointment_date DESC,a.appointment_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$appointments=$stmt->fetchAll(PDO::FETCH_ASSOC);

$editData=[];

foreach($appointments as $a){
    $svcStmt=$db->prepare("
        SELECT id,service_name,duration_minutes
        FROM clinic_services
        WHERE clinic_id=?
        ORDER BY service_name
    ");
    $svcStmt->execute([(int)$a['clinic_id']]);
    $clinicServices=$svcStmt->fetchAll(PDO::FETCH_ASSOC);

    $selStmt=$db->prepare("
        SELECT clinic_service_id
        FROM appointment_services
        WHERE appointment_id=?
    ");
    $selStmt->execute([(int)$a['id']]);
    $selectedIds=array_map('intval',$selStmt->fetchAll(PDO::FETCH_COLUMN));

    if(!$selectedIds&&!empty($a['service'])){
        foreach(explode(',',$a['service']) as $oldService){
            $oldService=trim($oldService);
            foreach($clinicServices as $cs){
                if($cs['service_name']===$oldService){
                    $selectedIds[]=(int)$cs['id'];
                }
            }
        }
    }

    $editData[$a['id']]=[
        'id'=>(int)$a['id'],
        'clinic_id'=>(int)$a['clinic_id'],
        'clinic_name'=>$a['clinic_name'],
        'operating_hours'=>$a['operating_hours'],
        'date'=>$a['appointment_date'],
        'time'=>date('g:i A',strtotime($a['appointment_time'])),
        'phone'=>$a['patient_phone']??'',
        'notes'=>$a['notes']??'',
        'selected_services'=>array_values(array_unique($selectedIds)),
        'services'=>$clinicServices
    ];
}

$patientName=htmlspecialchars($_SESSION['user_name']??'Patient');
$patientEmail=htmlspecialchars($_SESSION['user_email']??'');
$patientInitial=strtoupper(substr($patientName,0,1));
$currentPage='appointments';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Appointments - EasyDoc</title>
<link rel="stylesheet" href="../css/patientdashboard.css">
<style>
.container{padding:40px}
.top-header{    display:block;    margin-bottom:34px;}
.page-title{    font-family:'Fraunces',Georgia,serif;    font-size:32px;    font-weight:500;    color:#0b2948;    line-height:1.15;    margin:0 0 10px;}
.page-subtitle{    color:#54708c;    font-size:14px;    margin:0;}
.table-wrapper{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.06)}
table{width:100%;border-collapse:collapse}
thead{background:#f8fafc}
th{padding:20px;text-align:left;font-size:13px;color:#475569;font-weight:600}
td{padding:20px;border-top:1px solid #f1f5f9;font-size:14px;color:#0f172a;vertical-align:top}
.status{padding:8px 14px;border-radius:999px;font-size:12px;font-weight:bold;text-transform:uppercase;display:inline-block}
.request{background:#fef3c7;color:#92400e}
.approved{background:#dcfce7;color:#166534}
.empty-state{padding:80px 20px;text-align:center}
.empty-state h2{font-size:30px;color:#0f172a;margin-bottom:12px}
.empty-state p{color:#64748b}
.book-btn{display:inline-block;margin-top:22px;background:#0a7b6c;color:#fff;text-decoration:none;padding:13px 24px;border-radius:10px}
.action-group{display:flex;gap:8px}
.action-btn{width:40px;height:40px;border:none;border-radius:10px;display:flex;align-items:center;justify-content:center;cursor:pointer}
.edit-btn{background:#e0f2fe;color:#0369a1}
.edit-btn:hover{background:#0369a1;color:#fff}
.delete-btn{background:#fee2e2;color:#dc2626}
.delete-btn:hover{background:#dc2626;color:#fff}
.disabled-btn{background:#f3f4f6;color:#9ca3af;cursor:not-allowed}
.cancel-action-btn{background:#fee2e2;color:#dc2626}
.cancel-action-btn:hover{background:#dc2626;color:#fff}
.cancel-modal{width:100%;max-width:520px;padding:30px}
.cancel-modal p{color:#64748b;margin-bottom:14px}
.cancel-reason-options{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.cancel-reason-option{border:1px solid #d8e6e8;background:#fff;color:#214b67;border-radius:9px;padding:9px 12px;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s}
.cancel-reason-option:hover{background:#f3faf8;border-color:#0a7b6c;color:#0a7b6c}
.cancel-reason-option.selected{background:#eaf6f5;border-color:#0a7b6c;color:#0a7b6c}
.cancel-reason{width:100%;min-height:120px;box-sizing:border-box;border:1px solid #c9dfe2;border-radius:10px;padding:12px 13px;font-size:14px;color:#173b57;resize:vertical}
.cancel-reason:focus{outline:none;border-color:#0a7b6c}
.cancel-error{display:none;background:#fee2e2;color:#991b1b;border-radius:9px;padding:10px 12px;font-size:13px;margin-bottom:15px}
.cancel-actions{display:flex;gap:12px;margin-top:20px}
.cancel-close,.cancel-confirm{flex:1;border:none;padding:13px;border-radius:12px;font-weight:600;cursor:pointer}
.cancel-close{background:#f1f5f9;color:#334155}
.cancel-confirm{background:#dc2626;color:#fff}
.cancel-confirm:disabled{opacity:.6;cursor:not-allowed}
.note-preview{max-width:260px;max-height:38px;overflow:hidden;line-height:19px;word-break:break-word}
.read-more-btn{border:none;background:none;color:#0a7b6c;font-size:13px;font-weight:600;cursor:pointer;padding:5px 0 0}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}
.modal-overlay.open{display:flex}
.note-modal,.edit-modal,.delete-modal,.cancel-modal{background:#fff;border-radius:20px;box-shadow:0 15px 40px rgba(0,0,0,.15)}
.note-modal{width:100%;max-width:520px;padding:25px}
.edit-modal{width:100%;max-width:720px;max-height:90vh;overflow-y:auto;padding:28px}
.delete-modal{width:100%;max-width:420px;padding:30px;text-align:center}
.modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}
.modal-head h3{margin:0;color:#0f172a;font-size:22px}
.close-btn{border:none;background:#f1f5f9;width:34px;height:34px;border-radius:50%;font-size:18px;cursor:pointer}
.note-modal-text{color:#475569;line-height:1.7;white-space:pre-wrap;max-height:400px;overflow-y:auto}
.edit-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.edit-group{margin-bottom:18px}
.edit-label{display:block;margin-bottom:7px;font-size:14px;font-weight:600;color:#334155}
.edit-input,.edit-textarea{width:100%;box-sizing:border-box;border:1px solid #c9dfe2;border-radius:10px;padding:12px 13px;font-size:14px;color:#173b57}
.edit-input:focus,.edit-textarea:focus{outline:none;border-color:#0a7b6c}
.edit-textarea{min-height:110px;resize:vertical}
.service-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
.service-option{display:flex;gap:8px;align-items:center;border:1px solid #d8e6e8;border-radius:9px;padding:9px;cursor:pointer;font-size:13px}
.service-option:hover{background:#f3faf8}
.edit-slots{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
.edit-slot{border:1px solid #c9dfe2;background:#fff;color:#214b67;border-radius:9px;padding:10px;text-align:center;cursor:pointer;font-size:13px}
.edit-slot.selected{background:#0a7b6c;color:#fff;border-color:#0a7b6c}
.edit-slot.unavailable{opacity:.4;background:#f1f5f9;cursor:not-allowed}
.edit-actions{display:flex;gap:10px;margin-top:20px}
.edit-cancel,.edit-save{border:none;border-radius:10px;padding:12px 18px;font-weight:600;cursor:pointer}
.edit-cancel{background:#f1f5f9;color:#334155}
.edit-save{background:#0a7b6c;color:#fff;flex:1}
.edit-error{display:none;background:#fee2e2;color:#991b1b;border-radius:9px;padding:10px 12px;font-size:13px;margin-bottom:15px}
.delete-icon{width:75px;height:75px;margin:0 auto 18px;border-radius:50%;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center}
.delete-modal h3{color:#0f172a;margin-bottom:10px}
.delete-modal p{color:#64748b;margin-bottom:25px}
.delete-actions{display:flex;gap:12px}
.cancel-btn,.confirm-btn{flex:1;border:none;padding:13px;border-radius:12px;font-weight:600;cursor:pointer}
.cancel-btn{background:#f1f5f9;color:#334155}
.confirm-btn{background:#dc2626;color:#fff}
@media(max-width:1100px){.table-wrapper{overflow-x:auto}}
@media(max-width:700px){.container{padding:20px}.edit-row,.service-grid{grid-template-columns:1fr}.edit-slots{grid-template-columns:repeat(2,1fr)}}
</style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="container">

<div class="top-header">
<div>
<h2 class="page-title">My Appointments</h2>
<p class="page-subtitle">Track your active appointment requests and approved bookings.</p>
</div>
</div>

<div class="table-wrapper">
<table>
<thead>
<tr>
<th>CLINIC</th>
<th>SERVICE</th>
<th>DOCTOR</th>
<th>DATE</th>
<th>TIME</th>
<th>PHONE</th>
<th>NOTES</th>
<th>STATUS</th>
<th>ACTION</th>
</tr>
</thead>

<tbody>

<?php if(count($appointments)>0): ?>

<?php foreach($appointments as $a): ?>

<?php $status=$a['status']==='pending'?'request':'approved'; ?>

<tr>

<td><?php echo htmlspecialchars($a['clinic_name']); ?></td>

<td><?php echo htmlspecialchars($a['service']??'No service'); ?></td>

<td><?php echo htmlspecialchars($a['doctor_name']??'Not assigned'); ?></td>

<td><?php echo htmlspecialchars($a['appointment_date']); ?></td>

<td><?php echo htmlspecialchars(date('g:i A',strtotime($a['appointment_time']))); ?></td>

<td><?php echo htmlspecialchars($a['patient_phone']??'No phone'); ?></td>

<td>

<?php if(!empty($a['notes'])): ?>

<div class="note-preview">
<?php echo htmlspecialchars($a['notes']); ?>
</div>

<?php if(mb_strlen($a['notes'])>80): ?>

<button
type="button"
class="read-more-btn"
onclick='openNoteModal(<?php echo json_encode($a["notes"],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>)'
>
Read more
</button>

<?php endif; ?>

<?php else: ?>

No notes

<?php endif; ?>

</td>

<td>
<span class="status <?php echo $status; ?>">
<?php echo strtoupper($status); ?>
</span>
</td>

<td>

<div class="action-group">

<?php if($a['status']==='pending'): ?>

<button
type="button"
class="action-btn edit-btn"
title="Edit"
onclick="openEditModal(<?php echo (int)$a['id']; ?>)"
>
<svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 -960 960 960" fill="currentColor">
<path d="M200-200h57l391-391-57-57-391 391v57Zm-40 80v-193l488-488q12-12 27-18t31-6q16 0 31 6t27 18l57 57q12 12 18 27t6 31q0 16-6 31t-18 27L333-120H160Zm591-534-57-57 57 57ZM400-400Z"/>
</svg>
</button>

<button
type="button"
class="action-btn delete-btn"
title="Delete"
onclick="openDeleteModal(<?php echo (int)$a['id']; ?>)"
>
<svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 -960 960 960" fill="currentColor">
<path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/>
</svg>
</button>

<?php else: ?>

<button
type="button"
class="action-btn cancel-action-btn"
title="Cancel appointment"
onclick="openCancelModal(<?php echo (int)$a['id']; ?>)"
>
<svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 -960 960 960" fill="currentColor">
<path d="m256-200-56-56 224-224-224-224 56-56 224 224 224-224 56 56-224 224 224 224-56 56-224-224-224 224Z"/>
</svg>
</button>

<?php endif; ?>

</div>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="9">

<div class="empty-state">

<h2>No active appointments</h2>

<p>Completed appointments can be viewed in your Health Records.</p>

<a href="patientdashboard.php" class="book-btn">
Book Appointment
</a>

</div>

</td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

</div>

<!-- NOTE MODAL -->
<div class="modal-overlay" id="noteModal">

<div class="note-modal">

<div class="modal-head">
<h3>Appointment Note</h3>
<button type="button" class="close-btn" onclick="closeNoteModal()">×</button>
</div>

<div class="note-modal-text" id="noteModalText"></div>

</div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">

<div class="edit-modal">

<div class="modal-head">
<h3>Edit Appointment Request</h3>
<button type="button" class="close-btn" onclick="closeEditModal()">×</button>
</div>

<div class="edit-error" id="editError"></div>

<form id="editForm">

<input type="hidden" id="editAppointmentId" name="appointment_id">
<input type="hidden" id="editTime" name="appointment_time">

<div class="edit-row">

<div class="edit-group">
<label class="edit-label">Clinic</label>
<input class="edit-input" id="editClinic" readonly>
</div>

<div class="edit-group">
<label class="edit-label">Phone Number</label>
<input class="edit-input" id="editPhone" name="patient_phone">
</div>

</div>

<div class="edit-group">
<label class="edit-label">Service Type</label>
<div class="service-grid" id="editServices"></div>
</div>

<div class="edit-row">

<div class="edit-group">
<label class="edit-label">Appointment Date</label>
<input class="edit-input" type="date" id="editDate" name="appointment_date">
</div>

<div class="edit-group">
<label class="edit-label">Doctor</label>
<input class="edit-input" id="editDoctor" value="Assigned by system" readonly>
</div>

</div>

<div class="edit-group">

<label class="edit-label">
Preferred Time Slot
</label>

<div class="edit-slots" id="editSlots"></div>

</div>

<div class="edit-group">

<label class="edit-label">
Notes / Symptoms
</label>

<textarea
class="edit-textarea"
id="editNotes"
name="notes"
></textarea>

</div>

<div class="edit-actions">

<button
type="button"
class="edit-cancel"
onclick="closeEditModal()"
>
Cancel
</button>

<button
type="submit"
class="edit-save"
>
Save Changes
</button>

</div>

</form>

</div>

</div>

<!-- DELETE MODAL -->
<div class="modal-overlay" id="deleteModal">

<div class="delete-modal">

<div class="delete-icon">

<svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 -960 960 960" fill="currentColor">
<path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Z"/>
</svg>

</div>

<h3>Delete Appointment?</h3>

<p>Are you sure you want to delete this appointment request?</p>

<form action="deleteappointment.php" method="POST">

<input
type="hidden"
name="appointment_id"
id="deleteAppointmentId"
>

<div class="delete-actions">

<button
type="button"
class="cancel-btn"
onclick="closeDeleteModal()"
>
Cancel
</button>

<button
type="submit"
class="confirm-btn"
>
Delete
</button>

</div>

</form>

</div>

</div>

<!-- CANCEL MODAL -->
<div class="modal-overlay" id="cancelModal">
<div class="cancel-modal">
<div class="modal-head">
<h3>Cancel Appointment?</h3>
<button type="button" class="close-btn" onclick="closeCancelModal()">×</button>
</div>
<p>Please tell us why you want to cancel this approved appointment.</p>
<div class="cancel-error" id="cancelError"></div>
<input type="hidden" id="cancelAppointmentId">
<div class="cancel-reason-options">
<button type="button" class="cancel-reason-option" onclick="selectCancelReason(this,'I need to reschedule my appointment.')">Need to reschedule</button>
<button type="button" class="cancel-reason-option" onclick="selectCancelReason(this,'I found another clinic.')">Found another clinic</button>
<button type="button" class="cancel-reason-option" onclick="selectCancelReason(this,'The appointment is no longer needed.')">Appointment no longer needed</button>
<button type="button" class="cancel-reason-option" onclick="selectCancelReason(this,'I am unable to attend the appointment.')">Unable to attend</button>
<button type="button" class="cancel-reason-option" onclick="selectCancelReason(this,'My schedule has changed.')">Schedule changed</button>
</div>
<textarea id="cancelReason" class="cancel-reason" maxlength="1000" placeholder="Enter your cancellation reason..."></textarea>
<div class="cancel-actions">
<button type="button" class="cancel-close" onclick="closeCancelModal()">Keep Appointment</button>
<button type="button" class="cancel-confirm" id="cancelConfirmBtn" onclick="submitCancellation()">Cancel Appointment</button>
</div>
</div>
</div>

<script>
const EDIT_DATA=<?php echo json_encode($editData,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
let currentEditId=null;
let currentEditData=null;

function openNoteModal(note){
    document.getElementById('noteModalText').textContent=note;
    document.getElementById('noteModal').classList.add('open');
}

function closeNoteModal(){
    document.getElementById('noteModal').classList.remove('open');
}

function openEditModal(id){
    currentEditId=id;
    currentEditData=EDIT_DATA[id];

    if(!currentEditData)return;

    document.getElementById('editAppointmentId').value=id;
    document.getElementById('editClinic').value=currentEditData.clinic_name;
    document.getElementById('editPhone').value=currentEditData.phone||'';
    document.getElementById('editDate').value=currentEditData.date;
    document.getElementById('editTime').value=currentEditData.time;
    document.getElementById('editNotes').value=currentEditData.notes||'';
    document.getElementById('editError').style.display='none';

    const serviceBox=document.getElementById('editServices');

    serviceBox.innerHTML=currentEditData.services.map(service=>`
        <label class="service-option">
            <input
                type="checkbox"
                name="services[]"
                value="${service.id}"
                ${currentEditData.selected_services.includes(Number(service.id))?'checked':''}
                onchange="loadEditAvailability()"
            >
            <span>${escapeHtml(service.service_name)}</span>
        </label>
    `).join('');

    document.getElementById('editDate').onchange=loadEditAvailability;

    document.getElementById('editModal').classList.add('open');
    document.body.style.overflow='hidden';

    loadEditAvailability();
}

function closeEditModal(){
    document.getElementById('editModal').classList.remove('open');
    document.body.style.overflow='';
}

function loadEditAvailability(){

    if(!currentEditData)return;

    const date=document.getElementById('editDate').value;

    const services=[...document.querySelectorAll('#editServices input:checked')].map(x=>{
        const service=currentEditData.services.find(
            s=>Number(s.id)===Number(x.value)
        );

        return{
            name:service?.service_name||'',
            duration:Number(service?.duration_minutes||0)
        };
    });

    if(!date||!services.length){
        document.getElementById('editSlots').innerHTML='';
        return;
    }

const url=
    'getavailability.php?clinic_id='+
    encodeURIComponent(currentEditData.clinic_id)+
    '&date='+
    encodeURIComponent(date)+
    '&appointment_id='+
    encodeURIComponent(currentEditData.id)+
    '&services_json='+
    encodeURIComponent(JSON.stringify(services));

    fetch(url)
        .then(res=>res.json())
        .then(data=>{

            const box=document.getElementById('editSlots');
            const slots=data.slots||[];

            if(!slots.length){
                box.innerHTML='<div style="color:#64748b;font-size:13px;">No available time slots.</div>';
                document.getElementById('editTime').value='';
                return;
            }

            box.innerHTML=slots.map(slot=>{

                const selected=
                    slot.time===
                    document.getElementById('editTime').value;

                return`
                    <button
                        type="button"
                        class="edit-slot ${slot.available?'':'unavailable'} ${selected?'selected':''}"
                        ${slot.available?'onclick="selectEditTime(this)" disabled':''}
                        data-time="${slot.time}"
                    >
                        ${slot.time}
                    </button>
                `;

            }).join('');

            box.querySelectorAll('.edit-slot').forEach(btn=>{
                if(!btn.classList.contains('unavailable')){
                    btn.disabled=false;
                }
            });

            const currentSelected=
                slots.find(
                    s=>
                    s.time===
                    document.getElementById('editTime').value&&
                    s.available
                );

            if(!currentSelected){
                document.getElementById('editTime').value='';
            }

        })
        .catch(()=>{
            document.getElementById('editSlots').innerHTML=
                '<div style="color:#991b1b;font-size:13px;">Unable to load availability.</div>';
        });
}

function selectEditTime(button){
    document.querySelectorAll('.edit-slot').forEach(x=>x.classList.remove('selected'));
    button.classList.add('selected');
    document.getElementById('editTime').value=button.dataset.time;
}

document.getElementById('editForm').addEventListener('submit',function(e){

    e.preventDefault();

    const checked=[
        ...document.querySelectorAll('#editServices input:checked')
    ];

    if(!checked.length){
        showEditError('Please select at least one service.');
        return;
    }

    if(!document.getElementById('editTime').value){
        showEditError('Please select a time slot.');
        return;
    }

    const formData=new FormData(this);

    fetch('editappointment.php',{
        method:'POST',
        body:formData
    })
    .then(res=>res.json())
    .then(data=>{

        if(!data.success){
            showEditError(
                data.message||
                'Unable to update appointment.'
            );
            return;
        }

        closeEditModal();
        window.location.reload();

    })
    .catch(()=>{
        showEditError('Server error. Please try again.');
    });
});

function showEditError(message){
    const el=document.getElementById('editError');
    el.textContent=message;
    el.style.display='block';
}

function openDeleteModal(id){
    document.getElementById('deleteAppointmentId').value=id;
    document.getElementById('deleteModal').classList.add('open');
}

function closeDeleteModal(){
    document.getElementById('deleteModal').classList.remove('open');
}

function openCancelModal(id){
    document.getElementById('cancelAppointmentId').value=id;
    document.getElementById('cancelReason').value='';
    document.getElementById('cancelError').style.display='none';
    document.getElementById('cancelConfirmBtn').disabled=false;
    document.querySelectorAll('.cancel-reason-option').forEach(button=>button.classList.remove('selected'));
    document.getElementById('cancelModal').classList.add('open');
    document.body.style.overflow='hidden';
}

function selectCancelReason(button,reason){
    document.querySelectorAll('.cancel-reason-option').forEach(item=>item.classList.remove('selected'));
    button.classList.add('selected');
    document.getElementById('cancelReason').value=reason;
}

function closeCancelModal(){
    document.getElementById('cancelModal').classList.remove('open');
    document.body.style.overflow='';
}

function submitCancellation(){
    const appointmentId=document.getElementById('cancelAppointmentId').value;
    const reason=document.getElementById('cancelReason').value.trim();
    const errorEl=document.getElementById('cancelError');
    const confirmBtn=document.getElementById('cancelConfirmBtn');

    errorEl.style.display='none';

    if(!appointmentId){
        errorEl.textContent='Invalid appointment.';
        errorEl.style.display='block';
        return;
    }

    if(!reason){
        errorEl.textContent='Please provide a reason for cancellation.';
        errorEl.style.display='block';
        document.getElementById('cancelReason').focus();
        return;
    }

    confirmBtn.disabled=true;

    const formData=new URLSearchParams();
    formData.append('appointment_id',appointmentId);
    formData.append('cancellation_reason',reason);

    fetch('cancelappointment.php',{
        method:'POST',
        headers:{
            'Content-Type':'application/x-www-form-urlencoded',
            'Accept':'application/json'
        },
        body:formData.toString()
    })
    .then(res=>res.json())
    .then(data=>{
        if(!data.success){
            errorEl.textContent=data.message||'Unable to cancel appointment.';
            errorEl.style.display='block';
            confirmBtn.disabled=false;
            return;
        }

        closeCancelModal();
        window.location.reload();
    })
    .catch(()=>{
        errorEl.textContent='Server error. Please try again.';
        errorEl.style.display='block';
        confirmBtn.disabled=false;
    });
}

function escapeHtml(value){
    return String(value)
        .replaceAll('&','&amp;')
        .replaceAll('<','&lt;')
        .replaceAll('>','&gt;')
        .replaceAll('"','&quot;')
        .replaceAll("'","&#039;");
}

document.getElementById('noteModal').addEventListener('click',e=>{
    if(e.target===e.currentTarget)closeNoteModal();
});

document.getElementById('editModal').addEventListener('click',e=>{
    if(e.target===e.currentTarget)closeEditModal();
});

document.getElementById('deleteModal').addEventListener('click',e=>{
    if(e.target===e.currentTarget)closeDeleteModal();
});

document.getElementById('cancelModal').addEventListener('click',e=>{
    if(e.target===e.currentTarget)closeCancelModal();
});

document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){
        closeNoteModal();
        closeEditModal();
        closeDeleteModal();
        closeCancelModal();
    }
});
</script>
<?php include 'includes/ai-widget.php'; ?>
<?php include 'includes/footer.php'; ?>

</body>
</html>