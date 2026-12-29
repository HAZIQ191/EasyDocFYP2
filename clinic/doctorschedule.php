<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='clinic'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$clinicId=(int)$_SESSION['user_id'];
$currentPage='schedule';
$pageHeading='Schedule';


/* =========================
   HELPERS
========================= */

function timeToMinutes($time){
    if(!$time)return 0;

    $parts=explode(':',substr($time,0,5));

    if(count($parts)<2)return 0;

    return ((int)$parts[0]*60)+(int)$parts[1];
}


function formatDisplayTime($time){
    if(!$time)return'—';

    return date(
        'g:i A',
        strtotime($time)
    );
}


/* =========================
   ADD DOCTOR LEAVE / MC
========================= */

if(
    $_SERVER['REQUEST_METHOD']==='POST'&&
    isset($_POST['add_leave'])
){

    $doctorId=(int)(
        $_POST['doctor_id']??0
    );

    $leaveDate=trim(
        $_POST['leave_date']??''
    );

    $leaveType=trim(
        $_POST['leave_type']??''
    );

    $reason=trim(
        $_POST['reason']??''
    );

    $weekOffset=(int)(
        $_POST['week_offset']??0
    );

    try{

        if(
            !$doctorId||
            !$leaveDate||
            !in_array(
                $leaveType,
                ['MC','Leave'],
                true
            )
        ){

            throw new Exception(
                'Please complete all leave information.'
            );
        }


        $dateObj=
            DateTime::createFromFormat(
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


        if(
            !$doctorCheck->fetch(
                PDO::FETCH_ASSOC
            )
        ){

            throw new Exception(
                'The selected doctor does not belong to your clinic.'
            );
        }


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


        $insert=$db->prepare("
            INSERT INTO doctor_leaves
            (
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
            "Location: doctorschedule.php?week=".
            $weekOffset.
            "&doctor=".
            $doctorId.
            "&success=leave"
        );

        exit;


    }catch(Throwable $e){

        header(
            "Location: doctorschedule.php?week=".
            $weekOffset.
            "&doctor=".
            $doctorId.
            "&error=".
            urlencode($e->getMessage())
        );

        exit;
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

    $doctorId=(int)(
        $_POST['doctor_id']??0
    );

    $weekOffset=(int)(
        $_POST['week_offset']??0
    );


    if($leaveId>0){

        $delete=$db->prepare("
            DELETE FROM doctor_leaves
            WHERE id=?
            AND clinic_id=?
            AND doctor_id=?
        ");

        $delete->execute([
            $leaveId,
            $clinicId,
            $doctorId
        ]);
    }


    header(
        "Location: doctorschedule.php?week=".
        $weekOffset.
        "&doctor=".
        $doctorId
    );

    exit;
}


/* =========================
   GET DOCTORS
========================= */

$doctorStmt=$db->prepare("
    SELECT
        id,
        full_name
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
   SELECTED DOCTOR
========================= */

$selectedDoctor=(int)(
    $_GET['doctor']??0
);


if(
    $selectedDoctor<=0&&
    !empty($doctors)
){

    $selectedDoctor=
        (int)$doctors[0]['id'];
}


$selectedDoctorName=
    'No doctor available';


foreach($doctors as $doctor){

    if(
        (int)$doctor['id']===
        $selectedDoctor
    ){

        $selectedDoctorName=
            $doctor['full_name'];

        break;
    }
}


/* =========================
   WEEK
========================= */

$weekOffset=(int)(
    $_GET['week']??0
);


$monday=
    new DateTime(
        'monday this week'
    );


if($weekOffset!==0){

    $monday->modify(
        ($weekOffset>0?'+':'').
        $weekOffset.
        ' week'
    );
}


$weekDates=[];


for($i=0;$i<7;$i++){

    $date=clone $monday;

    $date->modify(
        "+{$i} days"
    );

    $weekDates[]=$date;
}


$weekStart=
    $weekDates[0]->format('Y-m-d');


$weekEnd=
    $weekDates[6]->format('Y-m-d');


/* =========================
   MESSAGE
========================= */

$message='';
$messageType='';


if(
    isset($_GET['success'])&&
    $_GET['success']==='leave'
){

    $message=
        'Doctor leave added successfully.';

    $messageType='success';
}


if(isset($_GET['error'])){

    $message=
        $_GET['error'];

    $messageType='error';
}


/* =========================
   GET LEAVE / MC
========================= */

$leaves=[];


if($selectedDoctor>0){

    $leaveStmt=$db->prepare("
        SELECT
            dl.id,
            dl.doctor_id,
            dl.leave_date,
            dl.leave_type,
            dl.reason,
            d.full_name AS doctor_name
        FROM doctor_leaves dl
        INNER JOIN doctors d
            ON dl.doctor_id=d.id
        WHERE dl.clinic_id=?
        AND dl.doctor_id=?
        AND dl.leave_date BETWEEN ? AND ?
        ORDER BY
            dl.leave_date ASC,
            dl.id ASC
    ");

    $leaveStmt->execute([
        $clinicId,
        $selectedDoctor,
        $weekStart,
        $weekEnd
    ]);

    $leaves=$leaveStmt->fetchAll(
        PDO::FETCH_ASSOC
    );
}


$leavesByDate=[];
$leaveLookup=[];


foreach($leaves as $leave){

    $date=$leave['leave_date'];


    if(!isset($leavesByDate[$date])){
        $leavesByDate[$date]=[];
    }


    $leavesByDate[$date][]=$leave;
    $leaveLookup[$date]=$leave;
}


/* =========================
   GET APPOINTMENTS
========================= */

$appointments=[];


if($selectedDoctor>0){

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
            d.full_name AS doctor_name
        FROM appointments a
        INNER JOIN patients p
            ON a.patient_id=p.id
        INNER JOIN doctors d
            ON a.doctor_id=d.id
        WHERE a.clinic_id=?
        AND a.doctor_id=?
        AND a.appointment_date BETWEEN ? AND ?
        ORDER BY
            a.appointment_date ASC,
            a.appointment_time ASC,
            a.id ASC
    ");

    $stmt->execute([
        $clinicId,
        $selectedDoctor,
        $weekStart,
        $weekEnd
    ]);

    $appointments=$stmt->fetchAll(
        PDO::FETCH_ASSOC
    );
}


/* =========================
   ONLY APPROVED + COMPLETED
========================= */

$appointmentsByDate=[];


foreach($appointments as $appointment){

    $status=
        strtolower(
            trim(
                $appointment['status']??''
            )
        );


    /*
     * Request / Pending = HIDE
     * Rejected = HIDE
     */

    if(
        $status!=='approved'&&
        $status!=='completed'
    ){

        continue;
    }


    $date=
        $appointment['appointment_date'];


    /*
     * Appointment affected by
     * doctor leave / MC = HIDE
     */

    if(
        isset(
            $leaveLookup[$date]
        )
    ){

        continue;
    }


    $start=
        timeToMinutes(
            $appointment['appointment_time']
        );


    $end=
        timeToMinutes(
            $appointment['end_time']
        );


    if($end<=$start){
        $end=$start+30;
    }


    $appointment['_start_minutes']=
        $start;

    $appointment['_end_minutes']=
        $end;


    if(
        !isset(
            $appointmentsByDate[$date]
        )
    ){

        $appointmentsByDate[$date]=[];
    }


    $appointmentsByDate[$date][]=
        $appointment;
}


/* =========================
   OVERLAPPING APPOINTMENTS
========================= */

$appointmentLayoutByDate=[];


foreach(
    $appointmentsByDate
    as $date=>$dayAppointments
){

    usort(
        $dayAppointments,
        function($a,$b){

            if(
                $a['_start_minutes']===
                $b['_start_minutes']
            ){

                return
                    $a['_end_minutes']<=>
                    $b['_end_minutes'];
            }


            return
                $a['_start_minutes']<=>
                $b['_start_minutes'];
        }
    );


    $groups=[];
    $currentGroup=[];
    $groupEnd=0;


    foreach(
        $dayAppointments
        as $appointment
    ){

        $start=
            $appointment['_start_minutes'];


        $end=
            $appointment['_end_minutes'];


        if(
            empty($currentGroup)||
            $start<$groupEnd
        ){

            $currentGroup[]=
                $appointment;

            $groupEnd=
                max(
                    $groupEnd,
                    $end
                );

        }else{

            $groups[]=
                $currentGroup;

            $currentGroup=[
                $appointment
            ];

            $groupEnd=$end;
        }
    }


    if(!empty($currentGroup)){

        $groups[]=
            $currentGroup;
    }


    $appointmentLayoutByDate[$date]=[];


    foreach($groups as $group){

        $columns=[];
        $items=[];


        foreach(
            $group
            as $appointment
        ){

            $placed=false;


            foreach(
                $columns
                as $columnIndex=>$lastEnd
            ){

                if(
                    $appointment['_start_minutes']>=
                    $lastEnd
                ){

                    $columns[$columnIndex]=
                        $appointment['_end_minutes'];


                    $items[]=[
                        'appointment'=>
                            $appointment,

                        'column'=>
                            $columnIndex
                    ];


                    $placed=true;

                    break;
                }
            }


            if(!$placed){

                $columnIndex=
                    count($columns);


                $columns[]=
                    $appointment['_end_minutes'];


                $items[]=[
                    'appointment'=>
                        $appointment,

                    'column'=>
                        $columnIndex
                ];
            }
        }


        $totalColumns=
            max(
                1,
                count($columns)
            );


        foreach(
            $items
            as $item
        ){

            $id=
                (int)$item[
                    'appointment'
                ]['id'];


            $appointmentLayoutByDate
                [$date]
                [$id]=[
                    'column'=>
                        $item['column'],

                    'total_columns'=>
                        $totalColumns,

                    'appointment'=>
                        $item['appointment']
                ];
        }
    }
}


/* =========================
   CALENDAR
   8:00 AM - 10:00 PM
========================= */

$calendarStart=8*60;
$calendarEnd=22*60;
$slotMinutes=30;
$rowHeight=52;


$calendarHeight=
    (
        ($calendarEnd-$calendarStart)/
        $slotMinutes
    )*
    $rowHeight;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width,initial-scale=1.0"
>

<title>Schedule</title>

<link
rel="stylesheet"
href="../css/clinicdashboard.css"
>


<style>

/* =========================
   TOOLBAR
========================= */

.toolbar-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
    overflow:hidden;
    margin-bottom:14px
}

.toolbar{
    display:flex;
    align-items:center;
    gap:10px;
    padding:13px 16px
}

.toolbar select,
.toolbar button{
    padding:10px 13px;
    border:1px solid #dbe3e8;
    border-radius:9px;
    background:#fff;
    color:#334155;
    font-size:13px;
    cursor:pointer;
    transition:.15s ease
}

.toolbar select{
    min-width:200px
}

.toolbar select:focus{
    outline:none;
    border-color:#94a3b8
}

.toolbar button:hover{
    border-color:#94a3b8
}

.today-btn{
    font-weight:700
}

.nav-btn{
    width:36px;
    height:36px;
    padding:0!important;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:19px!important
}

.leave-btn{
    background:#334155!important;
    color:#fff!important;
    border-color:#334155!important;
    font-weight:700
}

.toolbar-spacer{
    flex:1
}

.week-label{
    font-weight:800;
    color:#334155;
    font-size:13px;
    white-space:nowrap
}


/* =========================
   LEGEND
========================= */

.legend{
    display:flex;
    gap:18px;
    align-items:center;
    flex-wrap:wrap;
    padding:10px 16px;
    border-top:1px solid #eef2f4;
    font-size:11px;
    color:#64748b
}

.legend-item{
    display:flex;
    align-items:center;
    gap:6px
}

.legend-dot{
    width:9px;
    height:9px;
    border-radius:50%
}

.dot-approved{
    background:#22c55e
}

.dot-completed{
    background:#93c5fd
}

.dot-leave{
    background:#94a3b8
}


/* =========================
   CALENDAR
========================= */

.calendar-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 2px 10px rgba(15,23,42,.04)
}

.calendar-wrap{
    width:100%;
    overflow:auto
}

.calendar{
    min-width:1050px
}

.calendar-head{
    display:grid;
    grid-template-columns:82px repeat(7,1fr);
    background:#f8fafc;
    border-bottom:1px solid #e2e8f0
}

.time-head{
    padding:13px 10px;
    font-size:11px;
    font-weight:700;
    color:#64748b
}

.day-head{
    padding:10px;
    text-align:center;
    border-left:1px solid #e2e8f0
}

.day-head.today{
    background:#f1f5f9
}

.day-name{
    display:block;
    font-size:10px;
    text-transform:uppercase;
    font-weight:700;
    color:#64748b
}

.day-date{
    display:block;
    margin-top:3px;
    font-size:18px;
    font-weight:800;
    color:#334155
}

.day-head.today .day-name,
.day-head.today .day-date{
    color:#334155
}

.calendar-body{
    display:grid;
    grid-template-columns:82px repeat(7,1fr)
}

.time-column{
    position:relative
}

.time-cell{
    height:52px;
    border-bottom:1px solid #edf1f4;
    padding:7px 8px;
    text-align:right;
    font-size:10px;
    color:#94a3b8;
    box-sizing:border-box
}

.day-column{
    position:relative;
    min-height:<?php echo $calendarHeight; ?>px;
    border-left:1px solid #e2e8f0;
    background-image:linear-gradient(
        to bottom,
        #edf1f4 1px,
        transparent 1px
    );
    background-size:100% 52px
}

.day-column.weekend{
    background-color:#fafbfc
}


/* =========================
   APPOINTMENT
========================= */

.event{
    position:absolute;
    border-radius:9px;
    padding:8px 9px;
    overflow:hidden;
    cursor:pointer;
    border:1px solid #dbe3e8;
    background:#fff;
    color:#334155;
    font-size:11px;
    line-height:1.35;
    z-index:3;
    box-sizing:border-box;
    transition:.15s ease
}

.event:hover{
    transform:translateY(-1px);
    box-shadow:0 5px 12px rgba(15,23,42,.10);
    z-index:10
}


/* =========================
   APPROVED
========================= */

.event.approved{
    background:#dcfce7;
    border-color:#bbf7d0;
    color:#166534
}


/* =========================
   COMPLETED
========================= */

.event.completed{
    background:#dbeafe;
    border-color:#bfdbfe;
    color:#1e40af
}


.event-time{
    font-weight:800;
    margin-bottom:4px;
    font-size:11px
}

.event-doctor{
    font-weight:800;
    font-size:12px
}


/* =========================
   DOCTOR LEAVE / MC
========================= */

.leave-overlay{
    position:absolute;
    inset:0;
    background:
        repeating-linear-gradient(
            135deg,
            #f1f5f9 0px,
            #f1f5f9 9px,
            #e2e8f0 9px,
            #e2e8f0 18px
        );
    border:2px dashed #cbd5e1;
    z-index:1;
    display:flex;
    align-items:flex-start;
    justify-content:center;
    pointer-events:none
}

.leave-label{
    margin-top:10px;
    background:#fff;
    color:#475569;
    border:1px solid #cbd5e1;
    padding:6px 10px;
    border-radius:8px;
    font-size:10px;
    font-weight:800;
    box-shadow:0 2px 5px rgba(15,23,42,.05)
}


/* =========================
   CALENDAR FOOTER
========================= */

.calendar-footer{
    padding:12px 18px;
    border-top:1px solid #eef2f4;
    color:#64748b;
    font-size:12px;
    background:#fff
}


/* =========================
   ALERT
========================= */

.alert{
    padding:13px 16px;
    border-radius:10px;
    margin-bottom:16px;
    font-size:13px
}

.alert-success{
    background:#f1f5f3;
    color:#334155;
    border:1px solid #d9e2dd
}

.alert-error{
    background:#fef2f2;
    color:#991b1b;
    border:1px solid #fecaca
}


/* =========================
   MODAL
========================= */

.modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.45);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:20px
}

.modal-overlay.open{
    display:flex
}

.detail-modal,
.leave-modal{
    width:100%;
    max-width:570px;
    background:#fff;
    border-radius:20px;
    padding:26px;
    box-shadow:0 20px 50px rgba(0,0,0,.18);
    max-height:90vh;
    overflow-y:auto
}

.leave-modal{
    max-width:470px
}

.modal-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px
}

.modal-head h3{
    margin:0;
    font-size:23px;
    color:#334155
}

.close-btn{
    border:none;
    background:#f1f5f9;
    width:36px;
    height:36px;
    border-radius:50%;
    font-size:19px;
    cursor:pointer;
    color:#334155
}

.close-btn:hover{
    background:#e2e8f0
}

.detail-top{
    background:#f8fafc;
    border-radius:13px;
    padding:15px;
    margin-bottom:18px
}

.detail-service{
    font-size:20px;
    font-weight:800;
    color:#334155;
    margin-bottom:6px
}

.detail-status{
    display:inline-block;
    padding:7px 12px;
    border-radius:999px;
    font-size:11px;
    font-weight:800;
    text-transform:uppercase
}

.detail-status.approved{
    background:#dcfce7;
    color:#166534
}

.detail-status.completed{
    background:#dbeafe;
    color:#1e40af
}

.affected-box{
    display:none;
    margin-bottom:18px;
    background:#fffbeb;
    border:1px solid #fde68a;
    color:#92400e;
    border-radius:12px;
    padding:13px;
    font-size:13px;
    line-height:1.6
}

.detail-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px
}

.detail-box{
    border:1px solid #e2e8f0;
    border-radius:11px;
    padding:12px
}

.detail-label{
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:.05em;
    color:#64748b;
    font-weight:800;
    margin-bottom:5px
}

.detail-value{
    font-size:14px;
    color:#334155;
    font-weight:600;
    line-height:1.5;
    word-break:break-word
}

.detail-section{
    margin-top:17px
}

.detail-section-title{
    font-size:12px;
    text-transform:uppercase;
    font-weight:800;
    color:#64748b;
    margin-bottom:7px
}

.detail-notes{
    background:#f8fafc;
    border-radius:11px;
    padding:13px;
    font-size:14px;
    line-height:1.7;
    color:#475569;
    white-space:pre-wrap;
    word-break:break-word
}


/* =========================
   FORM
========================= */

.form-group{
    margin-bottom:16px
}

.form-label{
    display:block;
    margin-bottom:7px;
    font-size:13px;
    font-weight:700;
    color:#334155
}

.form-input,
.form-select,
.form-textarea{
    width:100%;
    box-sizing:border-box;
    padding:12px 13px;
    border:1px solid #dbe3e8;
    border-radius:10px;
    font-size:14px;
    background:#fff;
    color:#334155
}

.form-input:focus,
.form-select:focus,
.form-textarea:focus{
    outline:none;
    border-color:#94a3b8
}

.form-textarea{
    min-height:90px;
    resize:vertical
}

.modal-actions{
    display:flex;
    gap:10px;
    margin-top:20px
}

.cancel-btn,
.save-btn{
    border:none;
    border-radius:10px;
    padding:12px 16px;
    font-weight:600;
    cursor:pointer
}

.cancel-btn{
    background:#f1f5f9;
    color:#334155
}

.save-btn{
    background:#334155;
    color:#fff;
    flex:1
}


/* =========================
   LEAVE LIST
========================= */

.leave-list{
    margin-top:22px;
    padding-top:16px;
    border-top:1px solid #eef2f4
}

.leave-row{
    display:flex;
    justify-content:space-between;
    gap:10px;
    padding:11px 0;
    border-bottom:1px solid #f1f5f9
}

.leave-doctor{
    font-weight:700;
    color:#334155;
    font-size:13px
}

.leave-info{
    color:#64748b;
    font-size:12px;
    margin-top:2px
}

.leave-type{
    color:#475569;
    font-weight:800
}

.delete-leave{
    border:none;
    background:none;
    color:#dc2626;
    cursor:pointer;
    font-size:12px;
    font-weight:600
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width:800px){

    .page-content{
        padding-left:18px;
        padding-right:18px
    }

    .toolbar{
        flex-wrap:wrap
    }

    .toolbar-spacer{
        display:none
    }

    .week-label{
        order:5;
        width:100%;
        text-align:center
    }
}

@media(max-width:600px){

    .detail-grid{
        grid-template-columns:1fr
    }

    .toolbar select{
        width:100%
    }

    .leave-btn{
        width:100%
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


<?php if($message): ?>

<div
class="alert <?php echo
$messageType==='success'
?'alert-success'
:'alert-error';
?>"
>

<?php echo htmlspecialchars(
    $message
); ?>

</div>

<?php endif; ?>


<?php if(empty($doctors)): ?>

<div class="alert alert-error">

No active doctors are currently registered
for this clinic.

</div>

<?php else: ?>


<!-- =========================
     TOOLBAR
========================= -->

<div class="toolbar-card">


<div class="toolbar">


<select id="doctorFilter">

<?php foreach(
    $doctors
    as $doctor
): ?>

<option
value="<?php echo
(int)$doctor['id'];
?>"
<?php echo
$selectedDoctor===
(int)$doctor['id']
?'selected'
:'';
?>
>

<?php echo htmlspecialchars(
    $doctor['full_name']
); ?>

</option>

<?php endforeach; ?>

</select>


<div class="toolbar-spacer"></div>


<button
type="button"
class="today-btn"
onclick="goWeek(0)"
>
Today
</button>


<button
type="button"
class="nav-btn"
onclick="goWeek(<?php echo
$weekOffset-1;
?>)"
>
‹
</button>


<div class="week-label">

<?php echo
$weekDates[0]->format('d M').
' - '.
$weekDates[6]->format('d M Y');
?>

</div>


<button
type="button"
class="nav-btn"
onclick="goWeek(<?php echo
$weekOffset+1;
?>)"
>
›
</button>


<button
type="button"
class="leave-btn"
onclick="openLeaveModal()"
>
+ Doctor Leave / MC
</button>


</div>


<!-- LEGEND -->

<div class="legend">


<div class="legend-item">

<span class="legend-dot dot-approved"></span>

Approved

</div>


<div class="legend-item">

<span class="legend-dot dot-completed"></span>

Completed

</div>


<div class="legend-item">

<span class="legend-dot dot-leave"></span>

Doctor Leave

</div>


</div>


</div>


<!-- =========================
     CALENDAR
========================= -->

<div class="calendar-card">


<div class="calendar-wrap">


<div class="calendar">


<!-- HEADER -->

<div class="calendar-head">


<div class="time-head">
Time
</div>


<?php foreach(
    $weekDates
    as $date
): ?>

<?php

$isToday=
    $date->format('Y-m-d')===
    date('Y-m-d');

?>


<div
class="day-head <?php echo
$isToday?'today':'';
?>"
>


<span class="day-name">

<?php echo
$date->format('D');
?>

</span>


<span class="day-date">

<?php echo
$date->format('d');
?>

</span>


</div>


<?php endforeach; ?>


</div>


<!-- BODY -->

<div class="calendar-body">


<!-- TIME -->

<div class="time-column">


<?php

for(
    $m=$calendarStart;
    $m<$calendarEnd;
    $m+=$slotMinutes
):

?>

<div class="time-cell">

<?php

echo date(
    'g:i A',
    strtotime(
        sprintf(
            '%02d:%02d:00',
            intdiv($m,60),
            $m%60
        )
    )
);

?>

</div>


<?php endfor; ?>


</div>


<!-- DAYS -->

<?php foreach(
    $weekDates
    as $index=>$date
): ?>

<?php

$dateKey=
    $date->format('Y-m-d');


$dayAppointments=
    $appointmentsByDate[
        $dateKey
    ]??[];


$dayLeaves=
    $leavesByDate[
        $dateKey
    ]??[];


$isWeekend=
    $index>=5;

?>


<div
class="day-column <?php echo
$isWeekend?'weekend':'';
?>"
>


<!-- DOCTOR LEAVE / MC -->

<?php foreach(
    $dayLeaves
    as $leave
): ?>


<div class="leave-overlay">


<div class="leave-label">

<?php echo strtoupper(
    htmlspecialchars(
        $leave['leave_type']
    )
); ?>


<br>


<?php echo htmlspecialchars(
    $selectedDoctorName
); ?>


</div>


</div>


<?php endforeach; ?>


<!-- APPROVED + COMPLETED APPOINTMENTS ONLY -->

<?php foreach(
    $dayAppointments
    as $appointment
): ?>


<?php

$appointmentId=
    (int)$appointment['id'];


$layout=
    $appointmentLayoutByDate
    [$dateKey]
    [$appointmentId]
    ??
    [
        'column'=>0,
        'total_columns'=>1
    ];


$start=
    $appointment[
        '_start_minutes'
    ];


$end=
    $appointment[
        '_end_minutes'
    ];


$top=
    (
        ($start-$calendarStart)/
        $slotMinutes
    )*
    $rowHeight;


$height=max(
    45,
    (
        ($end-$start)/
        $slotMinutes
    )*
    $rowHeight-7
);


$column=
    $layout['column'];


$totalColumns=
    $layout['total_columns'];


$leftPercent=
    ($column/$totalColumns)*100;


$widthPercent=
    (1/$totalColumns)*100;


$eventData=[

    'patient'=>
        $appointment[
            'patient_name'
        ]??'Unknown patient',

    'doctor'=>
        $appointment[
            'doctor_name'
        ]??$selectedDoctorName,

    'service'=>
        $appointment[
            'service'
        ]??'Appointment',

    'date'=>
        $appointment[
            'appointment_date'
        ],

    'start'=>
        $appointment[
            'appointment_time'
        ],

    'end'=>
        $appointment[
            'end_time'
        ]??'',

    'duration'=>
        (int)$appointment[
            'duration_minutes'
        ],

    'phone'=>
        $appointment[
            'patient_phone'
        ]??'',

    'notes'=>
        $appointment[
            'notes'
        ]??'',

    'status'=>
        strtolower(
            $appointment[
                'status'
            ]??'approved'
        )
];


$eventJson=json_encode(
    $eventData,
    JSON_HEX_TAG|
    JSON_HEX_AMP|
    JSON_HEX_APOS|
    JSON_HEX_QUOT
);


$statusClass=
    strtolower(
        $appointment['status']
    )==='completed'
    ?'completed'
    :'approved';

?>


<div
class="event <?php echo
$statusClass;
?>"
style="<?php echo
'top:'.$top.'px;'.
'height:'.$height.'px;'.
'left:calc('.
$leftPercent.
'% + 4px);'.
'width:calc('.
$widthPercent.
'% - 8px);';
?>"
onclick='openAppointmentModal(<?php echo
$eventJson;
?>)'
>


<div class="event-time">

<?php echo formatDisplayTime(
    $appointment[
        'appointment_time'
    ]
); ?>


-


<?php echo
!empty(
    $appointment['end_time']
)
?formatDisplayTime(
    $appointment['end_time']
)
:'—';
?>

</div>


<div class="event-doctor">

<?php echo htmlspecialchars(
    $selectedDoctorName
); ?>

</div>


</div>


<?php endforeach; ?>


</div>


<?php endforeach; ?>


</div>


</div>


</div>


<!-- FOOTER -->

<div class="calendar-footer">

Click an appointment to view full details.

</div>


</div>


<?php endif; ?>


</div>


<?php include 'includes/footer.php'; ?>


</div>

</div>


<!-- =========================
     APPOINTMENT MODAL
========================= -->

<div
class="modal-overlay"
id="appointmentModal"
>


<div class="detail-modal">


<div class="modal-head">


<h3>
Appointment Details
</h3>


<button
type="button"
class="close-btn"
onclick="closeAppointmentModal()"
>
×
</button>


</div>


<div class="detail-top">


<div
class="detail-service"
id="detailService"
>
Appointment
</div>


<span
class="detail-status approved"
id="detailStatus"
>
APPROVED
</span>


</div>


<div class="detail-grid">


<div class="detail-box">


<div class="detail-label">
Patient
</div>


<div
class="detail-value"
id="detailPatient"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Doctor
</div>


<div
class="detail-value"
id="detailDoctor"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Service
</div>


<div
class="detail-value"
id="detailServiceBox"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Date
</div>


<div
class="detail-value"
id="detailDate"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Time
</div>


<div
class="detail-value"
id="detailTime"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Duration
</div>


<div
class="detail-value"
id="detailDuration"
>
-
</div>


</div>


<div class="detail-box">


<div class="detail-label">
Phone
</div>


<div
class="detail-value"
id="detailPhone"
>
-
</div>


</div>


</div>


<div class="detail-section">


<div class="detail-section-title">
Notes
</div>


<div
class="detail-notes"
id="detailNotes"
>
No notes.
</div>


</div>


</div>

</div>


<!-- =========================
     LEAVE / MC MODAL
========================= -->

<div
class="modal-overlay"
id="leaveModal"
>


<div class="leave-modal">


<div class="modal-head">


<h3>
Doctor Leave / MC
</h3>


<button
type="button"
class="close-btn"
onclick="closeLeaveModal()"
>
×
</button>


</div>


<form method="POST">


<input
type="hidden"
name="add_leave"
value="1"
>


<input
type="hidden"
name="week_offset"
value="<?php echo
$weekOffset;
?>"
>


<input
type="hidden"
name="doctor_id"
value="<?php echo
$selectedDoctor;
?>"
>


<div class="form-group">


<label class="form-label">
Doctor
</label>


<div
style="
padding:12px 13px;
background:#f8fafc;
border:1px solid #e2e8f0;
border-radius:10px;
font-weight:700;
color:#334155;
"
>

<?php echo htmlspecialchars(
    $selectedDoctorName
); ?>


</div>


</div>


<div class="form-group">


<label class="form-label">
Date
</label>


<input
type="date"
name="leave_date"
class="form-input"
min="<?php echo
date('Y-m-d');
?>"
required
>


</div>


<div class="form-group">


<label class="form-label">
Type
</label>


<select
name="leave_type"
class="form-select"
required
>


<option value="">
Select Type
</option>


<option value="MC">
MC
</option>


<option value="Leave">
Leave
</option>


</select>


</div>


<div class="form-group">


<label class="form-label">
Reason
</label>


<textarea
name="reason"
class="form-textarea"
placeholder="Reason for leave..."
></textarea>


</div>


<div class="modal-actions">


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
Save Leave
</button>


</div>


</form>


<div class="leave-list">


<div
style="
font-size:13px;
font-weight:700;
color:#334155;
margin-bottom:8px;
"
>


<?php echo htmlspecialchars(
    $selectedDoctorName
); ?>


— This Week


</div>


<?php if(!empty($leaves)): ?>


<?php foreach(
    $leaves
    as $leave
): ?>


<div class="leave-row">


<div>


<div class="leave-doctor">

<?php echo htmlspecialchars(
    $leave['doctor_name']
); ?>


</div>


<div class="leave-info">


<?php echo date(
    'd M Y',
    strtotime(
        $leave['leave_date']
    )
); ?>


·


<span class="leave-type">


<?php echo strtoupper(
    htmlspecialchars(
        $leave['leave_type']
    )
); ?>


</span>


</div>


<?php if(
    !empty($leave['reason'])
): ?>


<div class="leave-info">

<?php echo htmlspecialchars(
    $leave['reason']
); ?>


</div>


<?php endif; ?>


</div>


<form method="POST">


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


<input
type="hidden"
name="doctor_id"
value="<?php echo
$selectedDoctor;
?>"
>


<input
type="hidden"
name="week_offset"
value="<?php echo
$weekOffset;
?>"
>


<button
type="submit"
class="delete-leave"
onclick="return confirm('Remove this leave?');"
>
Remove
</button>


</form>


</div>


<?php endforeach; ?>


<?php else: ?>


<div
style="
color:#94a3b8;
font-size:12px;
padding:10px 0;
"
>

No leave or MC for this doctor this week.

</div>


<?php endif; ?>


</div>


</div>


</div>


<script>

/* =========================
   WEEK NAVIGATION
========================= */

function goWeek(week){

    const doctor=
        document.getElementById(
            'doctorFilter'
        ).value;

    window.location.href=
        'doctorschedule.php?week='+
        encodeURIComponent(week)+
        '&doctor='+
        encodeURIComponent(doctor);
}


/* =========================
   DOCTOR CHANGE
========================= */

document
.getElementById('doctorFilter')
?.addEventListener(
    'change',
    function(){

        window.location.href=
            'doctorschedule.php?week=<?php echo
            $weekOffset;
            ?>&doctor='+
            encodeURIComponent(
                this.value
            );

    }
);


/* =========================
   APPOINTMENT MODAL
========================= */

function openAppointmentModal(data){

    document.getElementById(
        'detailService'
    ).textContent=
        data.service||
        'Appointment';


    document.getElementById(
        'detailServiceBox'
    ).textContent=
        data.service||
        'Appointment';


    document.getElementById(
        'detailPatient'
    ).textContent=
        data.patient||
        'Unknown patient';


    document.getElementById(
        'detailDoctor'
    ).textContent=
        data.doctor||
        'Not assigned';


    document.getElementById(
        'detailDate'
    ).textContent=
        formatDate(
            data.date
        );


    document.getElementById(
        'detailTime'
    ).textContent=
        formatTime(
            data.start
        )+
        ' - '+
        (
            data.end
            ?formatTime(data.end)
            :'—'
        );


    document.getElementById(
        'detailDuration'
    ).textContent=
        (data.duration||0)+
        ' min';


    document.getElementById(
        'detailPhone'
    ).textContent=
        data.phone||
        'No phone number';


    document.getElementById(
        'detailNotes'
    ).textContent=
        data.notes||
        'No notes.';


    const statusElement=
        document.getElementById(
            'detailStatus'
        );


    const status=
        String(
            data.status||
            'approved'
        ).toLowerCase();


    statusElement.className=
        'detail-status '+
        (
            status==='completed'
            ?'completed'
            :'approved'
        );


    statusElement.textContent=
        status.toUpperCase();


    document
        .getElementById(
            'appointmentModal'
        )
        .classList
        .add('open');


    document.body.style.overflow=
        'hidden';
}


function closeAppointmentModal(){

    document
        .getElementById(
            'appointmentModal'
        )
        .classList
        .remove('open');

    document.body.style.overflow='';
}


/* =========================
   LEAVE MODAL
========================= */

function openLeaveModal(){

    document
        .getElementById(
            'leaveModal'
        )
        .classList
        .add('open');

    document.body.style.overflow=
        'hidden';
}


function closeLeaveModal(){

    document
        .getElementById(
            'leaveModal'
        )
        .classList
        .remove('open');

    document.body.style.overflow='';
}


/* =========================
   DATE FORMAT
========================= */

function formatDate(value){

    if(!value){
        return'-';
    }


    const date=
        new Date(
            value+
            'T00:00:00'
        );


    if(
        isNaN(
            date.getTime()
        )
    ){

        return value;
    }


    return date.toLocaleDateString(
        'en-MY',
        {
            day:'2-digit',
            month:'short',
            year:'numeric'
        }
    );
}


/* =========================
   TIME FORMAT
========================= */

function formatTime(value){

    if(!value){
        return'—';
    }


    const parts=
        value
        .substring(0,5)
        .split(':');


    if(parts.length!==2){
        return value;
    }


    let hour=
        parseInt(
            parts[0],
            10
        );


    const minute=
        parts[1];


    const suffix=
        hour>=12
        ?'PM'
        :'AM';


    hour=hour%12;


    if(hour===0){
        hour=12;
    }


    return hour+
        ':'+
        minute+
        ' '+
        suffix;
}


/* =========================
   MODAL BACKDROP
========================= */

document
.getElementById(
    'appointmentModal'
)
.addEventListener(
    'click',
    function(e){

        if(e.target===this){

            closeAppointmentModal();
        }

    }
);


document
.getElementById(
    'leaveModal'
)
.addEventListener(
    'click',
    function(e){

        if(e.target===this){

            closeLeaveModal();
        }

    }
);


/* =========================
   ESCAPE
========================= */

document.addEventListener(
    'keydown',
    function(e){

        if(e.key==='Escape'){

            closeAppointmentModal();
            closeLeaveModal();

        }

    }
);

</script>


</body>
</html>