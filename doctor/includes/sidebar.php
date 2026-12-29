<?php
$currentPage=$currentPage??'';
?>

<style>
.doctor-sidebar-profile{
    margin-top:6px;
}

.doctor-sidebar-profile .sidebar-link{
    position:relative;
}

.doctor-sidebar-profile .sidebar-link.active{
    background:rgba(45,212,191,.12);
    color:#2DD4BF;
}

.doctor-sidebar-profile .sidebar-link.active svg{
    color:#2DD4BF;
}

.doctor-sidebar-divider{
    height:1px;
    background:rgba(255,255,255,.08);
    margin:12px 0;
}
</style>


<div class="sidebar">

<div>

<a
href="doctordashboard.php"
class="sidebar-brand"
>

<div class="nav-logo-icon">

<svg viewBox="0 0 24 24">
<path d="
M12 2C6.48 2 2 6.48 2 12
s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1
14H9V8h2v8zm4 0h-2V8h2v8
"/>
</svg>

</div>


<div class="nav-logo-text">

EasyDoc

<span style="
font-size:11px;
color:#2DD4BF;
font-family:'DM Sans',sans-serif;
font-weight:500;
letter-spacing:0.06em;
text-transform:uppercase;
vertical-align:super;
margin-left:2px;
">
Doctor
</span>

</div>

</a>


<div class="sidebar-menu">


<!-- DASHBOARD -->

<a
href="doctordashboard.php"
class="sidebar-link <?php echo $currentPage==='dashboard'?'active':''; ?>"
>

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
stroke-linecap="round"
stroke-linejoin="round"
>

<rect x="3" y="3" width="7" height="9" rx="2"/>
<rect x="14" y="3" width="7" height="5" rx="2"/>
<rect x="14" y="12" width="7" height="9" rx="2"/>
<rect x="3" y="16" width="7" height="5" rx="2"/>

</svg>


<span class="link-label">
Dashboard
</span>

</a>


<!-- APPOINTMENTS -->

<a
href="doctorappointments.php"
class="sidebar-link <?php echo $currentPage==='appointments'?'active':''; ?>"
>

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
stroke-linecap="round"
stroke-linejoin="round"
>

<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M16 2v4M8 2v4M3 10h18"/>

</svg>


<span class="link-label">
My Appointments
</span>

</a>


<!-- SCHEDULE -->

<a
href="doctormyschedule.php"
class="sidebar-link <?php echo $currentPage==='schedule'?'active':''; ?>"
>

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
stroke-linecap="round"
stroke-linejoin="round"
>

<circle cx="12" cy="12" r="9"/>
<path d="M12 7v5l3 2"/>

</svg>


<span class="link-label">
My Schedule
</span>

</a>

<a
href="doctormyleave.php"
class="sidebar-link <?php echo $currentPage==='myleave'?'active':''; ?>"
>
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<rect x="3" y="4" width="18" height="18" rx="2"/>
<path d="M16 2v4M8 2v4M3 10h18"/>
<path d="M8 15l2 2 5-5"/>
</svg>
<span class="link-label">My Leave</span>
</a>

<!-- PROFILE -->

<div class="doctor-sidebar-profile">

<a
href="doctorprofile.php"
class="sidebar-link <?php echo $currentPage==='profile'?'active':''; ?>"
>

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
stroke-linecap="round"
stroke-linejoin="round"
>

<circle cx="12" cy="8" r="4"/>
<path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>

</svg>


<span class="link-label">
Profile Doctor
</span>

</a>

</div>


</div>

</div>


<!-- LOGOUT -->

<div class="sidebar-bottom">

<a
href="../logout.php"
class="sidebar-link logout-link"
>

<svg
width="18"
height="18"
viewBox="0 0 24 24"
fill="none"
stroke="currentColor"
stroke-width="2"
stroke-linecap="round"
stroke-linejoin="round"
>

<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
<path d="M16 17l5-5-5-5"/>
<path d="M21 12H9"/>

</svg>


<span class="link-label">
Logout
</span>

</a>

</div>


</div>