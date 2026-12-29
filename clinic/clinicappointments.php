<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='clinic'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$clinicId=(int)$_SESSION['user_id'];
$clinicName=htmlspecialchars($_SESSION['user_name']??'Clinic');
$clinicInitial=strtoupper(substr($clinicName,0,1));
$currentPage='appointments';
$pageHeading='Appointments';


/* RESCHEDULE */

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['reschedule_appointment'])){

    $appointmentId=(int)($_POST['appointment_id']??0);
    $newDate=trim($_POST['new_date']??'');
    $newTime=trim($_POST['new_time']??'');

    try{

        if(!$appointmentId||!$newDate||!$newTime){
            throw new Exception('Please select a new date and time.');
        }

        $dateObj=DateTime::createFromFormat('Y-m-d',$newDate);

        if(!$dateObj||$dateObj->format('Y-m-d')!==$newDate){
            throw new Exception('Invalid appointment date.');
        }

        $timeObj=DateTime::createFromFormat('H:i',$newTime);

        if(!$timeObj){
            throw new Exception('Invalid appointment time.');
        }

        $startTime=$timeObj->format('H:i:s');


        /* GET APPOINTMENT */

        $appointmentStmt=$db->prepare("
            SELECT
                a.*,
                c.operating_hours,
                d.full_name AS doctor_name
            FROM appointments a
            JOIN clinics c ON a.clinic_id=c.id
            LEFT JOIN doctors d ON a.doctor_id=d.id
            WHERE a.id=?
            AND a.clinic_id=?
            LIMIT 1
        ");

        $appointmentStmt->execute([
            $appointmentId,
            $clinicId
        ]);

        $appointment=$appointmentStmt->fetch(PDO::FETCH_ASSOC);

        if(!$appointment){
            throw new Exception('Appointment not found.');
        }

        if(!in_array(
            strtolower($appointment['status']),
            ['pending','approved'],
            true
        )){
            throw new Exception('Only active appointments can be rescheduled.');
        }

        if(empty($appointment['doctor_id'])){
            throw new Exception('No doctor is assigned to this appointment.');
        }


        /* DURATION */

        $duration=(int)$appointment['duration_minutes'];

        if($duration<=0){
            throw new Exception('Invalid appointment duration.');
        }


        /* END TIME */

        $startDateTime=new DateTime($newDate.' '.$startTime);
        $endDateTime=clone $startDateTime;
        $endDateTime->modify("+{$duration} minutes");
        $endTime=$endDateTime->format('H:i:s');


        /* CLINIC OPERATING HOURS */

        $hours=trim($appointment['operating_hours']??'');
        $parts=preg_split('/\s*-\s*/',$hours,2);

        if(count($parts)===2){

            $open=DateTime::createFromFormat(
                'g:i A',
                strtoupper(trim($parts[0]))
            );

            $close=DateTime::createFromFormat(
                'g:i A',
                strtoupper(trim($parts[1]))
            );

            if($open&&$close){

                if(
                    $startTime<$open->format('H:i:s')||
                    $endTime>$close->format('H:i:s')
                ){
                    throw new Exception(
                        'The selected time is outside the clinic operating hours.'
                    );
                }

            }

        }


        /* DOCTOR LEAVE */

        $leaveStmt=$db->prepare("
            SELECT id
            FROM doctor_leaves
            WHERE doctor_id=?
            AND clinic_id=?
            AND leave_date=?
            LIMIT 1
        ");

        $leaveStmt->execute([
            (int)$appointment['doctor_id'],
            $clinicId,
            $newDate
        ]);

        if($leaveStmt->fetchColumn()){
            throw new Exception(
                'The doctor is not available on the selected date.'
            );
        }


        /* DOCTOR CONFLICT */

        $conflictStmt=$db->prepare("
            SELECT id
            FROM appointments
            WHERE doctor_id=?
            AND appointment_date=?
            AND status IN('pending','approved')
            AND id<>?
            AND appointment_time<?
            AND end_time>?
            LIMIT 1
        ");

        $conflictStmt->execute([
            (int)$appointment['doctor_id'],
            $newDate,
            $appointmentId,
            $endTime,
            $startTime
        ]);

        if($conflictStmt->fetchColumn()){
            throw new Exception(
                'The selected date and time is already occupied by another appointment.'
            );
        }


        /* SAVE OLD DETAILS FOR NOTIFICATION */

        $oldDate=$appointment['appointment_date'];
        $oldTime=$appointment['appointment_time'];
        $oldEndTime=$appointment['end_time'];


        /* UPDATE */

        $updateStmt=$db->prepare("
            UPDATE appointments
            SET
                appointment_date=?,
                appointment_time=?,
                end_time=?
            WHERE id=?
            AND clinic_id=?
        ");

        $updateStmt->execute([
            $newDate,
            $startTime,
            $endTime,
            $appointmentId,
            $clinicId
        ]);


        /* RESCHEDULE NOTIFICATION */

        require_once __DIR__.'/../includes/notificationhelper.php';

        $doctorText=$appointment['doctor_name']
            ?' with Dr. '.$appointment['doctor_name']
            :'';

        $oldDateText=date(
            'd M Y',
            strtotime($oldDate)
        );

        $oldTimeText=!empty($oldTime)
            ?date('g:i A',strtotime($oldTime))
            :'';

        $newDateText=date(
            'd M Y',
            strtotime($newDate)
        );

        $newTimeText=date(
            'g:i A',
            strtotime($startTime)
        );

        $notificationMessage=
            'Your appointment'.$doctorText.
            ' has been rescheduled from '.
            $oldDateText.' at '.$oldTimeText.
            ' to '.$newDateText.' at '.$newTimeText.'.';

        createNotification(
            $db,
            (int)$appointment['patient_id'],
            $appointmentId,
            'rescheduled',
            'Appointment Rescheduled',
            $notificationMessage
        );


        $_SESSION['appointment_status_success']=
            'Appointment rescheduled successfully.';

        header("Location: clinicappointments.php");
        exit;

    }catch(Throwable $e){

        error_log(
            'clinic reschedule error: '.
            $e->getMessage()
        );

        $_SESSION['appointment_status_error']=
            $e->getMessage();

        header("Location: clinicappointments.php");
        exit;
    }
}


/* GET APPOINTMENTS */

$stmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.doctor_id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        a.patient_phone,
        a.notes,
        p.full_name AS patient_name,
        d.full_name AS doctor_name,
        c.operating_hours
    FROM appointments a
    JOIN patients p
        ON a.patient_id=p.id
    LEFT JOIN doctors d
        ON a.doctor_id=d.id
    JOIN clinics c
        ON a.clinic_id=c.id
    WHERE a.clinic_id=?
    AND a.status IN('pending','approved','rejected')
    ORDER BY
        a.created_at DESC,
        a.appointment_date DESC,
        a.appointment_time DESC,
        a.id DESC
");

$stmt->execute([$clinicId]);

$appointments=$stmt->fetchAll(PDO::FETCH_ASSOC);


/* CHECK DOCTOR AVAILABILITY */

foreach($appointments as &$appointment){

    $appointment['doctor_unavailable']=false;

    if(
        in_array(
            strtolower($appointment['status']),
            ['pending','approved'],
            true
        ) &&
        !empty($appointment['doctor_id']) &&
        !empty($appointment['appointment_date'])
    ){

        $leaveStmt=$db->prepare("
            SELECT id
            FROM doctor_leaves
            WHERE doctor_id=?
            AND clinic_id=?
            AND leave_date=?
            LIMIT 1
        ");

        $leaveStmt->execute([
            (int)$appointment['doctor_id'],
            $clinicId,
            $appointment['appointment_date']
        ]);

        if($leaveStmt->fetchColumn()){
            $appointment['doctor_unavailable']=true;
        }
    }

}

unset($appointment);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Clinic Appointments - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
.filter-card{background:#fff;border-radius:16px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(15,23,42,.05);border:1px solid #e2e8f0}
.table-toolbar{display:flex;gap:12px;align-items:center}
.search-box{flex:1;position:relative}
.search-box input{width:100%;box-sizing:border-box;padding:13px 15px 13px 42px;border:1px solid #dbe5e7;border-radius:10px;font-size:14px;background:#fff}
.search-box input:focus{outline:none;border-color:#0a7b6c}
.search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748b}
.status-filter{width:170px;padding:13px 14px;border:1px solid #dbe5e7;border-radius:10px;background:#fff;color:#334155;font-size:14px}
.status-filter:focus{outline:none;border-color:#0a7b6c}
.result-count{font-size:13px;color:#64748b;margin:0 0 12px}
.appointment-table-card{background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.05);border:1px solid #e2e8f0}
.table-wrap{overflow-x:auto}
.appointment-table-card table{width:100%;border-collapse:collapse;min-width:1250px}
.notes-cell{max-width:240px;max-height:38px;overflow:hidden;line-height:19px;word-break:break-word}
.read-more-btn{border:none;background:none;color:#0a7b6c;font-size:13px;font-weight:600;cursor:pointer;padding:5px 0 0}
.read-more-btn:hover{text-decoration:underline}
.status{display:inline-block;padding:7px 12px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase}
.pending{background:#fef3c7;color:#92400e}
.approved{background:#dcfce7;color:#166534}
.rejected{background:#fee2e2;color:#991b1b}
.not-available{display:block;margin-top:5px;font-size:11px;font-weight:600;color:#c2410c}
.action-buttons{display:flex;gap:7px;flex-wrap:wrap}
.action-btn{border:none;border-radius:8px;padding:8px 11px;font-size:12px;font-weight:600;cursor:pointer}
.approve-btn{background:#dcfce7;color:#166534}
.approve-btn:hover{background:#166534;color:#fff}
.reject-btn{background:#fee2e2;color:#991b1b}
.reject-btn:hover{background:#991b1b;color:#fff}
.reschedule-btn{background:#e0f2fe;color:#0369a1}
.reschedule-btn:hover{background:#0369a1;color:#fff}
.action-empty{color:#94a3b8}
.no-result{display:none;text-align:center;padding:40px;color:#64748b}
.alert{margin-bottom:18px;padding:13px 16px;border-radius:10px;font-size:13px}
.alert-success{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.empty-state{text-align:center;padding:70px 20px}
.empty-state h2{margin:0 0 8px;color:#0f172a}
.empty-state p{margin:0;color:#64748b}
.note-modal-overlay,.reschedule-modal-overlay,.reject-modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}
.note-modal-overlay.open,.reschedule-modal-overlay.open,.reject-modal-overlay.open{display:flex}
.note-modal{width:100%;max-width:520px;background:#fff;border-radius:20px;padding:25px;box-shadow:0 15px 40px rgba(0,0,0,.15)}
.note-modal-head,.reschedule-modal-head,.reject-modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
.note-modal-head h3,.reschedule-modal-head h3,.reject-modal-head h3{margin:0;font-size:22px;color:#0f172a}
.note-close{border:none;background:#f1f5f9;width:34px;height:34px;border-radius:50%;font-size:18px;cursor:pointer}
.note-modal-text{color:#475569;line-height:1.7;white-space:pre-wrap;max-height:400px;overflow-y:auto}
.reschedule-modal,.reject-modal{width:100%;max-width:500px;background:#fff;border-radius:20px;padding:26px;box-shadow:0 15px 40px rgba(0,0,0,.18)}
.reschedule-info,.reject-info{background:#f8fafc;border-radius:12px;padding:13px 14px;margin-bottom:18px;color:#475569;font-size:13px;line-height:1.6}
.reschedule-form-group,.reject-form-group{margin-bottom:16px}
.reschedule-label,.reject-label{display:block;margin-bottom:7px;font-size:13px;font-weight:600;color:#334155}
.reschedule-input,.reject-textarea{width:100%;box-sizing:border-box;padding:12px 13px;border:1px solid #c9dfe2;border-radius:10px;font-size:14px;color:#173b57;background:#fff}
.reschedule-input:focus,.reject-textarea:focus{outline:none;border-color:#0a7b6c}
.reject-textarea{min-height:110px;resize:vertical}
.reschedule-actions,.reject-actions{display:flex;gap:10px;margin-top:20px}
.reschedule-cancel,.reschedule-save,.reject-cancel,.reject-confirm{border:none;border-radius:10px;padding:12px 18px;font-weight:600;cursor:pointer}
.reschedule-cancel,.reject-cancel{background:#f1f5f9;color:#334155}
.reschedule-save{background:#0a7b6c;color:#fff;flex:1}
.reject-confirm{background:#dc2626;color:#fff;flex:1}
@media(max-width:700px){.table-toolbar{flex-direction:column}.search-box,.status-filter{width:100%;min-width:0}}
</style>
</head>

<body>

<div class="layout">

<?php include 'includes/sidebar.php'; ?>

<div class="main-content">

<?php include 'includes/header.php'; ?>

<div class="page-content">


<?php if(isset($_SESSION['appointment_status_success'])): ?>

<div class="alert alert-success">
<?php
echo htmlspecialchars($_SESSION['appointment_status_success']);
unset($_SESSION['appointment_status_success']);
?>
</div>

<?php endif; ?>


<?php if(isset($_SESSION['appointment_status_error'])): ?>

<div class="alert alert-error">
<?php
echo htmlspecialchars($_SESSION['appointment_status_error']);
unset($_SESSION['appointment_status_error']);
?>
</div>

<?php endif; ?>


<?php if(isset($_GET['success'])): ?>

<div class="alert alert-success">
Appointment status updated successfully.
</div>

<?php endif; ?>


<?php if(isset($_GET['error'])): ?>

<div class="alert alert-error">
Unable to update appointment status.
</div>

<?php endif; ?>


<div class="filter-card">

<div class="table-toolbar">

<div class="search-box">

<span class="search-icon">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<circle cx="11" cy="11" r="7"></circle>
<path d="m20 20-3.5-3.5"></path>
</svg>
</span>

<input type="text" id="appointmentSearch" placeholder="Search patient, phone, service or doctor...">

</div>


<select id="statusFilter" class="status-filter">
<option value="all">All Status</option>
<option value="pending">Request</option>
<option value="approved">Approved</option>
<option value="rejected">Rejected</option>
</select>

</div>

</div>


<div class="result-count" id="resultCount"></div>


<div class="appointment-table-card">

<div class="table-wrap">

<table id="appointmentTable">

<thead>
<tr>
<th>PATIENT</th>
<th>SERVICE</th>
<th>DOCTOR</th>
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


<tbody id="appointmentBody">

<?php if(count($appointments)>0): ?>

<?php foreach($appointments as $a): ?>

<?php

$status=strtolower($a['status']??'pending');

if(!in_array($status,['pending','approved','rejected'],true)){
    continue;
}

$displayStatus=$status==='pending'?'request':$status;

$searchText=strtolower(
    ($a['patient_name']??'').' '.
    ($a['patient_phone']??'').' '.
    ($a['service']??'').' '.
    ($a['doctor_name']??'')
);

?>

<tr
class="appointment-row"
data-status="<?php echo htmlspecialchars($status); ?>"
data-search="<?php echo htmlspecialchars($searchText); ?>"
>

<td class="cell-strong">
<?php echo htmlspecialchars($a['patient_name']); ?>
</td>


<td>
<?php echo htmlspecialchars($a['service']??'-'); ?>
</td>


<td>
<?php echo htmlspecialchars($a['doctor_name']??'Not assigned'); ?>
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
<?php echo htmlspecialchars($a['patient_phone']??'-'); ?>
</td>


<td>

<?php if(!empty($a['notes'])): ?>

<div class="notes-cell">
<?php echo htmlspecialchars(mb_strimwidth($a['notes'],0,90,'...')); ?>
</div>

<?php if(mb_strlen($a['notes'])>90): ?>

<button
type="button"
class="read-more-btn"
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
<?php echo strtoupper($displayStatus); ?>
</span>

<?php if($a['doctor_unavailable']): ?>
<span class="not-available">Doctor not available</span>
<?php endif; ?>

</td>


<td>

<?php if($a['doctor_unavailable']): ?>

<button
type="button"
class="action-btn reschedule-btn"
onclick='openRescheduleModal(<?php echo htmlspecialchars(json_encode([
    'id'=>(int)$a['id'],
    'patient'=>$a['patient_name'],
    'doctor'=>$a['doctor_name']??'Doctor',
    'date'=>$a['appointment_date'],
    'time'=>!empty($a['appointment_time'])?date('g:i A',strtotime($a['appointment_time'])):'-',
    'duration'=>(int)$a['duration_minutes']
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES); ?>)'
>
Reschedule
</button>


<?php elseif($status==='pending'): ?>

<div class="action-buttons">

<form action="updateappointmentstatus.php" method="POST">

<input type="hidden" name="appointment_id" value="<?php echo (int)$a['id']; ?>">
<input type="hidden" name="status" value="approved">

<button type="submit" class="action-btn approve-btn">
Approve
</button>

</form>


<button
type="button"
class="action-btn reject-btn"
onclick='openRejectModal(<?php echo htmlspecialchars(json_encode([
    'id'=>(int)$a['id'],
    'patient'=>$a['patient_name'],
    'doctor'=>$a['doctor_name']??'Doctor',
    'date'=>$a['appointment_date'],
    'time'=>!empty($a['appointment_time'])?date('g:i A',strtotime($a['appointment_time'])):'-'
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES); ?>)'
>
Reject
</button>

</div>


<?php elseif($status==='approved'): ?>

<span class="action-empty">
Waiting for doctor
</span>


<?php elseif($status==='rejected'): ?>

<span class="action-empty">
No action
</span>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="11">

<div class="empty-state">

<h2>No active appointments</h2>

<p>There are no request or approved appointments currently.</p>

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


<!-- NOTE MODAL -->

<div class="note-modal-overlay" id="noteModal">

<div class="note-modal">

<div class="note-modal-head">

<h3>Appointment Note</h3>

<button type="button" class="note-close" onclick="closeNoteModal()">
×
</button>

</div>

<div class="note-modal-text" id="noteModalText"></div>

</div>

</div>


<!-- RESCHEDULE MODAL -->

<div class="reschedule-modal-overlay" id="rescheduleModal">

<div class="reschedule-modal">

<div class="reschedule-modal-head">

<h3>Reschedule Appointment</h3>

<button type="button" class="note-close" onclick="closeRescheduleModal()">
×
</button>

</div>


<div class="reschedule-info" id="rescheduleInfo"></div>


<form method="POST">

<input type="hidden" name="reschedule_appointment" value="1">
<input type="hidden" name="appointment_id" id="rescheduleAppointmentId">


<div class="reschedule-form-group">

<label class="reschedule-label">
New Date
</label>

<input
type="date"
class="reschedule-input"
name="new_date"
id="rescheduleDate"
min="<?php echo date('Y-m-d'); ?>"
required
>

</div>


<div class="reschedule-form-group">

<label class="reschedule-label">
New Time
</label>

<input
type="time"
class="reschedule-input"
name="new_time"
id="rescheduleTime"
required
>

</div>


<div class="reschedule-actions">

<button
type="button"
class="reschedule-cancel"
onclick="closeRescheduleModal()"
>
Cancel
</button>

<button
type="submit"
class="reschedule-save"
>
Save Reschedule
</button>

</div>

</form>

</div>

</div>


<!-- REJECT MODAL -->

<div class="reject-modal-overlay" id="rejectModal">

<div class="reject-modal">

<div class="reject-modal-head">

<h3>Reject Appointment</h3>

<button
type="button"
class="note-close"
onclick="closeRejectModal()"
>
×
</button>

</div>


<div class="reject-info" id="rejectInfo"></div>


<form
method="POST"
action="updateappointmentstatus.php"
>

<input
type="hidden"
name="appointment_id"
id="rejectAppointmentId"
>

<input
type="hidden"
name="status"
value="rejected"
>


<div class="reject-form-group">

<label class="reject-label">
Reason for rejection
</label>

<textarea
name="rejection_reason"
id="rejectionReason"
class="reject-textarea"
placeholder="Enter the reason for rejecting this appointment..."
required
></textarea>

</div>


<div class="reject-actions">

<button
type="button"
class="reject-cancel"
onclick="closeRejectModal()"
>
Cancel
</button>

<button
type="submit"
class="reject-confirm"
>
Reject Appointment
</button>

</div>

</form>

</div>

</div>


<script>

const searchInput=document.getElementById('appointmentSearch');
const statusFilter=document.getElementById('statusFilter');
const rows=[...document.querySelectorAll('.appointment-row')];
const resultCount=document.getElementById('resultCount');
const noResult=document.getElementById('noResult');


function filterAppointments(){

const search=searchInput.value.trim().toLowerCase();
const status=statusFilter.value;
let visible=0;

rows.forEach(row=>{

const matchesSearch=!search||row.dataset.search.includes(search);
const matchesStatus=status==='all'||row.dataset.status===status;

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


function openNoteModal(note){

document.getElementById('noteModalText').textContent=note;
document.getElementById('noteModal').classList.add('open');
document.body.style.overflow='hidden';

}


function closeNoteModal(){

document.getElementById('noteModal').classList.remove('open');
document.body.style.overflow='';

}


function openRescheduleModal(data){

document.getElementById('rescheduleAppointmentId').value=data.id;

document.getElementById('rescheduleInfo').innerHTML=
'<strong>'+escapeHtml(data.patient)+'</strong><br>'+
'Doctor: '+escapeHtml(data.doctor)+'<br>'+
'Current: '+escapeHtml(formatDate(data.date))+
' at '+escapeHtml(data.time)+
' · '+escapeHtml(data.duration)+' min';

document.getElementById('rescheduleDate').value='';
document.getElementById('rescheduleTime').value='';

document.getElementById('rescheduleModal').classList.add('open');
document.body.style.overflow='hidden';

}


function closeRescheduleModal(){

document.getElementById('rescheduleModal').classList.remove('open');
document.body.style.overflow='';

}


function openRejectModal(data){

document.getElementById('rejectAppointmentId').value=data.id;

document.getElementById('rejectionReason').value='';

document.getElementById('rejectInfo').innerHTML=
'<strong>'+escapeHtml(data.patient)+'</strong><br>'+
'Doctor: '+escapeHtml(data.doctor)+'<br>'+
'Appointment: '+escapeHtml(formatDate(data.date))+
' at '+escapeHtml(data.time);

document.getElementById('rejectModal').classList.add('open');

document.body.style.overflow='hidden';

}


function closeRejectModal(){

document.getElementById('rejectModal').classList.remove('open');

document.body.style.overflow='';

}


function formatDate(value){

if(!value)return'-';

const date=new Date(value+'T00:00:00');

if(isNaN(date.getTime()))return value;

return date.toLocaleDateString('en-MY',{
day:'2-digit',
month:'short',
year:'numeric'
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


searchInput.addEventListener('input',filterAppointments);
statusFilter.addEventListener('change',filterAppointments);


document.getElementById('noteModal').addEventListener('click',function(e){

if(e.target===this){
closeNoteModal();
}

});


document.getElementById('rescheduleModal').addEventListener('click',function(e){

if(e.target===this){
closeRescheduleModal();
}

});


document.getElementById('rejectModal').addEventListener('click',function(e){

if(e.target===this){
closeRejectModal();
}

});


document.addEventListener('keydown',function(e){

if(e.key==='Escape'){

closeNoteModal();
closeRescheduleModal();
closeRejectModal();

}

});


filterAppointments();

</script>

</body>
</html>