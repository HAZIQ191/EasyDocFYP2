<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$doctorId=(int)$_SESSION['user_id'];
$currentPage='dashboard';


/* GET DOCTOR */
$doctorStmt=$db->prepare("
    SELECT
        d.id,
        d.full_name,
        d.clinic_id,
        c.name AS clinic_name
    FROM doctors d
    LEFT JOIN clinics c ON d.clinic_id=c.id
    WHERE d.id=?
    LIMIT 1
");

$doctorStmt->execute([$doctorId]);
$doctor=$doctorStmt->fetch(PDO::FETCH_ASSOC);

if(!$doctor){
    die('Doctor not found.');
}

$doctorName=$doctor['full_name'];
$clinicName=$doctor['clinic_name']??'Clinic';
$clinicId=(int)$doctor['clinic_id'];

$doctorInitial='D';

if(trim($doctorName)!==''){
    $doctorInitial=strtoupper(
        substr(trim($doctorName),0,1)
    );
}


/* TODAY'S APPOINTMENTS */
$todayStmt=$db->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        p.full_name AS patient_name
    FROM appointments a
    INNER JOIN patients p
        ON a.patient_id=p.id
    WHERE a.doctor_id=?
    AND a.clinic_id=?
    AND a.appointment_date=CURDATE()
    AND a.status IN('pending','approved','completed')
    ORDER BY a.appointment_time ASC,a.id ASC
");

$todayStmt->execute([
    $doctorId,
    $clinicId
]);

$todayAppointments=$todayStmt->fetchAll(PDO::FETCH_ASSOC);


/* COMPLETED TREATMENTS */
$completedStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE doctor_id=?
    AND clinic_id=?
    AND status='completed'
");

$completedStmt->execute([
    $doctorId,
    $clinicId
]);

$totalCompleted=(int)$completedStmt->fetchColumn();


/* MY PATIENTS */
$patientsStmt=$db->prepare("
    SELECT COUNT(DISTINCT patient_id)
    FROM appointments
    WHERE doctor_id=?
    AND clinic_id=?
");

$patientsStmt->execute([
    $doctorId,
    $clinicId
]);

$totalPatients=(int)$patientsStmt->fetchColumn();


/* UPCOMING APPOINTMENTS */
$upcomingStmt=$db->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        p.full_name AS patient_name
    FROM appointments a
    INNER JOIN patients p
        ON a.patient_id=p.id
    WHERE a.doctor_id=?
    AND a.clinic_id=?
    AND a.status='approved'
    AND(
        a.appointment_date>CURDATE()
        OR(
            a.appointment_date=CURDATE()
            AND a.appointment_time>=CURTIME()
        )
    )
    ORDER BY
        a.appointment_date ASC,
        a.appointment_time ASC,
        a.id ASC
    LIMIT 6
");

$upcomingStmt->execute([
    $doctorId,
    $clinicId
]);

$upcomingAppointments=$upcomingStmt->fetchAll(PDO::FETCH_ASSOC);


/* HELPERS */
function dashboardTime($time){
    return $time?date('g:i A',strtotime($time)):'—';
}

function dashboardDay($date){
    return $date?date('D',strtotime($date)):'—';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Doctor Dashboard - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
.dashboard-page{
    max-width:1200px;
    margin:0 auto;
}


/* WELCOME */
.dashboard-welcome{
    display:flex;
    align-items:center;
    margin-bottom:27px;
}

.welcome-title{
    margin:0;
    color:#17202a;
    font-family:'Trebuchet MS',Arial,sans-serif;
    font-size:31px;
    font-weight:700;
    letter-spacing:-.5px;
    line-height:1.25;
}

.welcome-title span{
    color:#0a7b6c;
    font-weight:800;
}

.welcome-subtitle{
    margin:8px 0 0;
    color:#64748b;
    font-family:'Trebuchet MS',Arial,sans-serif;
    font-size:13px;
    font-weight:400;
    letter-spacing:.05px;
}


/* STATS */
.stats-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:22px;
}

.stat-card{
    position:relative;
    background:#fff;
    border:1px solid #e2f0eb;
    border-radius:18px;
    padding:21px;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
    overflow:hidden;
}

.stat-card:after{
    content:'';
    position:absolute;
    width:75px;
    height:75px;
    right:-28px;
    bottom:-28px;
    border-radius:50%;
    background:#f0faf8;
}

.stat-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:13px;
}

.stat-title{
    font-size:11px;
    font-weight:800;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.03em;
}

.stat-icon{
    width:36px;
    height:36px;
    border-radius:11px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#e6f7f4;
    color:#0a7b6c;
    font-size:16px;
    font-weight:800;
    position:relative;
    z-index:1;
}

.stat-number{
    font-size:32px;
    font-weight:800;
    color:#0f172a;
    line-height:1;
    position:relative;
    z-index:1;
}


/* GENERAL CARD */
.card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:18px;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
    overflow:hidden;
    margin-bottom:20px;
}

.card-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:20px 20px 15px;
}

.card-heading{
    min-width:0;
}

.card-title{
    margin:0;
    font-size:18px;
    font-weight:800;
    color:#0f172a;
}

.card-subtitle{
    margin:4px 0 0;
    color:#94a3b8;
    font-size:11px;
}

.card-link{
    color:#0a7b6c;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
    white-space:nowrap;
}

.card-link:hover{
    text-decoration:underline;
}


/* TODAY'S SCHEDULE */
.schedule-list{
    padding:0 20px 20px;
}

.schedule-item{
    display:flex;
    align-items:center;
    gap:13px;
    padding:14px 0;
    border-top:1px solid #eef2f7;
}

.schedule-item:first-child{
    border-top:none;
    padding-top:4px;
}

.schedule-time{
    width:76px;
    flex:0 0 76px;
    font-size:12px;
    font-weight:800;
    color:#0f172a;
}

.schedule-dot{
    width:9px;
    height:9px;
    flex:0 0 9px;
    border-radius:50%;
    background:#22c55e;
    box-shadow:0 0 0 4px #dcfce7;
}

.schedule-dot.pending{
    background:#f59e0b;
    box-shadow:0 0 0 4px #fef3c7;
}

.schedule-dot.completed{
    background:#14b8a6;
    box-shadow:0 0 0 4px #ccfbf1;
}

.schedule-info{
    flex:1;
    min-width:0;
}

.schedule-patient{
    font-size:13px;
    font-weight:800;
    color:#0f172a;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.schedule-service{
    margin-top:4px;
    font-size:11px;
    color:#64748b;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.schedule-duration{
    color:#94a3b8;
}

.status{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:6px 10px;
    border-radius:999px;
    font-size:9px;
    font-weight:800;
    text-transform:uppercase;
    white-space:nowrap;
}

.status.pending{
    background:#fef3c7;
    color:#92400e;
}

.status.approved{
    background:#dcfce7;
    color:#166534;
}

.status.completed{
    background:#ccfbf1;
    color:#115e59;
}


/* UPCOMING */
.upcoming-list{
    padding:0 20px 20px;
}

.upcoming-item{
    display:flex;
    align-items:center;
    gap:14px;
    padding:14px 0;
    border-top:1px solid #eef2f7;
}

.upcoming-item:first-child{
    border-top:none;
    padding-top:4px;
}

.upcoming-date{
    width:78px;
    flex:0 0 78px;
    padding:8px 9px;
    border:1px solid #dff1ed;
    border-radius:11px;
    background:#f5fbf9;
    text-align:center;
}

.upcoming-day{
    color:#0a7b6c;
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
}

.upcoming-date-number{
    margin-top:2px;
    color:#0f172a;
    font-size:12px;
    font-weight:800;
}

.upcoming-time{
    margin-top:3px;
    color:#64748b;
    font-size:10px;
    font-weight:700;
}

.upcoming-info{
    flex:1;
    min-width:0;
}

.upcoming-patient{
    color:#0f172a;
    font-size:13px;
    font-weight:800;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.upcoming-service{
    margin-top:4px;
    color:#64748b;
    font-size:11px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}


/* EMPTY STATE */
.empty-state{
    padding:42px 18px;
    text-align:center;
    color:#64748b;
    font-size:13px;
}

.empty-icon{
    width:42px;
    height:42px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:0 auto 10px;
    background:#f0fdfa;
    color:#0a7b6c;
    font-size:18px;
    font-weight:800;
}


/* QUICK ACCESS */
.quick-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:14px;
    padding:0 20px 20px;
}

.quick-card{
    display:block;
    text-decoration:none;
    padding:18px;
    border:1px solid #e2e8f0;
    border-radius:14px;
    background:#f8fafc;
    color:#0f172a;
    transition:.18s ease;
}

.quick-card:hover{
    transform:translateY(-2px);
    border-color:#0a7b6c;
    background:#f4fbf9;
    box-shadow:0 7px 18px rgba(15,23,42,.06);
}

.quick-icon{
    width:38px;
    height:38px;
    border-radius:11px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#e6f7f4;
    color:#0a7b6c;
    font-weight:800;
    margin-bottom:11px;
}

.quick-title{
    font-size:13px;
    font-weight:800;
}

.quick-desc{
    margin-top:5px;
    font-size:11px;
    line-height:1.5;
    color:#64748b;
}


/* RESPONSIVE */
@media(max-width:900px){

    .stats-grid{
        grid-template-columns:1fr 1fr;
    }

    .quick-grid{
        grid-template-columns:1fr 1fr;
    }

}

@media(max-width:650px){

    .stats-grid{
        grid-template-columns:1fr;
    }

    .quick-grid{
        grid-template-columns:1fr;
    }

    .welcome-title{
        font-size:25px;
        line-height:1.3;
    }

    .schedule-item,
    .upcoming-item{
        align-items:flex-start;
    }

    .schedule-time{
        width:67px;
        flex-basis:67px;
    }

    .status{
        display:none;
    }

}

@media(max-width:450px){

    .card-header{
        padding-left:16px;
        padding-right:16px;
    }

    .schedule-list,
    .upcoming-list{
        padding-left:16px;
        padding-right:16px;
    }

    .quick-grid{
        padding-left:16px;
        padding-right:16px;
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

<div class="dashboard-page">


<!-- WELCOME -->

<div class="dashboard-welcome">

<div>

<h1 class="welcome-title">
Welcome back, <span>Dr. <?php echo htmlspecialchars($doctorName); ?></span>
</h1>

<p class="welcome-subtitle">
Here's what's happening with your appointments today.
</p>

</div>

</div>


<!-- STATS -->

<div class="stats-grid">


<div class="stat-card">

<div class="stat-top">

<div class="stat-title">
Today's Appointments
</div>

<div class="stat-icon">
◷
</div>

</div>

<div class="stat-number">
<?php echo count($todayAppointments); ?>
</div>

</div>


<div class="stat-card">

<div class="stat-top">

<div class="stat-title">
Completed Treatments
</div>

<div class="stat-icon">
✓
</div>

</div>

<div class="stat-number">
<?php echo $totalCompleted; ?>
</div>

</div>


<div class="stat-card">

<div class="stat-top">

<div class="stat-title">
My Patients
</div>

<div class="stat-icon">
+
</div>

</div>

<div class="stat-number">
<?php echo $totalPatients; ?>
</div>

</div>


</div>


<!-- TODAY'S SCHEDULE -->

<div class="card">

<div class="card-header">

<div class="card-heading">

<h2 class="card-title">
Today's Schedule
</h2>

<p class="card-subtitle">
Your appointments for today
</p>

</div>


<a
href="doctorappointments.php"
class="card-link"
>
View all
</a>

</div>


<div class="schedule-list">

<?php if(!empty($todayAppointments)): ?>

<?php foreach($todayAppointments as $appointment): ?>

<?php

$status=strtolower(
    $appointment['status']??'pending'
);

if(!in_array(
    $status,
    ['pending','approved','completed'],
    true
)){
    $status='pending';
}

?>

<div class="schedule-item">


<div class="schedule-time">

<?php
echo dashboardTime(
    $appointment['appointment_time']
);
?>

</div>


<div class="schedule-dot <?php echo $status; ?>"></div>


<div class="schedule-info">

<div class="schedule-patient">

<?php
echo htmlspecialchars(
    $appointment['patient_name']
);
?>

</div>


<div class="schedule-service">

<?php
echo htmlspecialchars(
    $appointment['service']??
    'Appointment'
);
?>

<span class="schedule-duration">
·
<?php
echo (int)(
    $appointment['duration_minutes']??0
);
?>
min
</span>

</div>

</div>


<span class="status <?php echo $status; ?>">

<?php

echo strtoupper(
    $status==='pending'
    ?'REQUEST'
    :$status
);

?>

</span>


</div>

<?php endforeach; ?>


<?php else: ?>

<div class="empty-state">

<div class="empty-icon">
✓
</div>

No appointments scheduled for today.

</div>

<?php endif; ?>

</div>

</div>


<!-- UPCOMING APPOINTMENTS -->

<div class="card">

<div class="card-header">

<div class="card-heading">

<h2 class="card-title">
Upcoming Appointments
</h2>

<p class="card-subtitle">
Your next approved appointments
</p>

</div>


<a
href="doctormyschedule.php"
class="card-link"
>
View schedule
</a>

</div>


<div class="upcoming-list">

<?php if(!empty($upcomingAppointments)): ?>

<?php foreach($upcomingAppointments as $appointment): ?>

<div class="upcoming-item">


<div class="upcoming-date">

<div class="upcoming-day">

<?php
echo dashboardDay(
    $appointment['appointment_date']
);
?>

</div>


<div class="upcoming-date-number">

<?php
echo date(
    'd M',
    strtotime(
        $appointment['appointment_date']
    )
);
?>

</div>


<div class="upcoming-time">

<?php
echo dashboardTime(
    $appointment['appointment_time']
);
?>

</div>

</div>


<div class="upcoming-info">

<div class="upcoming-patient">

<?php
echo htmlspecialchars(
    $appointment['patient_name']
);
?>

</div>


<div class="upcoming-service">

<?php
echo htmlspecialchars(
    $appointment['service']??
    'Appointment'
);
?>

<?php if(!empty($appointment['duration_minutes'])): ?>

·
<?php
echo (int)$appointment['duration_minutes'];
?>
min

<?php endif; ?>

</div>

</div>


<span class="status approved">
APPROVED
</span>


</div>

<?php endforeach; ?>


<?php else: ?>

<div class="empty-state">

<div class="empty-icon">
◷
</div>

No upcoming appointments.

</div>

<?php endif; ?>

</div>

</div>


<!-- QUICK ACCESS -->

<div class="card">

<div class="card-header">

<div class="card-heading">

<h2 class="card-title">
Quick Access
</h2>

<p class="card-subtitle">
Quickly access your most-used pages
</p>

</div>

</div>


<div class="quick-grid">


<!-- APPOINTMENTS -->

<a
href="doctorappointments.php"
class="quick-card"
>

<div class="quick-icon">
✓
</div>

<div class="quick-title">
My Appointments
</div>

<div class="quick-desc">
Review appointment requests, appointments and completed treatments.
</div>

</a>


<!-- SCHEDULE -->

<a
href="doctormyschedule.php"
class="quick-card"
>

<div class="quick-icon">
◷
</div>

<div class="quick-title">
My Schedule
</div>

<div class="quick-desc">
View your weekly calendar and manage your appointment times.
</div>

</a>


<!-- PROFILE -->

<a
href="doctorprofile.php"
class="quick-card"
>

<div class="quick-icon">
◯
</div>

<div class="quick-title">
My Profile
</div>

<div class="quick-desc">
View and update your personal information and account settings.
</div>

</a>


</div>

</div>


</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>

</div>

</body>
</html>