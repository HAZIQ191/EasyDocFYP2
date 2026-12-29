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
$currentPage='dashboard';
$pageHeading='Dashboard';


/* TOTAL DOCTORS */

$doctorStmt=$db->prepare("
    SELECT COUNT(*)
    FROM doctors
    WHERE clinic_id=?
");
$doctorStmt->execute([$clinicId]);
$totalDoctors=(int)$doctorStmt->fetchColumn();


/* TOTAL APPOINTMENTS */

$appStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE clinic_id=?
");
$appStmt->execute([$clinicId]);
$totalAppointments=(int)$appStmt->fetchColumn();


/* PENDING */

$pendingStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE clinic_id=?
    AND status='pending'
");
$pendingStmt->execute([$clinicId]);
$totalPending=(int)$pendingStmt->fetchColumn();


/* APPROVED */

$approvedStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE clinic_id=?
    AND status='approved'
");
$approvedStmt->execute([$clinicId]);
$totalApproved=(int)$approvedStmt->fetchColumn();


/* COMPLETED */

$completedStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE clinic_id=?
    AND status='completed'
");
$completedStmt->execute([$clinicId]);
$totalCompleted=(int)$completedStmt->fetchColumn();


/* REJECTED */

$rejectedStmt=$db->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE clinic_id=?
    AND status='rejected'
");
$rejectedStmt->execute([$clinicId]);
$totalRejected=(int)$rejectedStmt->fetchColumn();


/* RECENT APPOINTMENTS */

$recentStmt=$db->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.service,
        p.full_name,
        d.full_name AS doctor_name
    FROM appointments a
    JOIN patients p
        ON a.patient_id=p.id
    LEFT JOIN doctors d
        ON a.doctor_id=d.id
    WHERE a.clinic_id=?
    ORDER BY a.id DESC
    LIMIT 6
");
$recentStmt->execute([$clinicId]);
$recentAppointments=$recentStmt->fetchAll(PDO::FETCH_ASSOC);


/* STATUS PERCENTAGE */

$statusTotal=max($totalAppointments,1);

$pendingPercent=round(($totalPending/$statusTotal)*100);
$approvedPercent=round(($totalApproved/$statusTotal)*100);
$completedPercent=round(($totalCompleted/$statusTotal)*100);
$rejectedPercent=round(($totalRejected/$statusTotal)*100);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Clinic Dashboard - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">
</head>

<body>

<div class="layout">
<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
<?php include 'includes/header.php'; ?>

<div class="page-content">

<p class="page-subtitle" style="margin-top:4px;">Welcome back, <?php echo $clinicName; ?> — here's how your clinic is doing today.</p>


<!-- STAT CARDS -->

<div class="stats-grid">

<div class="stat-card">
<div class="stat-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M16 2v4M8 2v4M3 10h18"/>
</svg>
</div>
<div>
<div class="stat-title">Appointments</div>
<div class="stat-number"><?php echo $totalAppointments; ?></div>
<div class="stat-sub">All time total</div>
</div>
</div>

<div class="stat-card">
<div class="stat-icon icon-warn">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<circle cx="12" cy="12" r="10"/>
<path d="M12 6v6l4 2"/>
</svg>
</div>
<div>
<div class="stat-title">Requests</div>
<div class="stat-number"><?php echo $totalPending; ?></div>
<div class="stat-sub">Awaiting your review</div>
</div>
</div>

<div class="stat-card">
<div class="stat-icon icon-ok">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<path d="M20 6L9 17l-5-5"/>
</svg>
</div>
<div>
<div class="stat-title">Approved</div>
<div class="stat-number"><?php echo $totalApproved; ?></div>
<div class="stat-sub">Confirmed appointments</div>
</div>
</div>

<div class="stat-card">
<div class="stat-icon icon-info">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<path d="M5 12l4 4L19 6"/>
</svg>
</div>
<div>
<div class="stat-title">Completed</div>
<div class="stat-number"><?php echo $totalCompleted; ?></div>
<div class="stat-sub">Finished visits</div>
</div>
</div>

<div class="stat-card">
<div class="stat-icon icon-bad">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<circle cx="12" cy="12" r="9"/>
<path d="M8 8l8 8M16 8l-8 8"/>
</svg>
</div>
<div>
<div class="stat-title">Rejected</div>
<div class="stat-number"><?php echo $totalRejected; ?></div>
<div class="stat-sub">Declined requests</div>
</div>
</div>

</div>


<!-- MAIN GRID -->

<div class="dashboard-grid cols-3">


<!-- RECENT APPOINTMENTS -->

<div class="panel">

<div class="panel-head">
<h2 class="panel-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
Recent Appointments
</h2>

<a href="clinicappointments.php" class="panel-link">
View All
</a>
</div>

<div class="panel-body flush">

<div class="table-wrap">

<table>

<thead>
<tr>
<th>Patient</th>
<th>Doctor</th>
<th>Date</th>
<th>Status</th>
</tr>
</thead>

<tbody>

<?php if(count($recentAppointments)>0): ?>

<?php foreach($recentAppointments as $a): ?>

<?php
$status=strtolower($a['status']??'pending');

if(!in_array($status,['pending','approved','rejected','completed'],true)){
    $status='pending';
}
?>

<tr>

<td>
<div class="cell-strong"><?php echo htmlspecialchars($a['full_name']); ?></div>
<div class="cell-muted" style="font-size:11.5px;margin-top:2px;"><?php echo htmlspecialchars($a['service']); ?></div>
</td>

<td>
<?php echo htmlspecialchars($a['doctor_name']??'Not assigned'); ?>
</td>

<td>
<?php echo htmlspecialchars($a['appointment_date']); ?><br>
<span class="cell-muted" style="font-size:11px;">
<?php echo !empty($a['appointment_time'])?htmlspecialchars(date('g:i A',strtotime($a['appointment_time']))):'-'; ?>
</span>
</td>

<td>
<span class="status <?php echo $status; ?>">
<?php echo strtoupper($status==='pending'?'REQUEST':$status); ?>
</span>
</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="4">
<div class="empty-state">
<div class="empty-state-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
</div>
<h3>No appointments yet</h3>
<p>New patient bookings will appear here.</p>
</div>
</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>


<!-- APPOINTMENT STATUS -->

<div class="panel">

<div class="panel-head">
<h2 class="panel-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
Appointment Status
</h2>
</div>

<div class="panel-body">

<div class="summary-row">

<div class="summary-top">
<span class="summary-label">Requests</span>
<span class="summary-value"><?php echo $totalPending; ?></span>
</div>

<div class="progress">
<span class="progress-bar warn" style="width:<?php echo $pendingPercent; ?>%"></span>
</div>

</div>


<div class="summary-row">

<div class="summary-top">
<span class="summary-label">Approved</span>
<span class="summary-value"><?php echo $totalApproved; ?></span>
</div>

<div class="progress">
<span class="progress-bar ok" style="width:<?php echo $approvedPercent; ?>%"></span>
</div>

</div>


<div class="summary-row">

<div class="summary-top">
<span class="summary-label">Completed</span>
<span class="summary-value"><?php echo $totalCompleted; ?></span>
</div>

<div class="progress">
<span class="progress-bar info" style="width:<?php echo $completedPercent; ?>%"></span>
</div>

</div>


<div class="summary-row">

<div class="summary-top">
<span class="summary-label">Rejected</span>
<span class="summary-value"><?php echo $totalRejected; ?></span>
</div>

<div class="progress">
<span class="progress-bar bad" style="width:<?php echo $rejectedPercent; ?>%"></span>
</div>

</div>

</div>

</div>


<!-- QUICK ACTIONS -->

<div class="panel">

<div class="panel-head">
<h2 class="panel-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
Quick Actions
</h2>
</div>

<div class="panel-body">

<div class="quick-grid">

<a href="clinicappointments.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M16 2v4M8 2v4M3 10h18"/>
</svg>
</div>

<div class="quick-title">
Appointment Management
</div>

<div class="quick-desc">
Approve or reject patient booking requests.
</div>

</a>


<a href="cliniccompletedappointments.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<path d="M9 12l2 2 4-4"/>
<circle cx="12" cy="12" r="9"/>
</svg>
</div>

<div class="quick-title">
Completed Appointments
</div>

<div class="quick-desc">
View completed appointment history.
</div>

</a>


<a href="clinicadddoctor.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
<circle cx="9" cy="7" r="4"/>
<path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
</svg>
</div>

<div class="quick-title">
Doctor Management
</div>

<div class="quick-desc">
Add and manage clinic doctors.
</div>

</a>


<a href="doctorschedule.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<circle cx="12" cy="12" r="9"/>
<path d="M12 7v5l3 2"/>
</svg>
</div>

<div class="quick-title">
Doctor Schedule
</div>

<div class="quick-desc">
View working hours and appointment schedule.
</div>

</a>

</div>

</div>

</div>

</div>


<!-- BOTTOM GRID -->

<div class="bottom-grid">


<!-- CLINIC OVERVIEW -->

<div class="panel">

<div class="panel-head">

<h2 class="panel-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M9 13h1M14 9h1M14 13h1"/></svg>
Clinic Overview
</h2>

</div>

<div class="panel-body">

<div class="mini-stat-grid">

<div class="mini-stat">
<div class="mini-label">Doctors</div>
<div class="mini-number"><?php echo $totalDoctors; ?></div>
<div class="mini-sub">Registered doctors</div>
</div>

<div class="mini-stat">
<div class="mini-label">Requests</div>
<div class="mini-number"><?php echo $totalPending; ?></div>
<div class="mini-sub">Need approval</div>
</div>

<div class="mini-stat">
<div class="mini-label">Approved</div>
<div class="mini-number"><?php echo $totalApproved; ?></div>
<div class="mini-sub">Upcoming appointments</div>
</div>

<div class="mini-stat">
<div class="mini-label">Completed</div>
<div class="mini-number"><?php echo $totalCompleted; ?></div>
<div class="mini-sub">Finished appointments</div>
</div>

</div>

</div>

</div>


<!-- CLINIC ACTIONS -->

<div class="panel">

<div class="panel-head">

<h2 class="panel-title">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
Clinic Actions
</h2>

</div>

<div class="panel-body">

<div class="quick-grid">

<a href="clinicprofile.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M9 13h1M14 9h1M14 13h1"/></svg>
</div>

<div class="quick-title">
Clinic Profile
</div>

<div class="quick-desc">
Update clinic information and contact details.
</div>

</a>


<a href="doctorleave.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M8 15l2 2 5-5"/></svg>
</div>

<div class="quick-title">
Doctor Leave
</div>

<div class="quick-desc">
Manage doctor MC and leave dates.
</div>

</a>


<a href="doctorservices.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
</div>

<div class="quick-title">
Doctor Services
</div>

<div class="quick-desc">
Manage services available for your doctors.
</div>

</a>


<a href="cliniccompletedappointments.php" class="quick-card">

<div class="quick-icon">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
</div>

<div class="quick-title">
Treatment History
</div>

<div class="quick-desc">
Review completed patient appointments.
</div>

</a>

</div>

</div>

</div>

</div>

</div>

<?php include 'includes/footer.php'; ?>

</div>
</div>

</body>
</html>