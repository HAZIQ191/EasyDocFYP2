<?php
require_once __DIR__.'/../config/db.php';
startSecureSession();

if(!isset($_SESSION['logged_in'])||$_SESSION['role']!=='doctor'){
    header("Location: ../login.php");
    exit;
}

$db=getDB();
$doctorId=(int)$_SESSION['user_id'];
$currentPage='schedule';

$doctorStmt=$db->prepare("
    SELECT d.id,d.full_name,d.clinic_id,c.name AS clinic_name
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
$clinicId=(int)$doctor['clinic_id'];
$clinicName=$doctor['clinic_name']??'Clinic';

function timeToMinutes($time){
    if(!$time)return 0;
    $parts=explode(':',substr($time,0,5));
    if(count($parts)<2)return 0;
    return ((int)$parts[0]*60)+(int)$parts[1];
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

/* WEEK */
$weekOffset=(int)($_GET['week']??0);
$monday=new DateTime('monday this week');

if($weekOffset!==0){
    $monday->modify(($weekOffset>0?'+':'').$weekOffset.' week');
}

$weekDates=[];

for($i=0;$i<7;$i++){
    $date=clone $monday;
    $date->modify("+{$i} days");
    $weekDates[]=$date;
}

$weekStart=$weekDates[0]->format('Y-m-d');
$weekEnd=$weekDates[6]->format('Y-m-d');

/* APPROVED + COMPLETED APPOINTMENTS */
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
        p.full_name AS patient_name
    FROM appointments a
    INNER JOIN patients p
        ON a.patient_id=p.id
    WHERE a.doctor_id=?
    AND a.clinic_id=?
    AND a.status IN('approved','completed')
    AND a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date ASC,a.appointment_time ASC,a.id ASC
");
$stmt->execute([
    $doctorId,
    $clinicId,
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
                'total_columns'=>$totalColumns,
                'appointment'=>$item['appointment']
            ];
        }
    }
}

/* CALENDAR SETTINGS */
$calendarStart=6*60;
$calendarEnd=22*60;
$slotMinutes=30;
$rowHeight=22;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Schedule - EasyDoc</title>
<link rel="stylesheet" href="../css/clinicdashboard.css">

<style>
*{
    box-sizing:border-box;
}

html,body{
    margin:0;
    padding:0;
    min-height:100%;
}

body{
    font-family:'Segoe UI',system-ui,-apple-system,BlinkMacSystemFont,Roboto,Arial,sans-serif;
    color:#0f172a;
    background:#f4f8f7;
}

.layout{
    min-height:100vh;
    display:flex;
    align-items:stretch;
}

.main-content{
    min-width:0;
    min-height:100vh;
    flex:1;
    display:flex;
    flex-direction:column;
}

.page-content{
    flex:1;
    min-width:0;
    padding:26px 32px 30px;
}




/* SCHEDULE TOOLBAR */
.schedule-toolbar-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    box-shadow:0 2px 10px rgba(15,23,42,.05);
    overflow:hidden;
    margin-bottom:12px;
}

.schedule-toolbar{
    display:flex;
    align-items:center;
    gap:8px;
    padding:11px 15px;
}

.schedule-toolbar button{
    padding:8px 11px;
    border:1px solid #dbe5e7;
    border-radius:8px;
    background:#fff;
    color:#334155;
    font-size:12px;
    cursor:pointer;
    transition:.15s ease;
}

.schedule-toolbar button:hover{
    border-color:#0a7b6c;
    color:#0a7b6c;
}

.schedule-toolbar .today-btn{
    font-weight:700;
}

.schedule-toolbar .nav-btn{
    font-size:16px;
    padding:6px 11px;
}

.schedule-toolbar-spacer{
    flex:1;
}

.schedule-week-label{
    font-weight:800;
    color:#17332f;
    font-size:13px;
}

.schedule-doctor-name{
    font-size:12px;
    font-weight:700;
    color:#17332f;
}

.schedule-clinic-name{
    font-size:11px;
    color:#64748b;
}

.schedule-legend{
    display:flex;
    gap:15px;
    align-items:center;
    flex-wrap:wrap;
    padding:8px 15px;
    border-top:1px solid #eef2f4;
    font-size:11px;
    color:#64748b;
}

.schedule-legend-item{
    display:flex;
    align-items:center;
    gap:5px;
}

.schedule-legend-dot{
    width:8px;
    height:8px;
    border-radius:50%;
}

.schedule-dot-approved{
    background:#22c55e;
}

.schedule-dot-completed{
    background:#14b8a6;
}

/* CALENDAR */
.schedule-calendar-card{
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 2px 10px rgba(15,23,42,.05);
}

.schedule-calendar-wrap{
    width:100%;
    overflow:auto;
}

.schedule-calendar{
    min-width:1000px;
}

.schedule-calendar-head{
    display:grid;
    grid-template-columns:70px repeat(7,1fr);
    background:#f8fafc;
    border-bottom:1px solid #e2e8f0;
}

.schedule-time-head{
    padding:8px;
    font-size:11px;
    font-weight:700;
    color:#64748b;
}

.schedule-day-head{
    padding:7px;
    text-align:center;
    border-left:1px solid #e2e8f0;
}

.schedule-day-head.today{
    background:#eefbf8;
}

.schedule-day-name{
    display:block;
    font-size:10px;
    text-transform:uppercase;
    font-weight:700;
    color:#64748b;
}

.schedule-day-date{
    display:block;
    font-size:17px;
    font-weight:800;
    color:#17332f;
    margin-top:2px;
}

.schedule-calendar-body{
    display:grid;
    grid-template-columns:70px repeat(7,1fr);
}

.schedule-time-column{
    position:relative;
}

.schedule-time-cell{
    height:22px;
    border-bottom:1px solid #eef2f4;
    padding:2px 7px;
    text-align:right;
    font-size:9px;
    color:#94a3b8;
}

.schedule-day-column{
    position:relative;
    min-height:704px;
    border-left:1px solid #e2e8f0;
    background-image:linear-gradient(
        to bottom,
        #eef2f4 1px,
        transparent 1px
    );
    background-size:100% 22px;
}

.schedule-day-column.weekend{
    background-color:#fafbfc;
}

.schedule-event{
    position:absolute;
    border-radius:7px;
    padding:4px 6px;
    overflow:hidden;
    cursor:pointer;
    border-left:3px solid;
    font-size:9px;
    line-height:1.25;
    z-index:3;
    box-sizing:border-box;
    transition:.15s;
}

.schedule-event:hover{
    transform:translateY(-1px);
    box-shadow:0 4px 9px rgba(15,23,42,.12);
    z-index:10;
}

.schedule-event-time{
    font-weight:800;
    margin-bottom:2px;
    font-size:9px;
}

.schedule-event-patient{
    font-weight:800;
    font-size:10px;
}

.schedule-event-service{
    font-size:8px;
    margin-top:1px;
}

.schedule-event.approved{
    background:#dcfce7;
    border-color:#22c55e;
    color:#166534;
}

.schedule-event.completed{
    background:#ccfbf1;
    border-color:#14b8a6;
    color:#115e59;
}

.schedule-calendar-footer{
    padding:8px 15px;
    border-top:1px solid #eef2f4;
    color:#64748b;
    font-size:10px;
}


/* MODAL */
.schedule-modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.45);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:20px;
}

.schedule-modal-overlay.open{
    display:flex;
}

.schedule-detail-modal{
    width:100%;
    max-width:570px;
    background:#fff;
    border-radius:20px;
    padding:26px;
    box-shadow:0 20px 50px rgba(0,0,0,.18);
    max-height:90vh;
    overflow-y:auto;
}

.schedule-modal-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.schedule-modal-head h3{
    margin:0;
    font-size:23px;
    color:#17332f;
}

.schedule-close-btn{
    border:none;
    background:#f1f5f9;
    width:36px;
    height:36px;
    border-radius:50%;
    font-size:19px;
    cursor:pointer;
}

.schedule-detail-top{
    background:#f8fafc;
    border-radius:13px;
    padding:15px;
    margin-bottom:18px;
}

.schedule-detail-patient{
    font-size:20px;
    font-weight:800;
    color:#17332f;
    margin-bottom:6px;
}

.schedule-detail-status{
    display:inline-block;
    padding:7px 12px;
    border-radius:999px;
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
}

.schedule-detail-status.approved{
    background:#dcfce7;
    color:#166534;
}

.schedule-detail-status.completed{
    background:#ccfbf1;
    color:#115e59;
}

.schedule-detail-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
}

.schedule-detail-box{
    border:1px solid #e2e8f0;
    border-radius:11px;
    padding:12px;
}

.schedule-detail-label{
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:.05em;
    color:#64748b;
    font-weight:800;
    margin-bottom:5px;
}

.schedule-detail-value{
    font-size:14px;
    color:#1e293b;
    font-weight:600;
    line-height:1.5;
    word-break:break-word;
}

.schedule-detail-section{
    margin-top:17px;
}

.schedule-detail-section-title{
    font-size:12px;
    text-transform:uppercase;
    font-weight:800;
    color:#64748b;
    margin-bottom:7px;
}

.schedule-detail-notes{
    background:#f8fafc;
    border-radius:11px;
    padding:13px;
    font-size:14px;
    line-height:1.7;
    color:#475569;
    white-space:pre-wrap;
    word-break:break-word;
}

/* RESPONSIVE */
@media(max-width:900px){
    .page-content{
        padding:22px 18px 28px;
    }
}

@media(max-width:700px){
    .schedule-toolbar{
        flex-wrap:wrap;
    }

    .schedule-toolbar-spacer{
        display:none;
    }

    .schedule-detail-grid{
        grid-template-columns:1fr;
    }

}

@media(max-width:500px){
    .page-content{
        padding:16px 12px 22px;
    }

    .schedule-toolbar{
        padding:10px;
    }
}

.page-header{margin-bottom:28px}.page-title{font-size:36px;font-weight:800;margin:0 0 8px;color:#0f172a}.page-subtitle{margin:0;color:#64748b}.filter-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(15,23,42,.05)}.toolbar{display:flex;gap:12px;align-items:center}.search-box{flex:1;position:relative}.search-box input{width:100%;box-sizing:border-box;padding:13px 15px 13px 42px;border:1px solid #dbe5e7;border-radius:10px;font-size:14px;background:#fff}.search-box input:focus{outline:none;border-color:#0a7b6c}.search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#64748b}.status-filter{width:170px;padding:13px 14px;border:1px solid #dbe5e7;border-radius:10px;background:#fff;color:#334155;font-size:14px}.status-filter:focus{outline:none;border-color:#0a7b6c}.result-count{font-size:13px;color:#64748b;margin:0 0 12px}.table-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.05)}.table-wrap{overflow-x:auto}.table-card table{width:100%;min-width:1150px;border-collapse:collapse}.table-card thead{background:#f5faf9}.table-card th{padding:17px 16px;text-align:left;font-size:12px;color:#00695c;font-weight:700;text-transform:uppercase;white-space:nowrap}.table-card td{padding:18px 16px;border-top:1px solid #eef2f7;font-size:13px;color:#334155;vertical-align:middle}.table-card tbody tr:hover{background:#fafdfc}.patient-name{font-weight:700;color:#0f172a}.notes-cell{max-width:220px;line-height:18px;word-break:break-word}.read-more{border:none;background:none;color:#0a7b6c;font-size:12px;font-weight:700;padding:4px 0 0;cursor:pointer}.status{display:inline-block;padding:7px 12px;border-radius:999px;font-size:10px;font-weight:800;text-transform:uppercase;white-space:nowrap}.pending{background:#fef3c7;color:#92400e}.approved{background:#dcfce7;color:#166534}.completed{background:#dbeafe;color:#1d4ed8}.action-wrap{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.action-btn{border:none;border-radius:8px;padding:9px 12px;font-size:11px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;white-space:nowrap}.complete-btn{background:#0a7b6c;color:#fff}.complete-btn:hover{background:#08685d}.view-btn{background:#eff6ff;color:#1d4ed8}.view-btn:hover{background:#dbeafe}.waiting{color:#64748b;font-size:12px;font-weight:600}.empty-state{text-align:center;padding:70px 20px;color:#64748b}.no-result{display:none;text-align:center;padding:40px;color:#64748b}.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:9999;padding:20px}.modal-overlay.open{display:flex}.modal{width:100%;max-width:620px;max-height:90vh;overflow-y:auto;background:#fff;border-radius:20px;padding:26px;box-shadow:0 20px 50px rgba(0,0,0,.18)}.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.modal-head h3{margin:0;font-size:22px;color:#0f172a}.close-btn{border:none;background:#f1f5f9;width:35px;height:35px;border-radius:50%;font-size:18px;cursor:pointer}.record-meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px}.meta-box{background:#f8fafc;border-radius:10px;padding:12px}.meta-label{font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:5px}.meta-value{font-size:14px;color:#0f172a;font-weight:600}.detail-section{margin-bottom:17px}.detail-label{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:700;margin-bottom:6px}.detail-value{font-size:14px;line-height:1.7;color:#334155;white-space:pre-wrap;word-break:break-word}.attachment-btn{display:inline-block;border:none;background:#0a7b6c;color:#fff;border-radius:9px;padding:10px 14px;font-size:12px;font-weight:700;cursor:pointer}.attachment-modal{max-width:900px;height:85vh;display:flex;flex-direction:column}.attachment-modal iframe{width:100%;height:100%;border:none;border-radius:12px;background:#f8fafc}@media(max-width:700px){.toolbar{flex-direction:column}.search-box,.status-filter{width:100%;min-width:0}.record-meta{grid-template-columns:1fr}}

</style>
</head>

<body>

<div class="layout">

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <?php include 'includes/header.php'; ?>

        <div class="page-content">

            <div class="schedule-toolbar-card">

                <div class="schedule-toolbar">

                    <div>
                        <div class="schedule-doctor-name">
                            Dr. <?php echo htmlspecialchars($doctorName); ?>
                        </div>

                        <div class="schedule-clinic-name">
                            <?php echo htmlspecialchars($clinicName); ?>
                        </div>
                    </div>

                    <div class="schedule-toolbar-spacer"></div>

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
                        onclick="goWeek(<?php echo $weekOffset-1; ?>)"
                    >
                        ‹
                    </button>

                    <div class="schedule-week-label">
                        <?php
                        echo $weekDates[0]->format('d M').
                             ' - '.
                             $weekDates[6]->format('d M Y');
                        ?>
                    </div>

                    <button
                        type="button"
                        class="nav-btn"
                        onclick="goWeek(<?php echo $weekOffset+1; ?>)"
                    >
                        ›
                    </button>

                </div>

                <div class="schedule-legend">

                    <div class="schedule-legend-item">
                        <span class="schedule-legend-dot schedule-dot-approved"></span>
                        Approved
                    </div>

                    <div class="schedule-legend-item">
                        <span class="schedule-legend-dot schedule-dot-completed"></span>
                        Completed
                    </div>

                </div>

            </div>

            <div class="schedule-calendar-card">

                <div class="schedule-calendar-wrap">

                    <div class="schedule-calendar">

                        <div class="schedule-calendar-head">

                            <div class="schedule-time-head">
                                Time
                            </div>

                            <?php foreach($weekDates as $date): ?>

                                <?php
                                $isToday=
                                    $date->format('Y-m-d')===
                                    date('Y-m-d');
                                ?>

                                <div
                                    class="schedule-day-head <?php echo $isToday?'today':''; ?>"
                                >

                                    <span class="schedule-day-name">
                                        <?php echo $date->format('D'); ?>
                                    </span>

                                    <span class="schedule-day-date">
                                        <?php echo $date->format('d'); ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="schedule-calendar-body">

                            <div class="schedule-time-column">

                                <?php for($m=$calendarStart;$m<$calendarEnd;$m+=$slotMinutes): ?>

                                    <div class="schedule-time-cell">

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

                                <div
                                    class="schedule-day-column <?php echo $isWeekend?'weekend':''; ?>"
                                >

                                    <?php foreach($dayAppointments as $appointment): ?>

                                        <?php
                                        $appointmentId=(int)$appointment['id'];

                                        $layout=
                                            $appointmentLayoutByDate[$dateKey][$appointmentId]??[
                                                'column'=>0,
                                                'total_columns'=>1,
                                                'appointment'=>$appointment
                                            ];

                                        $start=$appointment['_start_minutes'];
                                        $end=$appointment['_end_minutes'];

                                        $top=
                                            (($start-$calendarStart)/
                                            $slotMinutes)*
                                            $rowHeight;

                                        $height=max(
                                            30,
                                            (($end-$start)/
                                            $slotMinutes)*
                                            $rowHeight-3
                                        );

                                        $column=$layout['column'];
                                        $totalColumns=$layout['total_columns'];

                                        $leftPercent=
                                            ($column/$totalColumns)*100;

                                        $widthPercent=
                                            (1/$totalColumns)*100;

                                        $eventData=[
                                            'patient'=>$appointment['patient_name']??'Unknown patient',
                                            'service'=>$appointment['service']??'Appointment',
                                            'date'=>$appointment['appointment_date'],
                                            'start'=>$appointment['appointment_time'],
                                            'end'=>$appointment['end_time']??'',
                                            'duration'=>(int)$appointment['duration_minutes'],
                                            'phone'=>$appointment['patient_phone']??'',
                                            'notes'=>$appointment['notes']??'',
                                            'status'=>strtolower($appointment['status']??'approved')
                                        ];

                                        $eventJson=json_encode(
                                            $eventData,
                                            JSON_HEX_TAG|
                                            JSON_HEX_AMP|
                                            JSON_HEX_APOS|
                                            JSON_HEX_QUOT
                                        );

                                        $eventStatusClass=
                                            $appointment['status']==='completed'
                                            ?'completed'
                                            :'approved';
                                        ?>

                                        <div
                                            class="schedule-event <?php echo $eventStatusClass; ?>"
                                            style="<?php
                                                echo
                                                    'top:'.$top.'px;'.
                                                    'height:'.$height.'px;'.
                                                    'left:calc('.$leftPercent.'% + 3px);'.
                                                    'width:calc('.$widthPercent.'% - 6px);';
                                            ?>"
                                            onclick='openAppointmentModal(<?php echo $eventJson; ?>)'
                                        >

                                            <div class="schedule-event-time">

                                                <?php
                                                echo date(
                                                    'g:i A',
                                                    strtotime(
                                                        $appointment['appointment_time']
                                                    )
                                                );
                                                ?>

                                                -

                                                <?php
                                                echo !empty($appointment['end_time'])
                                                    ?date(
                                                        'g:i A',
                                                        strtotime(
                                                            $appointment['end_time']
                                                        )
                                                    )
                                                    :'—';
                                                ?>

                                            </div>

                                            <div class="schedule-event-patient">
                                                <?php
                                                echo htmlspecialchars(
                                                    $appointment['patient_name']
                                                );
                                                ?>
                                            </div>

                                            <div class="schedule-event-service">
                                                <?php
                                                echo htmlspecialchars(
                                                    $appointment['service']??
                                                    'Appointment'
                                                );
                                                ?>
                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </div>

                <div class="schedule-calendar-footer">
                    Approved and completed appointments are shown here.
                </div>

            </div>

        </div>

        <?php include 'includes/footer.php'; ?>

    </div>

</div>

<!-- APPOINTMENT MODAL -->

<div
    class="schedule-modal-overlay"
    id="appointmentModal"
>

    <div class="schedule-detail-modal">

        <div class="schedule-modal-head">

            <h3>
                Appointment Details
            </h3>

            <button
                type="button"
                class="schedule-close-btn"
                onclick="closeAppointmentModal()"
            >
                ×
            </button>

        </div>

        <div class="schedule-detail-top">

            <div
                class="schedule-detail-patient"
                id="detailPatient"
            >
                Appointment
            </div>

            <span
                class="schedule-detail-status approved"
                id="detailStatus"
            >
                APPROVED
            </span>

        </div>

        <div class="schedule-detail-grid">

            <div class="schedule-detail-box">
                <div class="schedule-detail-label">
                    Service
                </div>

                <div
                    class="schedule-detail-value"
                    id="detailService"
                >
                    -
                </div>
            </div>

            <div class="schedule-detail-box">
                <div class="schedule-detail-label">
                    Date
                </div>

                <div
                    class="schedule-detail-value"
                    id="detailDate"
                >
                    -
                </div>
            </div>

            <div class="schedule-detail-box">
                <div class="schedule-detail-label">
                    Time
                </div>

                <div
                    class="schedule-detail-value"
                    id="detailTime"
                >
                    -
                </div>
            </div>

            <div class="schedule-detail-box">
                <div class="schedule-detail-label">
                    Duration
                </div>

                <div
                    class="schedule-detail-value"
                    id="detailDuration"
                >
                    -
                </div>
            </div>

            <div class="schedule-detail-box">
                <div class="schedule-detail-label">
                    Phone
                </div>

                <div
                    class="schedule-detail-value"
                    id="detailPhone"
                >
                    -
                </div>
            </div>

        </div>

        <div class="schedule-detail-section">

            <div class="schedule-detail-section-title">
                Patient Notes
            </div>

            <div
                class="schedule-detail-notes"
                id="detailNotes"
            >
                No notes.
            </div>

        </div>

    </div>

</div>

<script>
function goWeek(week){
    window.location.href=
        'doctormyschedule.php?week='+
        encodeURIComponent(week);
}

function openAppointmentModal(data){

    document.getElementById('detailPatient').textContent=
        data.patient||'Unknown patient';

    document.getElementById('detailService').textContent=
        data.service||'Appointment';

    document.getElementById('detailDate').textContent=
        formatDate(data.date);

    document.getElementById('detailTime').textContent=
        formatTime(data.start)+
        ' - '+
        (data.end?formatTime(data.end):'—');

    document.getElementById('detailDuration').textContent=
        (data.duration||0)+' min';

    document.getElementById('detailPhone').textContent=
        data.phone||'No phone number';

    document.getElementById('detailNotes').textContent=
        data.notes||'No notes.';

    const statusElement=
        document.getElementById('detailStatus');

    statusElement.className=
        'schedule-detail-status '+
        (data.status==='completed'
        ?'completed'
        :'approved');

    statusElement.textContent=
        data.status==='completed'
        ?'COMPLETED'
        :'APPROVED';

    document
        .getElementById('appointmentModal')
        .classList
        .add('open');

    document.body.style.overflow='hidden';
}

function closeAppointmentModal(){

    document
        .getElementById('appointmentModal')
        .classList
        .remove('open');

    document.body.style.overflow='';
}

function formatDate(value){

    if(!value)return'-';

    const date=
        new Date(
            value+'T00:00:00'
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

function formatTime(value){

    if(!value)return'—';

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

    const minute=parts[1];

    const suffix=
        hour>=12
        ?'PM'
        :'AM';

    hour=hour%12;

    if(hour===0){
        hour=12;
    }

    return hour+':'+minute+' '+suffix;
}

document
    .getElementById('appointmentModal')
    .addEventListener(
        'click',
        function(e){
            if(e.target===this){
                closeAppointmentModal();
            }
        }
    );

document.addEventListener(
    'keydown',
    function(e){
        if(e.key==='Escape'){
            closeAppointmentModal();
        }
    }
);
</script>

</body>
</html>