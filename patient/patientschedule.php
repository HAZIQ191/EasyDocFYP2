<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='patient'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$patientId=(int)$_SESSION['user_id'];
$currentPage='schedule';


/* PATIENT */

$patientStmt=$db->prepare("
    SELECT
        id,
        full_name,
        email
    FROM patients
    WHERE id=?
    LIMIT 1
");

$patientStmt->execute([$patientId]);
$patient=$patientStmt->fetch(PDO::FETCH_ASSOC);

if(!$patient){
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$patientName=htmlspecialchars($patient['full_name']??'Patient');
$patientEmail=htmlspecialchars($patient['email']??'');
$patientInitial=strtoupper(substr(trim($patient['full_name']??'P'),0,1));


/* WEEK */

$weekParam=$_GET['week']??'';

if($weekParam!==''){

    $requestedDate=DateTime::createFromFormat('Y-m-d',$weekParam);

    if($requestedDate&&$requestedDate->format('Y-m-d')===$weekParam){

        $monday=clone $requestedDate;

        if((int)$monday->format('N')!==1){
            $monday->modify('monday this week');
        }

    }else{

        $monday=new DateTime('monday this week');
    }

}else{

    $monday=new DateTime('monday this week');
}


$weekDates=[];

for($i=0;$i<7;$i++){

    $date=clone $monday;
    $date->modify("+{$i} days");

    $weekDates[]=$date;
}

$weekStart=$weekDates[0]->format('Y-m-d');
$weekEnd=$weekDates[6]->format('Y-m-d');


/* HELPERS */

function timeToMinutes($time){

    if(!$time){
        return 0;
    }

    $parts=explode(':',substr($time,0,5));

    if(count($parts)<2){
        return 0;
    }

    return((int)$parts[0]*60)+(int)$parts[1];
}


function formatCalendarTime($minutes){

    return date(
        'g:i A',
        strtotime(
            sprintf(
                '%02d:%02d:00',
                intdiv($minutes,60),
                $minutes%60
            )
        )
    );
}


/* APPOINTMENTS */

$stmt=$db->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.end_time,
        a.duration_minutes,
        a.service,
        a.status,
        a.notes,
        d.full_name AS doctor_name,
        c.name AS clinic_name
    FROM appointments a
    LEFT JOIN doctors d
        ON a.doctor_id=d.id
    LEFT JOIN clinics c
        ON a.clinic_id=c.id
    WHERE a.patient_id=?
    AND a.status IN('approved','completed')
    AND a.appointment_date BETWEEN ? AND ?
    ORDER BY
        a.appointment_date ASC,
        a.appointment_time ASC,
        a.id ASC
");

$stmt->execute([
    $patientId,
    $weekStart,
    $weekEnd
]);

$appointments=$stmt->fetchAll(PDO::FETCH_ASSOC);
$appointmentsByDate=[];

foreach($appointments as $appointment){

    $date=$appointment['appointment_date'];

    $start=timeToMinutes($appointment['appointment_time']);
    $end=timeToMinutes($appointment['end_time']);

    if($end<=$start){
        $end=$start+30;
    }

    $appointment['_start_minutes']=$start;
    $appointment['_end_minutes']=$end;

    if(!isset($appointmentsByDate[$date])){
        $appointmentsByDate[$date]=[];
    }

    $appointmentsByDate[$date][]=$appointment;
}


/* OVERLAP LAYOUT */

$appointmentLayoutByDate=[];

foreach($appointmentsByDate as $date=>$dayAppointments){

    usort($dayAppointments,function($a,$b){

        if($a['_start_minutes']===$b['_start_minutes']){
            return $a['_end_minutes']<=>$b['_end_minutes'];
        }

        return $a['_start_minutes']<=>$b['_start_minutes'];
    });

    $groups=[];
    $currentGroup=[];
    $groupEnd=0;

    foreach($dayAppointments as $appointment){

        $start=$appointment['_start_minutes'];
        $end=$appointment['_end_minutes'];

        if(empty($currentGroup)||$start<$groupEnd){

            $currentGroup[]=$appointment;
            $groupEnd=max($groupEnd,$end);

        }else{

            $groups[]=$currentGroup;
            $currentGroup=[$appointment];
            $groupEnd=$end;
        }
    }

    if(!empty($currentGroup)){
        $groups[]=$currentGroup;
    }

    $appointmentLayoutByDate[$date]=[];

    foreach($groups as $group){

        $columns=[];
        $items=[];

        foreach($group as $appointment){

            $placed=false;

            foreach($columns as $columnIndex=>$lastEnd){

                if($appointment['_start_minutes']>=$lastEnd){

                    $columns[$columnIndex]=$appointment['_end_minutes'];

                    $items[]=[
                        'appointment'=>$appointment,
                        'column'=>$columnIndex
                    ];

                    $placed=true;
                    break;
                }
            }

            if(!$placed){

                $columnIndex=count($columns);

                $columns[]=$appointment['_end_minutes'];

                $items[]=[
                    'appointment'=>$appointment,
                    'column'=>$columnIndex
                ];
            }
        }

        $totalColumns=max(1,count($columns));

        foreach($items as $item){

            $id=(int)$item['appointment']['id'];

            $appointmentLayoutByDate[$date][$id]=[
                'column'=>$item['column'],
                'total_columns'=>$totalColumns
            ];
        }
    }
}


/* CALENDAR SETTINGS */

$calendarStart=6*60;
$calendarEnd=22*60;
$slotMinutes=30;
$rowHeight=18;

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Schedule - EasyDoc</title>
<link rel="stylesheet" href="../css/patientdashboard.css">

<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap');

.schedule-page{
    --paper:#FAFCFB;
    --paper-raised:#FFFFFF;
    --ink:#0F172A;
    --ink-soft:#64748B;
    --ink-faint:#94A3AD;
    --line:#DBE5E1;
    --line-strong:#C7D6D1;
    --accent:#0A7B6C;
    --accent-tint:#E6F7F4;
    --approved:#0A7B6C;
    --approved-tint:#E6F7F4;
    --completed:#64748B;
    --completed-tint:#EEF1F3;
    --serif:'Fraunces',Georgia,serif;
    --sans:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
    --mono:'IBM Plex Mono',ui-monospace,monospace;

    padding:32px 40px 60px;
    background:var(--paper);
    min-height:calc(100vh - 58px);
    font-family:var(--sans);
    color:var(--ink);
}

.schedule-header{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    margin-bottom:26px;
    padding-bottom:18px;
    border-bottom:1px solid var(--line-strong);
}

.schedule-title{
    margin:6px 0 0;
    font-family:var(--serif);
    font-size:32px;
    font-weight:600;
    color:var(--ink);
    letter-spacing:-.01em;
}

.schedule-subtitle{
    margin-top:6px;
    color:var(--ink-soft);
    font-size:13px;
    font-family:var(--sans);
}

.schedule-header > div::before{
    content:'PATIENT PORTAL · WEEKLY VIEW';
    display:block;
    font-family:var(--mono);
    font-size:10px;
    font-weight:600;
    letter-spacing:.14em;
    color:var(--accent);
}

.patient-schedule-calendar-card{
    background:var(--paper-raised);
    border:1px solid var(--line-strong);
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 1px 2px rgba(32,36,42,.04);
}

.patient-schedule-controls{
    padding:14px 20px;
    display:flex;
    align-items:center;
    gap:14px;
    border-bottom:1px solid var(--line);
}

.patient-schedule-navigation{
    display:flex;
    align-items:center;
    gap:6px;
    margin-left:auto;
}

.patient-schedule-nav-btn{
    width:30px;
    height:30px;
    border:1px solid var(--line-strong);
    background:var(--paper-raised);
    border-radius:6px;
    cursor:pointer;
    font-size:15px;
    font-family:var(--serif);
    color:var(--ink);
    display:flex;
    align-items:center;
    justify-content:center;
    transition:.15s;
}
.patient-schedule-nav-btn:hover{
    border-color:var(--accent);
    color:var(--accent);
}

.patient-schedule-today-btn{
    height:30px;
    padding:0 14px;
    border:1px solid var(--accent);
    background:var(--accent);
    border-radius:6px;
    font-family:var(--mono);
    font-size:10px;
    font-weight:600;
    letter-spacing:.1em;
    color:var(--paper-raised);
    cursor:pointer;
    transition:.15s;
}
.patient-schedule-today-btn:hover{
    background:#075E52;
    border-color:#075E52;
}

.patient-schedule-current-week{
    min-width:150px;
    text-align:center;
    font-family:var(--mono);
    font-size:11.5px;
    font-weight:600;
    letter-spacing:.02em;
    color:var(--ink);
}

.patient-schedule-status-legend{
    display:flex;
    gap:20px;
    align-items:center;
    padding:10px 20px;
    border-bottom:1px solid var(--line);
    color:var(--ink-soft);
    font-family:var(--mono);
    font-size:10px;
    font-weight:500;
    letter-spacing:.03em;
    text-transform:uppercase;
}
.patient-schedule-legend-item{
    display:flex;
    align-items:center;
    gap:6px;
}
.patient-schedule-legend-dot{
    width:9px;
    height:9px;
    border-radius:2px;
}
.patient-schedule-legend-approved{background:var(--approved)}
.patient-schedule-legend-completed{background:var(--completed)}

.patient-schedule-calendar-wrapper{overflow-x:auto}
.patient-schedule-calendar{min-width:940px}

.patient-schedule-day-header{
    display:grid;
    grid-template-columns:60px repeat(7,1fr);
    border-bottom:1px solid var(--line-strong);
    background:var(--paper);
}
.patient-schedule-time-header{
    padding:10px 8px;
    color:var(--ink-faint);
    font-family:var(--mono);
    font-size:9px;
    font-weight:600;
    letter-spacing:.08em;
    text-transform:uppercase;
    display:flex;
    align-items:center;
}

.patient-schedule-day-header-cell{
    padding:10px 6px 9px;
    text-align:center;
    border-left:1px solid var(--line);
    position:relative;
}
.patient-schedule-day-header-cell.today{
    background:var(--accent-tint);
}
.patient-schedule-day-header-cell.today::after{
    content:'';
    position:absolute;
    left:50%;
    bottom:0;
    transform:translateX(-50%);
    width:22px;
    height:2px;
    background:var(--accent);
    border-radius:2px;
}

.patient-schedule-day-name{
    display:block;
    font-family:var(--mono);
    font-size:9.5px;
    color:var(--ink-faint);
    font-weight:600;
    letter-spacing:.08em;
}
.patient-schedule-day-number{
    font-family:var(--serif);
    font-size:19px;
    font-weight:600;
    margin-top:2px;
    color:var(--ink);
}
.patient-schedule-day-header-cell.today .patient-schedule-day-number{color:var(--accent)}
.patient-schedule-day-header-cell.today .patient-schedule-day-name{color:var(--accent)}

.patient-schedule-calendar-body{display:grid;grid-template-columns:60px repeat(7,1fr)}
.patient-schedule-time-column{border-right:1px solid var(--line-strong)}

.patient-schedule-time-slot-label{
    height:18px;
    display:flex;
    align-items:flex-start;
    justify-content:flex-end;
    padding:2px 8px;
    color:var(--ink-faint);
    font-family:var(--mono);
    font-size:8.5px;
    border-bottom:1px solid transparent;
    box-sizing:border-box;
}

.patient-schedule-day-column{
    position:relative;
    border-left:1px solid var(--line);
    background-image:linear-gradient(to bottom,var(--line) 1px,transparent 1px);
    background-size:100% 18px;
    min-height:576px;
}
.patient-schedule-day-column.weekend{background-color:#F3F7F6}

.patient-schedule-appointment{
    position:absolute;
    left:3px;
    right:3px;
    border-radius:4px;
    padding:3px 6px 3px 8px;
    overflow:hidden;
    cursor:pointer;
    border-left:3px solid;
    transition:.15s ease;
    z-index:5;
    box-sizing:border-box;
    background:var(--paper-raised);
    border-top:1px solid var(--line);
    border-right:1px solid var(--line);
    border-bottom:1px solid var(--line);
    box-shadow:0 1px 2px rgba(32,36,42,.05);
}
.patient-schedule-appointment:hover{
    transform:translateY(-1px);
    box-shadow:0 4px 10px rgba(32,36,42,.14);
    z-index:10;
}

.patient-schedule-appointment-time{
    font-family:var(--mono);
    font-size:8.5px;
    font-weight:600;
    margin-bottom:1px;
    color:var(--ink-soft);
}
.patient-schedule-appointment-service{
    font-family:var(--serif);
    font-size:10px;
    font-weight:600;
    line-height:1.2;
    color:var(--ink);
}
.patient-schedule-appointment-doctor{
    font-size:8px;
    margin-top:2px;
    font-weight:500;
    color:var(--ink-soft);
}
.patient-schedule-appointment-clinic{
    font-size:8px;
    color:var(--ink-faint);
    margin-top:1px;
}

.patient-schedule-appointment.approved{border-left-color:var(--approved);background:linear-gradient(to right,var(--approved-tint) 0%,var(--paper-raised) 18px)}
.patient-schedule-appointment.completed{border-left-color:var(--completed);background:linear-gradient(to right,var(--completed-tint) 0%,var(--paper-raised) 18px)}

.patient-schedule-info{
    padding:10px 20px;
    background:var(--paper);
    border-top:1px solid var(--line);
    color:var(--ink-faint);
    font-family:var(--mono);
    font-size:10px;
    letter-spacing:.03em;
    text-align:center;
}


/* APPOINTMENT MODAL — styled as a patient visit ticket */
/* IMPORTANT: unique class names so patientdashboard.css cannot clash */

.appointment-modal-overlay{
    position:fixed;
    inset:0;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
    background:rgba(32,36,42,.55);
    z-index:5000;
    opacity:0;
    visibility:hidden;
    pointer-events:none;
    transition:opacity .2s ease,visibility .2s ease;
    font-family:'Inter',sans-serif;
}

.appointment-modal-overlay.open{
    opacity:1;
    visibility:visible;
    pointer-events:auto;
}

.appointment-modal{
    width:100%;
    max-width:520px;
    max-height:90vh;
    overflow-y:auto;
    background:#FFFFFF;
    border-radius:6px;
    padding:0;
    box-shadow:0 24px 60px rgba(32,36,42,.32);
    transform:translateY(18px) scale(.98);
    transition:transform .2s ease;
    position:relative;
}

.appointment-modal-overlay.open .appointment-modal{
    transform:translateY(0) scale(1);
}

.appointment-modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:18px 24px;
    border-bottom:1px dashed #DBE5E1;
}

.appointment-modal-title{
    font-family:'IBM Plex Mono',monospace;
    font-size:10.5px;
    font-weight:600;
    letter-spacing:.14em;
    text-transform:uppercase;
    color:#64748B;
}

.appointment-modal-close{
    width:28px;
    height:28px;
    border:1px solid #DBE5E1;
    background:#FFFFFF;
    border-radius:5px;
    cursor:pointer;
    font-size:15px;
    line-height:1;
    color:#0F172A;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:.15s;
}
.appointment-modal-close:hover{
    border-color:#0A7B6C;
    color:#0A7B6C;
}

.appointment-modal-top{
    padding:22px 24px 20px;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:16px;
    position:relative;
}

.appointment-modal-patient-name{
    font-family:'Fraunces',Georgia,serif;
    font-size:23px;
    font-weight:600;
    color:#0F172A;
    letter-spacing:-.01em;
}

.appointment-modal-status{
    display:inline-flex;
    align-items:center;
    padding:5px 12px;
    border-radius:3px;
    font-family:'IBM Plex Mono',monospace;
    font-size:10px;
    font-weight:600;
    letter-spacing:.12em;
    border:1.5px solid;
    transform:rotate(-3deg);
    flex-shrink:0;
    margin-top:4px;
}

.appointment-modal-status.approved{
    background:#E6F7F4;
    color:#0A7B6C;
    border-color:#0A7B6C;
}

.appointment-modal-status.completed{
    background:#EEF1F3;
    color:#64748B;
    border-color:#64748B;
}

/* perforated tear line — the signature detail */
.appointment-modal-top::after{
    content:'';
    position:absolute;
    left:24px;
    right:24px;
    bottom:0;
    height:0;
    border-bottom:1px dashed #DBE5E1;
}

.appointment-modal-grid{
    display:flex;
    flex-direction:column;
    padding:6px 24px 4px;
}

.appointment-modal-box{
    display:flex;
    align-items:baseline;
    justify-content:space-between;
    gap:12px;
    padding:10px 0;
    border-bottom:1px solid #DBE5E1;
}
.appointment-modal-box:last-child{border-bottom:none}

.appointment-modal-label{
    font-family:'IBM Plex Mono',monospace;
    font-size:9.5px;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:.1em;
    color:#94A3AD;
    white-space:nowrap;
}

.appointment-modal-value{
    font-family:'Inter',sans-serif;
    font-size:13.5px;
    font-weight:600;
    line-height:1.4;
    color:#0F172A;
    text-align:right;
    word-break:break-word;
}

.appointment-modal-notes-section{
    padding:16px 24px 24px;
}

.appointment-modal-notes-title{
    font-family:'IBM Plex Mono',monospace;
    font-size:9.5px;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:.1em;
    color:#94A3AD;
    margin-bottom:8px;
}

.appointment-modal-notes{
    background:#FAFCFB;
    border:1px solid #DBE5E1;
    border-radius:5px;
    padding:14px;
    font-family:'Inter',sans-serif;
    font-size:13px;
    line-height:1.65;
    color:#334155;
    min-height:20px;
    white-space:pre-wrap;
    word-break:break-word;
}

@media(max-width:700px){

    .schedule-page{
        padding:18px 16px 40px;
    }

    .schedule-title{
        font-size:24px;
    }

    .schedule-header{
        flex-direction:column;
        align-items:flex-start;
        gap:6px;
    }

    .patient-schedule-controls{
        flex-wrap:wrap;
    }

    .patient-schedule-calendar{
        min-width:840px;
    }

    .appointment-modal-top{
        flex-direction:column;
    }

    .appointment-modal-status{
        transform:rotate(0deg);
    }

}
</style>
</head>

<body>

<?php include 'includes/header.php'; ?>

<div class="schedule-page">

<div class="schedule-header">

<div>
<h1 class="schedule-title">Your Schedule</h1>
<div class="schedule-subtitle">Approved and completed visits, organized by week.</div>
</div>

</div>


<div class="patient-schedule-calendar-card">

<div class="patient-schedule-controls">

<div class="patient-schedule-navigation">

<button type="button" class="patient-schedule-today-btn" id="patientScheduleTodayBtn">
TODAY
</button>

<button type="button" class="patient-schedule-nav-btn" id="patientSchedulePrevBtn">
‹
</button>

<div class="patient-schedule-current-week">
<?php echo $weekDates[0]->format('d M').' - '.$weekDates[6]->format('d M Y'); ?>
</div>

<button type="button" class="patient-schedule-nav-btn" id="patientScheduleNextBtn">
›
</button>

</div>

</div>


<div class="patient-schedule-status-legend">

<div class="patient-schedule-legend-item">
<span class="patient-schedule-legend-dot patient-schedule-legend-approved"></span>
Approved
</div>

<div class="patient-schedule-legend-item">
<span class="patient-schedule-legend-dot patient-schedule-legend-completed"></span>
Completed
</div>

</div>


<div class="patient-schedule-calendar-wrapper">

<div class="patient-schedule-calendar">


<div class="patient-schedule-day-header">

<div class="patient-schedule-time-header">
Time
</div>


<?php foreach($weekDates as $date): ?>

<?php
$isToday=$date->format('Y-m-d')===date('Y-m-d');
?>

<div class="patient-schedule-day-header-cell <?php echo $isToday?'today':''; ?>">

<div class="patient-schedule-day-name">
<?php echo strtoupper($date->format('D')); ?>
</div>

<div class="patient-schedule-day-number">
<?php echo $date->format('d'); ?>
</div>

</div>

<?php endforeach; ?>

</div>


<div class="patient-schedule-calendar-body">


<div class="patient-schedule-time-column">

<?php for($m=$calendarStart;$m<$calendarEnd;$m+=$slotMinutes): ?>

<div class="patient-schedule-time-slot-label">

<?php if(($m-$calendarStart)%120===0): ?>
<?php echo formatCalendarTime($m); ?>
<?php endif; ?>

</div>

<?php endfor; ?>

</div>


<?php foreach($weekDates as $index=>$date): ?>

<?php

$dateKey=$date->format('Y-m-d');
$dayAppointments=$appointmentsByDate[$dateKey]??[];
$isWeekend=$index>=5;

?>

<div class="patient-schedule-day-column <?php echo $isWeekend?'weekend':''; ?>">


<?php foreach($dayAppointments as $appointment): ?>

<?php

$appointmentId=(int)$appointment['id'];

$layout=$appointmentLayoutByDate[$dateKey][$appointmentId]??[
    'column'=>0,
    'total_columns'=>1
];

$start=$appointment['_start_minutes'];
$end=$appointment['_end_minutes'];

$top=(($start-$calendarStart)/$slotMinutes)*$rowHeight;

$height=max(
    28,
    (($end-$start)/$slotMinutes)*$rowHeight-2
);

$column=$layout['column'];
$totalColumns=$layout['total_columns'];

$leftPercent=($column/$totalColumns)*100;
$widthPercent=(1/$totalColumns)*100;

$eventData=[
    'patient'=>$patientName,
    'clinic'=>$appointment['clinic_name']??'Clinic',
    'doctor'=>$appointment['doctor_name']??'Doctor',
    'service'=>$appointment['service']??'Appointment',
    'date'=>$appointment['appointment_date'],
    'start'=>$appointment['appointment_time'],
    'end'=>$appointment['end_time']??'',
    'duration'=>(int)$appointment['duration_minutes'],
    'status'=>strtolower($appointment['status']??'approved'),
    'notes'=>$appointment['notes']??''
];

$eventJson=json_encode(
    $eventData,
    JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT
);

$eventStatusClass=$appointment['status']==='completed'
    ?'completed'
    :'approved';

?>

<div
class="patient-schedule-appointment <?php echo $eventStatusClass; ?>"
data-appointment='<?php echo htmlspecialchars($eventJson,ENT_QUOTES,'UTF-8'); ?>'
style="<?php echo 'top:'.$top.'px;height:'.$height.'px;left:calc('.$leftPercent.'% + 3px);width:calc('.$widthPercent.'% - 6px);'; ?>"
>

<div class="patient-schedule-appointment-time">
<?php echo date('g:i A',strtotime($appointment['appointment_time'])); ?>
-
<?php echo !empty($appointment['end_time'])?date('g:i A',strtotime($appointment['end_time'])):'—'; ?>
</div>

<div class="patient-schedule-appointment-service">
<?php echo htmlspecialchars($appointment['service']??'Appointment'); ?>
</div>

<div class="patient-schedule-appointment-doctor">
<?php echo htmlspecialchars($appointment['doctor_name']??'Doctor'); ?>
</div>

<div class="patient-schedule-appointment-clinic">
<?php echo htmlspecialchars($appointment['clinic_name']??'Clinic'); ?>
</div>

</div>

<?php endforeach; ?>

</div>

<?php endforeach; ?>

</div>

</div>

</div>


<div class="patient-schedule-info">
Click an appointment to view its details.
</div>

</div>

</div>


<?php include 'includes/footer.php'; ?>


<!-- APPOINTMENT MODAL -->

<div
class="appointment-modal-overlay"
id="appointmentModal"
>

<div
class="appointment-modal"
role="dialog"
aria-modal="true"
aria-labelledby="appointmentModalTitle"
>

<div class="appointment-modal-header">

<div
class="appointment-modal-title"
id="appointmentModalTitle"
>
Visit Record
</div>

<button
type="button"
class="appointment-modal-close"
id="appointmentModalClose"
aria-label="Close appointment details"
>
×
</button>

</div>


<div class="appointment-modal-top">

<div
class="appointment-modal-patient-name"
id="appointmentModalPatient"
>
<?php echo $patientName; ?>
</div>

<span
class="appointment-modal-status approved"
id="appointmentModalStatus"
>
APPROVED
</span>

</div>


<div class="appointment-modal-grid">


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Service
</div>

<div
class="appointment-modal-value"
id="appointmentModalService"
>
-
</div>

</div>


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Date
</div>

<div
class="appointment-modal-value"
id="appointmentModalDate"
>
-
</div>

</div>


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Time
</div>

<div
class="appointment-modal-value"
id="appointmentModalTime"
>
-
</div>

</div>


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Duration
</div>

<div
class="appointment-modal-value"
id="appointmentModalDuration"
>
-
</div>

</div>


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Doctor
</div>

<div
class="appointment-modal-value"
id="appointmentModalDoctor"
>
-
</div>

</div>


<div class="appointment-modal-box">

<div class="appointment-modal-label">
Clinic
</div>

<div
class="appointment-modal-value"
id="appointmentModalClinic"
>
-
</div>

</div>


</div>


<div class="appointment-modal-notes-section">

<div class="appointment-modal-notes-title">
Patient Notes
</div>

<div
class="appointment-modal-notes"
id="appointmentModalNotes"
>
No notes.
</div>

</div>


</div>

</div>


<script>

let patientScheduleWeekStart=
    new Date(
        '<?php echo $weekStart; ?>T00:00:00'
    );


function formatScheduleDate(date){

    const year=
        date.getFullYear();

    const month=
        String(
            date.getMonth()+1
        ).padStart(2,'0');

    const day=
        String(
            date.getDate()
        ).padStart(2,'0');

    return(
        year+
        '-'+
        month+
        '-'+
        day
    );
}


function changePatientScheduleWeek(direction){

    patientScheduleWeekStart.setDate(
        patientScheduleWeekStart.getDate()+
        direction*7
    );

    window.location.href=
        'patientschedule.php?week='+
        encodeURIComponent(
            formatScheduleDate(
                patientScheduleWeekStart
            )
        );
}


function goPatientScheduleToday(){

    window.location.href=
        'patientschedule.php';
}


function formatScheduleLongDate(value){

    if(!value){
        return'-';
    }

    const date=
        new Date(
            value+
            'T00:00:00'
        );

    if(isNaN(date.getTime())){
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


function formatScheduleTime(value){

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

    hour=
        hour%12;

    if(hour===0){
        hour=12;
    }

    return(
        hour+
        ':'+
        minute+
        ' '+
        suffix
    );
}


/* MODAL */

const appointmentModal=
    document.getElementById(
        'appointmentModal'
    );

const appointmentModalClose=
    document.getElementById(
        'appointmentModalClose'
    );


function openAppointmentModal(data){

    document.getElementById(
        'appointmentModalPatient'
    ).textContent=
        data.patient||'Patient';

    document.getElementById(
        'appointmentModalService'
    ).textContent=
        data.service||'Appointment';

    document.getElementById(
        'appointmentModalDate'
    ).textContent=
        formatScheduleLongDate(
            data.date
        );

    document.getElementById(
        'appointmentModalTime'
    ).textContent=
        formatScheduleTime(
            data.start
        )+
        ' - '+
        formatScheduleTime(
            data.end
        );

    document.getElementById(
        'appointmentModalDuration'
    ).textContent=
        (data.duration||0)+
        ' min';

    document.getElementById(
        'appointmentModalDoctor'
    ).textContent=
        data.doctor||'Doctor';

    document.getElementById(
        'appointmentModalClinic'
    ).textContent=
        data.clinic||'Clinic';

    document.getElementById(
        'appointmentModalNotes'
    ).textContent=
        data.notes||'No notes.';


    const statusElement=
        document.getElementById(
            'appointmentModalStatus'
        );


    if(data.status==='completed'){

        statusElement.className=
            'appointment-modal-status completed';

        statusElement.textContent=
            'COMPLETED';

    }else{

        statusElement.className=
            'appointment-modal-status approved';

        statusElement.textContent=
            'APPROVED';
    }


    appointmentModal.classList.add(
        'open'
    );

    document.body.style.overflow=
        'hidden';
}


function closeAppointmentModal(){

    appointmentModal.classList.remove(
        'open'
    );

    document.body.style.overflow=
        '';
}


function readAppointmentData(element){

    const rawData=
        element.getAttribute(
            'data-appointment'
        );

    if(!rawData){
        return null;
    }

    try{

        return JSON.parse(
            rawData
        );

    }catch(error){

        console.error(
            'Appointment data error:',
            error
        );

        return null;
    }
}


/* APPOINTMENT CLICK */

document.querySelectorAll(
    '.patient-schedule-appointment'
).forEach(function(appointment){

    appointment.addEventListener(
        'click',
        function(event){

            event.preventDefault();
            event.stopPropagation();

            const data=
                readAppointmentData(
                    appointment
                );

            if(data){

                openAppointmentModal(
                    data
                );
            }

        }
    );

});


/* NAVIGATION */

document.getElementById(
    'patientScheduleTodayBtn'
).addEventListener(
    'click',
    function(){

        goPatientScheduleToday();

    }
);


document.getElementById(
    'patientSchedulePrevBtn'
).addEventListener(
    'click',
    function(){

        changePatientScheduleWeek(-1);

    }
);


document.getElementById(
    'patientScheduleNextBtn'
).addEventListener(
    'click',
    function(){

        changePatientScheduleWeek(1);

    }
);


/* CLOSE MODAL */

appointmentModalClose.addEventListener(
    'click',
    function(){

        closeAppointmentModal();

    }
);


appointmentModal.addEventListener(
    'click',
    function(event){

        if(
            event.target===
            appointmentModal
        ){

            closeAppointmentModal();
        }

    }
);


document.addEventListener(
    'keydown',
    function(event){

        if(event.key==='Escape'){

            if(
                appointmentModal.classList.contains(
                    'open'
                )
            ){

                closeAppointmentModal();
            }

        }

    }
);

</script>
<?php include 'includes/ai-widget.php'; ?>
</body>
</html>