<?php
$currentPage=$currentPage??'';
?>

<div class="sidebar" id="clinicSidebar">

<div>

<a href="clinicdashboard.php" class="sidebar-brand">

<div class="nav-logo-icon">
<svg viewBox="0 0 24 24">
<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/>
</svg>
</div>

<div class="nav-logo-text">
EasyDoc
<span style="font-size:11px;color:#2DD4BF;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;vertical-align:super;margin-left:2px;">
Dental
</span>
</div>

</a>


<div class="sidebar-menu">

<a
href="clinicdashboard.php"
class="sidebar-link <?php echo $currentPage==='dashboard'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<rect x="3" y="3" width="7" height="9" rx="2"/>
<rect x="14" y="3" width="7" height="5" rx="2"/>
<rect x="14" y="12" width="7" height="9" rx="2"/>
<rect x="3" y="16" width="7" height="5" rx="2"/>
</svg>
<span class="link-label">Dashboard</span>
</a>


<a
href="clinicappointments.php"
class="sidebar-link <?php echo $currentPage==='appointments'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M16 2v4M8 2v4M3 10h18"/>
</svg>
<span class="link-label">Appointments</span>
</a>


<a
href="cliniccompletedappointments.php"
class="sidebar-link <?php echo $currentPage==='completed'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M9 12l2 2 4-4"/>
<circle cx="12" cy="12" r="9"/>
</svg>
<span class="link-label">Completed Appointments</span>
</a>

<a
href="doctorschedule.php"
class="sidebar-link <?php echo $currentPage==='schedule'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<circle cx="12" cy="12" r="10"/>
<path d="M12 6v6l4 2"/>
</svg>
<span class="link-label">Schedule</span>
</a>


<a
href="clinictreatments.php"
class="sidebar-link <?php echo $currentPage==='prices'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M12 2v20"/>
<path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H15a3.5 3.5 0 0 1 0 7H7"/>
</svg>
<span class="link-label">Treatment & Price</span>
</a>

<a
href="clinicprofile.php"
class="sidebar-link <?php echo $currentPage==='profile'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M9 13h1M14 9h1M14 13h1"/>
</svg>
<span class="link-label">Clinic Profile</span>
</a>







<a
href="clinicadddoctor.php"
class="sidebar-link <?php echo $currentPage==='doctors'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
<circle cx="9" cy="7" r="4"/>
<path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
</svg>
<span class="link-label">Doctors</span>
</a>

<a
href="doctorleave.php"
class="sidebar-link <?php echo $currentPage==='doctorleave'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
<path d="M8 2v4M16 2v4M3 10h18"/>
<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M8 15l2 2 5-5"/>
</svg>
<span class="link-label">Doctor Leave</span>
</a>

<a
href="doctorservices.php"
class="sidebar-link <?php echo $currentPage==='doctorservices'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
<circle cx="9" cy="7" r="4"/>
<path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
</svg>
<span class="link-label">Doctor Services</span>
</a>

</div>

</div>


<div class="sidebar-bottom">

<a
href="../logout.php"
class="sidebar-link logout-link"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
<path d="M16 17l5-5-5-5"/>
<path d="M21 12H9"/>
</svg>
<span class="link-label">Logout</span>
</a>

</div>

</div>