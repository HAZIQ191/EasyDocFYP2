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
$currentPage='doctorleave';
$pageHeading='Doctor Leave';

$message='';
$messageType='';


/* =========================
   ADD LEAVE
========================= */

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['add_leave'])){

    $doctorId=(int)($_POST['doctor_id']??0);
    $leaveDate=trim($_POST['leave_date']??'');
    $leaveType=trim($_POST['leave_type']??'');
    $reason=trim($_POST['reason']??'');

    $allowedLeaveTypes=[
        'MC',
        'Leave',
        'Emergency Leave',
        'Annual Leave',
        'Unpaid Leave',
        'Maternity Leave',
        'Paternity Leave',
        'Other'
    ];

    if(!$doctorId||!$leaveDate||!in_array($leaveType,$allowedLeaveTypes,true)){

        $message='Please complete all required information.';
        $messageType='error';

    }else{

        try{

            $dateObj=DateTime::createFromFormat(
                'Y-m-d',
                $leaveDate
            );

            if(
                !$dateObj||
                $dateObj->format('Y-m-d')!==$leaveDate
            ){
                throw new Exception(
                    'Invalid leave date.'
                );
            }


            /* DOCTOR MUST BELONG TO THIS CLINIC */

            $doctorCheck=$db->prepare("
                SELECT id,full_name
                FROM doctors
                WHERE id=?
                AND clinic_id=?
                AND is_active=1
                LIMIT 1
            ");

            $doctorCheck->execute([
                $doctorId,
                $clinicId
            ]);

            $doctor=$doctorCheck->fetch(
                PDO::FETCH_ASSOC
            );


            if(!$doctor){
                throw new Exception(
                    'Invalid doctor selected.'
                );
            }


            /* PREVENT DUPLICATE LEAVE */

            $duplicate=$db->prepare("
                SELECT id
                FROM doctor_leaves
                WHERE doctor_id=?
                AND clinic_id=?
                AND leave_date=?
                LIMIT 1
            ");

            $duplicate->execute([
                $doctorId,
                $clinicId,
                $leaveDate
            ]);


            if($duplicate->fetchColumn()){
                throw new Exception(
                    'This doctor already has leave on the selected date.'
                );
            }


            /* SAVE */

            $insert=$db->prepare("
                INSERT INTO doctor_leaves(
                    doctor_id,
                    clinic_id,
                    leave_date,
                    leave_type,
                    reason
                )
                VALUES(?,?,?,?,?)
            ");

            $insert->execute([
                $doctorId,
                $clinicId,
                $leaveDate,
                $leaveType,
                $reason
            ]);


            header(
                "Location: doctorleave.php?success=added"
            );

            exit;

        }catch(Throwable $e){

            error_log(
                'doctor leave error: '.
                $e->getMessage()
            );

            $message=$e->getMessage();
            $messageType='error';
        }
    }
}


/* =========================
   DELETE LEAVE
========================= */

if(
    $_SERVER['REQUEST_METHOD']==='POST'&&
    isset($_POST['delete_leave'])
){

    $leaveId=(int)(
        $_POST['leave_id']??0
    );


    if($leaveId>0){

        try{

            $delete=$db->prepare("
                DELETE FROM doctor_leaves
                WHERE id=?
                AND clinic_id=?
            ");

            $delete->execute([
                $leaveId,
                $clinicId
            ]);


            header(
                "Location: doctorleave.php?success=deleted"
            );

            exit;

        }catch(Throwable $e){

            error_log(
                'delete doctor leave error: '.
                $e->getMessage()
            );
        }
    }


    header(
        "Location: doctorleave.php"
    );

    exit;
}


/* =========================
   SUCCESS MESSAGE
========================= */

if(isset($_GET['success'])){

    if($_GET['success']==='added'){

        $message=
            'Doctor leave added successfully.';

        $messageType='success';

    }elseif($_GET['success']==='deleted'){

        $message=
            'Doctor leave deleted successfully.';

        $messageType='success';
    }
}


/* =========================
   GET DOCTORS
========================= */

$doctorStmt=$db->prepare("
    SELECT
        id,
        full_name,
        email
    FROM doctors
    WHERE clinic_id=?
    AND is_active=1
    ORDER BY full_name ASC
");

$doctorStmt->execute([
    $clinicId
]);

$doctors=$doctorStmt->fetchAll(
    PDO::FETCH_ASSOC
);


/* =========================
   GET LEAVES
========================= */

$leaveStmt=$db->prepare("
    SELECT
        dl.id,
        dl.leave_date,
        dl.leave_type,
        dl.reason,
        d.full_name AS doctor_name
    FROM doctor_leaves dl
    JOIN doctors d
        ON dl.doctor_id=d.id
    WHERE dl.clinic_id=?
    ORDER BY
        dl.leave_date DESC,
        dl.id DESC
");

$leaveStmt->execute([
    $clinicId
]);

$leaves=$leaveStmt->fetchAll(
    PDO::FETCH_ASSOC
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width,initial-scale=1.0"
>

<title>
Doctor Leave - EasyDoc
</title>

<link
rel="stylesheet"
href="../css/clinicdashboard.css"
>

<style>

/* =========================
   PAGE
========================= */

.leave-page{
    width:100%;
}


/* =========================
   ALERT
========================= */

.alert{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:13px 16px;
    border-radius:11px;
    margin-bottom:18px;
    font-size:13px;
    font-weight:600;
}

.alert-success{
    background:#f0fdf4;
    border:1px solid #bbf7d0;
    color:#166534;
}

.alert-error{
    background:#fef2f2;
    border:1px solid #fecaca;
    color:#991b1b;
}


/* =========================
   MAIN TABLE CARD
========================= */

.leave-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
}


/* =========================
   TABLE HEADER
========================= */

.leave-card-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    padding:18px 20px;
    border-bottom:1px solid #eef2f7;
}

.leave-title-area{
    min-width:0;
}

.leave-title{
    margin:0;
    font-size:18px;
    font-weight:800;
    color:#172033;
}

.leave-subtitle{
    margin:5px 0 0;
    font-size:12px;
    color:#64748b;
}


/* =========================
   HEADER ACTIONS
========================= */

.header-actions{
    display:flex;
    align-items:center;
    gap:10px;
}

.search-box{
    position:relative;
    width:230px;
}

.search-box svg{
    position:absolute;
    left:12px;
    top:50%;
    transform:translateY(-50%);
    width:16px;
    height:16px;
    color:#94a3b8;
    pointer-events:none;
}

.search-input{
    width:100%;
    box-sizing:border-box;
    height:38px;
    padding:0 12px;
    border:1px solid #dbe3e8;
    border-radius:9px;
    background:#fff;
    color:#334155;
    font-size:12px;
}

.search-input:focus{
    outline:none;
    border-color:#94a3b8;
    box-shadow:0 0 0 3px rgba(148,163,184,.10);
}

.search-input::placeholder{
    color:#94a3b8;
}


/* =========================
   ADD BUTTON
========================= */

.add-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    height:38px;
    padding:0 15px;
    border:none;
    border-radius:9px;
    background:#087f70;
    color:#fff;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
    transition:.15s ease;
    white-space:nowrap;
}

.add-btn:hover{
    background:#066b5f;
}

.add-icon{
    font-size:16px;
    line-height:1;
}


/* =========================
   TABLE
========================= */

.table-wrap{
    width:100%;
    overflow-x:auto;
}

.leave-table{
    width:100%;
    min-width:760px;
    border-collapse:collapse;
    table-layout:fixed;
}

.leave-table thead{
    background:#f8fafc;
}

.leave-table th{
    padding:12px 18px;
    text-align:left;
    border-bottom:1px solid #e8edf2;
    color:#64748b;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.04em;
    white-space:nowrap;
}

.leave-table td{
    padding:14px 18px;
    border-bottom:1px solid #eef2f7;
    color:#334155;
    font-size:13px;
    vertical-align:middle;
}

.leave-table tbody tr{
    transition:.12s ease;
}

.leave-table tbody tr:hover{
    background:#fafcfd;
}

.leave-table tbody tr:last-child td{
    border-bottom:none;
}


/* =========================
   COLUMN WIDTH
========================= */

.col-doctor{
    width:24%;
}

.col-date{
    width:18%;
}

.col-type{
    width:14%;
}

.col-reason{
    width:30%;
}

.col-action{
    width:14%;
}


/* =========================
   DOCTOR
========================= */

.doctor-name{
    display:flex;
    align-items:center;
    gap:10px;
    font-weight:700;
    color:#172033;
}

.doctor-avatar{
    width:32px;
    height:32px;
    flex-shrink:0;
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#e8f5f2;
    color:#087f70;
    font-size:11px;
    font-weight:800;
}

.doctor-name-text{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}


/* =========================
   DATE
========================= */

.date-main{
    color:#334155;
    font-weight:600;
}

.date-day{
    color:#64748b;
    font-size:11px;
    margin-top:2px;
}


/* =========================
   TYPE BADGE
========================= */

.type-badge{
    display:inline-flex;
    align-items:center;
    padding:5px 9px;
    border-radius:7px;
    font-size:10px;
    font-weight:800;
    letter-spacing:.02em;
}

.type-mc{
    background:#f1f5f9;
    color:#475569;
}

.type-leave{
    background:#f8fafc;
    color:#475569;
    border:1px solid #e2e8f0;
}


/* =========================
   REASON
========================= */

.reason-cell{
    max-width:280px;
    color:#64748b!important;
}

.reason-text{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.no-reason{
    color:#94a3b8;
    font-style:italic;
}


/* =========================
   DELETE BUTTON
========================= */

.action-cell{
    text-align:right;
}

.delete-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    border:1px solid #fecaca;
    background:#fef2f2;
    color:#dc2626;
    border-radius:8px;
    padding:7px 10px;
    font-size:11px;
    font-weight:700;
    cursor:pointer;
    transition:.15s ease;
}

.delete-btn:hover{
    background:#fee2e2;
    border-color:#fca5a5;
    color:#b91c1c;
}

.delete-icon{
    font-size:12px;
}


/* =========================
   EMPTY STATE
========================= */

.empty-state{
    padding:65px 20px;
    text-align:center;
}

.empty-icon{
    width:48px;
    height:48px;
    margin:0 auto 13px;
    border-radius:12px;
    background:#f1f5f9;
    color:#94a3b8;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
}

.empty-title{
    margin:0;
    color:#334155;
    font-size:14px;
    font-weight:700;
}

.empty-text{
    margin:5px 0 0;
    color:#94a3b8;
    font-size:12px;
}


/* =========================
   TABLE FOOTER
========================= */

.table-footer{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:12px 18px;
    border-top:1px solid #eef2f7;
    background:#fcfdfe;
    color:#94a3b8;
    font-size:11px;
}

.record-count{
    font-weight:600;
}


/* =========================
   MODAL OVERLAY
========================= */

.modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.42);
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
    z-index:9999;
    backdrop-filter:blur(2px);
}

.modal-overlay.open{
    display:flex;
}


/* =========================
   MODAL
========================= */

.leave-modal{
    width:100%;
    max-width:480px;
    background:#fff;
    border-radius:18px;
    box-shadow:0 20px 55px rgba(15,23,42,.20);
    overflow:hidden;
    animation:modalIn .16s ease;
}

@keyframes modalIn{
    from{
        opacity:0;
        transform:translateY(8px) scale(.98);
    }
    to{
        opacity:1;
        transform:translateY(0) scale(1);
    }
}


/* =========================
   MODAL HEADER
========================= */

.modal-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:18px 20px;
    border-bottom:1px solid #eef2f7;
}

.modal-title{
    margin:0;
    color:#172033;
    font-size:17px;
    font-weight:800;
}

.modal-description{
    margin:4px 0 0;
    color:#94a3b8;
    font-size:11px;
}

.modal-close{
    width:32px;
    height:32px;
    border:none;
    border-radius:8px;
    background:#f8fafc;
    color:#64748b;
    font-size:18px;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
}

.modal-close:hover{
    background:#f1f5f9;
    color:#334155;
}


/* =========================
   MODAL BODY
========================= */

.modal-body{
    padding:20px;
}

.form-group{
    margin-bottom:16px;
}

.form-group:last-child{
    margin-bottom:0;
}

.form-label{
    display:block;
    margin-bottom:7px;
    color:#334155;
    font-size:12px;
    font-weight:700;
}

.form-required{
    color:#dc2626;
}

.form-input,
.form-select,
.form-textarea{
    width:100%;
    box-sizing:border-box;
    padding:11px 12px;
    border:1px solid #dbe3e8;
    border-radius:9px;
    background:#fff;
    color:#334155;
    font-size:13px;
    transition:.15s ease;
}

.form-input:focus,
.form-select:focus,
.form-textarea:focus{
    outline:none;
    border-color:#087f70;
    box-shadow:0 0 0 3px rgba(8,127,112,.08);
}

.form-textarea{
    min-height:80px;
    resize:vertical;
}

.form-help{
    margin-top:5px;
    color:#94a3b8;
    font-size:10px;
}


/* =========================
   MODAL FOOTER
========================= */

.modal-footer{
    display:flex;
    justify-content:flex-end;
    gap:9px;
    padding:15px 20px;
    border-top:1px solid #eef2f7;
    background:#fcfdfe;
}

.cancel-btn{
    height:38px;
    padding:0 15px;
    border:1px solid #dbe3e8;
    border-radius:9px;
    background:#fff;
    color:#64748b;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}

.cancel-btn:hover{
    background:#f8fafc;
}

.save-btn{
    height:38px;
    padding:0 17px;
    border:none;
    border-radius:9px;
    background:#087f70;
    color:#fff;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}

.save-btn:hover{
    background:#066b5f;
}


/* =========================
   MOBILE
========================= */

@media(max-width:800px){

    .leave-card-header{
        align-items:flex-start;
        flex-direction:column;
    }

    .header-actions{
        width:100%;
    }

    .search-box{
        flex:1;
        width:auto;
    }

    .add-btn{
        flex-shrink:0;
    }
}

@media(max-width:550px){

    .header-actions{
        flex-direction:column;
        align-items:stretch;
    }

    .search-box{
        width:100%;
    }

    .add-btn{
        width:100%;
    }

    .modal-overlay{
        padding:12px;
    }

    .leave-modal{
        max-height:90vh;
        overflow-y:auto;
    }

    .modal-footer{
        flex-direction:column-reverse;
    }

    .cancel-btn,
    .save-btn{
        width:100%;
    }
}

</style>

</head>


<body>


<div class="layout">


<?php include 'includes/sidebar.php'; ?>


<div class="main-content">


<?php include 'includes/header.php'; ?>


<div class="page-content">


<div class="leave-page">


<?php if($message): ?>

<div
class="alert <?php echo
$messageType==='success'
?'alert-success'
:'alert-error';
?>"
>

<span>
<?php echo htmlspecialchars(
    $message
); ?>
</span>

</div>

<?php endif; ?>


<!-- =========================
     MAIN TABLE
========================= -->

<div class="leave-card">


<!-- HEADER -->

<div class="leave-card-header">


<div class="leave-title-area">

<h2 class="leave-title">
Doctor Leave Records
</h2>

<p class="leave-subtitle">
Manage doctor MC and leave records
</p>

</div>


<div class="header-actions">


<!-- SEARCH -->

<div class="search-box">
<input
type="text"
id="leaveSearch"
class="search-input"
placeholder="Search doctor or reason..."
autocomplete="off"
>

</div>


<!-- ADD -->

<button
type="button"
class="add-btn"
onclick="openLeaveModal()"
>

<span class="add-icon">
+
</span>

Add Leave

</button>


</div>


</div>


<!-- TABLE -->

<div class="table-wrap">


<table class="leave-table">


<thead>

<tr>

<th class="col-doctor">
Doctor
</th>

<th class="col-date">
Date
</th>

<th class="col-type">
Type
</th>

<th class="col-reason">
Reason
</th>

<th class="col-action">
Action
</th>

</tr>

</thead>


<tbody id="leaveTableBody">


<?php if(count($leaves)>0): ?>


<?php foreach(
    $leaves
    as $leave
): ?>


<?php

$doctorName=
    $leave['doctor_name'];

$doctorInitial=
    strtoupper(
        substr(
            trim($doctorName),
            0,
            1
        )
    );

$leaveType=
    strtoupper(
        $leave['leave_type']
    );

$isMC=
    strtolower(
        $leave['leave_type']
    )==='mc';

$formattedDate=
    date(
        'd M Y',
        strtotime(
            $leave['leave_date']
        )
    );

$dayName=
    date(
        'l',
        strtotime(
            $leave['leave_date']
        )
    );

$reason=
    trim(
        $leave['reason']??''
    );

?>


<tr
class="leave-row"
data-search="<?php echo htmlspecialchars(
    strtolower(
        $doctorName.' '.
        $leaveType.' '.
        $reason.' '.
        $formattedDate
    )
); ?>"
>


<!-- DOCTOR -->

<td>


<div class="doctor-name">


<div class="doctor-avatar">

<?php echo htmlspecialchars(
    $doctorInitial
); ?>

</div>


<div
class="doctor-name-text"
title="<?php echo htmlspecialchars(
    $doctorName
); ?>"
>

<?php echo htmlspecialchars(
    $doctorName
); ?>

</div>


</div>


</td>


<!-- DATE -->

<td>


<div class="date-main">

<?php echo htmlspecialchars(
    $formattedDate
); ?>

</div>


<div class="date-day">

<?php echo htmlspecialchars(
    $dayName
); ?>

</div>


</td>


<!-- TYPE -->

<td>


<span
class="type-badge <?php echo
$isMC
?'type-mc'
:'type-leave';
?>"
>

<?php echo htmlspecialchars(
    $leaveType
); ?>

</span>


</td>


<!-- REASON -->

<td
class="reason-cell"
>


<?php if($reason): ?>


<div
class="reason-text"
title="<?php echo htmlspecialchars(
    $reason
); ?>"
>

<?php echo htmlspecialchars(
    $reason
); ?>

</div>


<?php else: ?>


<span class="no-reason">
No reason provided
</span>


<?php endif; ?>


</td>


<!-- ACTION -->

<td
class="action-cell"
>


<form
method="POST"
onsubmit="return confirmDelete();"
>


<input
type="hidden"
name="delete_leave"
value="1"
>


<input
type="hidden"
name="leave_id"
value="<?php echo
(int)$leave['id'];
?>"
>


<button
type="submit"
class="delete-btn"
title="Delete leave"
>


<span class="delete-icon">
×
</span>

Delete


</button>


</form>


</td>


</tr>


<?php endforeach; ?>


<?php else: ?>


<tr id="emptyInitialRow">


<td
colspan="5"
>


<div class="empty-state">


<div class="empty-icon">
☰
</div>


<p class="empty-title">
No doctor leave records
</p>


<p class="empty-text">
Add a doctor MC or leave using the button above.
</p>


</div>


</td>

</tr>


<?php endif; ?>


</tbody>


</table>


<!-- SEARCH EMPTY -->

<div
id="searchEmpty"
class="empty-state"
style="display:none;"
>


<div class="empty-icon">
⌕
</div>


<p class="empty-title">
No records found
</p>


<p class="empty-text">
Try another doctor name or reason.
</p>


</div>


</div>


<!-- TABLE FOOTER -->

<div class="table-footer">


<span
class="record-count"
id="recordCount"
>

<?php echo count($leaves); ?>

record<?php echo
count($leaves)!==1
?'s'
:'';
?>

</span>


<span>
Doctor MC & Leave
</span>


</div>


</div>


</div>


</div>


<?php include 'includes/footer.php'; ?>


</div>

</div>


<!-- =========================
     ADD LEAVE MODAL
========================= -->

<div
class="modal-overlay"
id="leaveModal"
>


<div class="leave-modal">


<!-- MODAL HEADER -->

<div class="modal-header">


<div>

<h3 class="modal-title">
Add Doctor Leave
</h3>


<p class="modal-description">
Record MC or leave for a doctor.
</p>


</div>


<button
type="button"
class="modal-close"
onclick="closeLeaveModal()"
aria-label="Close"
>

×

</button>


</div>


<!-- FORM -->

<form
method="POST"
id="leaveForm"
>


<input
type="hidden"
name="add_leave"
value="1"
>


<div class="modal-body">


<!-- DOCTOR -->

<div class="form-group">


<label
class="form-label"
for="doctor_id"
>

Doctor

<span class="form-required">
*
</span>

</label>


<select
name="doctor_id"
id="doctor_id"
class="form-select"
required
>


<option value="">
Select Doctor
</option>


<?php foreach(
    $doctors
    as $doctor
): ?>


<option
value="<?php echo
(int)$doctor['id'];
?>"
>

<?php echo htmlspecialchars(
    $doctor['full_name']
); ?>

</option>


<?php endforeach; ?>


</select>


<?php if(empty($doctors)): ?>


<div class="form-help">
No active doctors are available.
</div>


<?php endif; ?>


</div>


<!-- TYPE -->

<div class="form-group">


<label
class="form-label"
for="leave_type"
>

Leave Type

<span class="form-required">
*
</span>

</label>


<select
name="leave_type"
id="leave_type"
class="form-select"
required
>


<option value="">
Select Type
</option>


<option value="MC">Medical Certificate (MC)</option>
<option value="Leave">Leave</option>
<option value="Annual Leave">Annual Leave</option>
<option value="Emergency Leave">Emergency Leave</option>
<option value="Unpaid Leave">Unpaid Leave</option>
<option value="Maternity Leave">Maternity Leave</option>
<option value="Paternity Leave">Paternity Leave</option>
<option value="Other">Other</option>


</select>


</div>


<!-- DATE -->

<div class="form-group">


<label
class="form-label"
for="leave_date"
>

Date

<span class="form-required">
*
</span>

</label>


<input
type="date"
name="leave_date"
id="leave_date"
class="form-input"
min="<?php echo
date('Y-m-d');
?>"
required
>


</div>


<!-- REASON -->

<div class="form-group">


<label
class="form-label"
for="reason"
>

Reason

</label>


<textarea
name="reason"
id="reason"
class="form-textarea"
placeholder="e.g. Fever, personal leave..."
></textarea>


<div class="form-help">

Optional. Add a short reason for the leave.

</div>


</div>


</div>


<!-- MODAL FOOTER -->

<div class="modal-footer">


<button
type="button"
class="cancel-btn"
onclick="closeLeaveModal()"
>

Cancel

</button>


<button
type="submit"
class="save-btn"
>

Add Leave

</button>


</div>


</form>


</div>


</div>


<script>

/* =========================
   MODAL
========================= */

function openLeaveModal(){

    const modal=
        document.getElementById(
            'leaveModal'
        );

    modal.classList.add('open');

    document.body.style.overflow='hidden';

    setTimeout(function(){

        const doctor=
            document.getElementById(
                'doctor_id'
            );

        if(doctor){
            doctor.focus();
        }

    },100);
}


function closeLeaveModal(){

    const modal=
        document.getElementById(
            'leaveModal'
        );

    modal.classList.remove('open');

    document.body.style.overflow='';
}


/* =========================
   CLOSE MODAL BY BACKDROP
========================= */

document
.getElementById('leaveModal')
.addEventListener(
    'click',
    function(event){

        if(event.target===this){
            closeLeaveModal();
        }

    }
);


/* =========================
   ESC KEY
========================= */

document.addEventListener(
    'keydown',
    function(event){

        if(event.key==='Escape'){

            closeLeaveModal();

        }

    }
);


/* =========================
   DELETE CONFIRMATION
========================= */

function confirmDelete(){

    return confirm(
        'Delete this doctor leave record?'
    );
}


/* =========================
   SEARCH
========================= */

const searchInput=
    document.getElementById(
        'leaveSearch'
    );

const rows=
    document.querySelectorAll(
        '.leave-row'
    );

const searchEmpty=
    document.getElementById(
        'searchEmpty'
    );

const recordCount=
    document.getElementById(
        'recordCount'
    );


if(searchInput){

    searchInput.addEventListener(
        'input',
        function(){

            const keyword=
                this.value
                .toLowerCase()
                .trim();

            let visible=0;


            rows.forEach(function(row){

                const text=
                    row.dataset.search||
                    '';


                if(
                    !keyword||
                    text.includes(keyword)
                ){

                    row.style.display='';
                    visible++;

                }else{

                    row.style.display='none';

                }

            });


            if(
                keyword&&
                visible===0
            ){

                searchEmpty.style.display=
                    'block';

            }else{

                searchEmpty.style.display=
                    'none';

            }


            if(recordCount){

                recordCount.textContent=
                    visible+
                    ' record'+
                    (
                        visible!==1
                        ?'s'
                        :''
                    );

            }

        }
    );

}

</script>


</body>
</html>