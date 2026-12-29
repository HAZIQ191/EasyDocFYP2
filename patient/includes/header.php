<?php
$patientName=$patientName??'Patient';
$patientEmail=$patientEmail??'';
$patientInitial=$patientInitial??'P';
$currentPage=$currentPage??'';
?>

<nav class="nav">

<a href="patientdashboard.php" class="nav-logo">
<div class="nav-logo-icon">
<svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/></svg>
</div>

<div class="nav-logo-text">
EasyDoc<span style="font-size:11px;color:var(--teal);font-family:'DM Sans',sans-serif;font-weight:500;letter-spacing:0.06em;text-transform:uppercase;vertical-align:super;margin-left:2px">Dental</span>
</div>
</a>

<div class="nav-spacer"></div>

<div class="nav-links">

<a href="<?php echo $currentPage==='dashboard'?'#':'patientdashboard.php'; ?>" class="nav-link <?php echo $currentPage==='dashboard'?'active':''; ?>">Find Clinics</a>

<a href="<?php echo $currentPage==='appointments'?'#':'myappointments.php'; ?>" class="nav-link <?php echo $currentPage==='appointments'?'active':''; ?>">My Appointments</a>

<a href="<?php echo $currentPage==='schedule'?'#':'patientschedule.php'; ?>" class="nav-link <?php echo $currentPage==='schedule'?'active':''; ?>">My Schedule</a>

<a href="<?php echo $currentPage==='healthrecords'?'#':'patienthealthrecords.php'; ?>" class="nav-link <?php echo $currentPage==='healthrecords'?'active':''; ?>">Health Records</a>

<a href="<?php echo $currentPage==='profile'?'#':'myprofile.php'; ?>" class="nav-link <?php echo $currentPage==='aiassistant'?'active':''; ?>">My Profile</a>

</div>


<!-- NOTIFICATION -->

<div class="nav-notification" id="notificationWrap">

<button type="button" class="notification-btn" id="notificationBtn" aria-label="Notifications">

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
<path d="M13.73 21a2 2 0 0 1-3.46 0"/>
</svg>

<span class="notification-badge" id="notificationBadge">0</span>

</button>


<div class="notification-dropdown" id="notificationDropdown">

<div class="notification-header">
<span>Notifications</span>
<button type="button" id="refreshNotifications">Refresh</button>
</div>


<div class="notification-list" id="notificationList">

<div class="notification-empty">
Loading notifications...
</div>

</div>

</div>

</div>


<!-- USER -->

<div class="nav-user-wrap" id="navUserWrap">

<div class="nav-user" id="navUser">

<div class="nav-avatar"><?php echo $patientInitial; ?></div>

<div class="nav-user-name"><?php echo $patientName; ?></div>

<svg class="nav-chevron" viewBox="0 0 24 24"><path d="M7 10l5 5 5-5z"/></svg>

</div>


<div class="nav-dropdown" id="navDropdown">

<div class="dropdown-header">

<div class="dropdown-header-name"><?php echo $patientName; ?></div>

<?php if($patientEmail): ?>
<div class="dropdown-header-email"><?php echo $patientEmail; ?></div>
<?php endif; ?>

</div>


<a href="myprofile.php" class="dropdown-item">
<svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
My Profile
</a>


<a href="myappointments.php" class="dropdown-item">
<svg viewBox="0 0 24 24"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.11.89 2 2 2h14c1.11 0 2-.89 2-2V5c0-1.11-.89-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>
My Appointments
</a>


<a href="patientschedule.php" class="dropdown-item">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
Schedule
</a>


<a href="patienthealthrecords.php" class="dropdown-item">
<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .89-2 2v14c0 1.11.89 2 2 2h14c1.11 0 2-.89 2-2V5c0-1.11-.89-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
Health Records
</a>


<a href="#" class="dropdown-item">
<svg viewBox="0 0 24 24"><path d="M19.14 12.94c.04-.3.06-.61-.07-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41-.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47-.41l-.36-2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.09.64-.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.22-.08-.47 0-.59.22l1.92-3.32c.12-.22-.47 0-.59.22l.36 2.54c.04.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59.24 1.13.56 1.62.94l2.39-.96c.22-.08.47 0 .59.22l1.92 3.32c.12.22.07.47-.12.61l-2.01 1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6 1.62 3.6 3.6 3.6 3.6-1.62 3.6-3.6 3.6-3.6 3.6z"/></svg>
Settings
</a>


<div class="dropdown-divider"></div>


<a href="../logout.php" class="dropdown-item logout">
<svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l2.58-2.58L17 17l-5-5zM4 5h8V3H4c-1.11 0-1.99.89-1.99 2v14c0 1.11.89 2 2 2h8v-2H4V5z"/></svg>
Logout
</a>

</div>

</div>

</nav>


<style>

.nav-notification{
display:flex;
align-items:center;
justify-content:center;
position:relative;
margin-left:4px;
margin-right:4px;
}

.notification-btn{
width:40px;
height:40px;
border:none;
background:transparent;
border-radius:10px;
display:flex;
align-items:center;
justify-content:center;
color:var(--text2);
cursor:pointer;
transition:all .15s;
position:relative;
}

.notification-btn:hover{
background:var(--teal-pale);
color:var(--teal);
}

.notification-btn svg{
width:19px;
height:19px;
}

.notification-badge{
position:absolute;
top:2px;
right:1px;
min-width:17px;
height:17px;
padding:0 4px;
border-radius:999px;
background:var(--red);
color:#fff;
font-size:9px;
font-weight:700;
display:none;
align-items:center;
justify-content:center;
line-height:1;
}

.notification-badge.show{
display:flex;
}

.notification-dropdown{
position:absolute;
top:calc(100% + 8px);
right:0;
width:360px;
background:#fff;
border:1px solid var(--border);
border-radius:14px;
box-shadow:0 10px 28px rgba(0,0,0,.12);
padding:0;
z-index:300;
opacity:0;
pointer-events:none;
transform:translateY(-6px);
transition:all .15s;
overflow:hidden;
}

.notification-dropdown.open{
opacity:1;
pointer-events:all;
transform:translateY(0);
}

.notification-header{
display:flex;
align-items:center;
justify-content:space-between;
padding:14px 16px;
border-bottom:1px solid var(--border);
font-size:14px;
font-weight:600;
color:var(--text);
}

.notification-header button{
border:none;
background:none;
color:var(--teal);
font-size:11px;
font-weight:600;
cursor:pointer;
padding:4px;
}

.notification-list{
max-height:390px;
overflow-y:auto;
}

.notification-item{
padding:13px 15px;
border-bottom:1px solid #eef3f4;
cursor:default;
transition:background .12s;
}

.notification-item:hover{
background:#fafcfb;
}

.notification-item.unread{
background:#f2faf8;
}

.notification-item:last-child{
border-bottom:none;
}

.notification-title{
font-size:13px;
font-weight:700;
color:var(--text);
margin-bottom:4px;
}

.notification-message{
font-size:12px;
color:var(--text2);
line-height:1.55;
}

.notification-time{
font-size:10px;
color:var(--text3);
margin-top:6px;
}

.notification-empty{
padding:35px 20px;
text-align:center;
font-size:12px;
color:var(--text3);
}

@media(max-width:580px){
.notification-dropdown{
width:calc(100vw - 30px);
right:-50px;
}
}

</style>


<script>

(function(){

const wrap=document.getElementById('navUserWrap');
const trigger=document.getElementById('navUser');
const dropdown=document.getElementById('navDropdown');

const notificationWrap=document.getElementById('notificationWrap');
const notificationBtn=document.getElementById('notificationBtn');
const notificationDropdown=document.getElementById('notificationDropdown');
const notificationBadge=document.getElementById('notificationBadge');
const notificationList=document.getElementById('notificationList');
const refreshNotifications=document.getElementById('refreshNotifications');


if(wrap&&trigger&&dropdown){

function openMenu(){
trigger.classList.add('open');
dropdown.classList.add('open');
}

function closeMenu(){
trigger.classList.remove('open');
dropdown.classList.remove('open');
}

function toggleMenu(){
trigger.classList.contains('open')?closeMenu():openMenu();
}

trigger.addEventListener('click',function(e){
e.stopPropagation();
toggleMenu();
});

document.addEventListener('click',function(e){
if(!wrap.contains(e.target))closeMenu();
});

}


/* NOTIFICATIONS */

function formatNotificationTime(value){

if(!value)return'';

const date=new Date(
value.replace(' ','T')
);

if(isNaN(date.getTime()))return value;

const now=new Date();
const diff=Math.floor(
(now-date)/1000
);

if(diff<60){
return'Just now';
}

if(diff<3600){
return Math.floor(diff/60)+' min ago';
}

if(diff<86400){
return Math.floor(diff/3600)+' hr ago';
}

if(diff<604800){
return Math.floor(diff/86400)+' days ago';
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


function escapeNotificationHtml(value){

return String(value??'')
.replaceAll('&','&amp;')
.replaceAll('<','&lt;')
.replaceAll('>','&gt;')
.replaceAll('"','&quot;')
.replaceAll("'","&#039;");

}


function renderNotifications(data){

if(!data||!data.success){
notificationList.innerHTML=
'<div class="notification-empty">Unable to load notifications.</div>';
return;
}

const notifications=data.notifications||[];
const unreadCount=Number(data.unread_count||0);

if(unreadCount>0){

notificationBadge.textContent=
unreadCount>99
?'99+'
:String(unreadCount);

notificationBadge.classList.add('show');

}else{

notificationBadge.classList.remove('show');
notificationBadge.textContent='0';

}

if(!notifications.length){

notificationList.innerHTML=
'<div class="notification-empty">No notifications yet.</div>';

return;

}

notificationList.innerHTML=
notifications.map(notification=>{

const unread=Number(notification.is_read)===0;

return`
<div
class="notification-item ${unread?'unread':''}"
data-notification-id="${notification.id}"
onclick="markNotificationRead(${notification.id},this)"
>
<div class="notification-title">
${escapeNotificationHtml(notification.title)}
</div>

<div class="notification-message">
${escapeNotificationHtml(notification.message)}
</div>

<div class="notification-time">
${formatNotificationTime(notification.created_at)}
</div>

</div>
`;

}).join('');

}


window.markNotificationRead=function(notificationId,element){

const formData=new URLSearchParams();

formData.append(
'notification_id',
notificationId
);

fetch('marknotificationread.php',{
method:'POST',
headers:{
'Content-Type':
'application/x-www-form-urlencoded',
'Accept':
'application/json'
},
body:formData.toString()
})
.then(res=>res.json())
.then(data=>{

if(!data.success){
return;
}

element.classList.remove('unread');

const unreadCount=
Number(data.unread_count||0);

if(unreadCount>0){

notificationBadge.textContent=
unreadCount>99
?'99+'
:String(unreadCount);

notificationBadge.classList.add('show');

}else{

notificationBadge.textContent='0';
notificationBadge.classList.remove('show');

}

})
.catch(error=>{

console.error(
'Mark notification read error:',
error
);

});

}

function loadNotifications(){

fetch('getnotifications.php',{
method:'GET',
headers:{
'Accept':'application/json'
}
})
.then(res=>res.json())
.then(data=>{
renderNotifications(data);
})
.catch(()=>{
notificationList.innerHTML=
'<div class="notification-empty">Unable to load notifications.</div>';
});

}


notificationBtn.addEventListener('click',function(e){

e.stopPropagation();

const isOpen=
notificationDropdown.classList.contains('open');

if(isOpen){

notificationDropdown.classList.remove('open');

}else{

if(wrap){

trigger?.classList.remove('open');
dropdown?.classList.remove('open');

}

notificationDropdown.classList.add('open');

loadNotifications();

}

});


if(refreshNotifications){

refreshNotifications.addEventListener('click',function(e){

e.stopPropagation();

loadNotifications();

});

}


document.addEventListener('click',function(e){

if(
notificationWrap&&
!notificationWrap.contains(e.target)
){

notificationDropdown.classList.remove('open');

}

});


document.addEventListener('keydown',function(e){

if(e.key==='Escape'){

notificationDropdown.classList.remove('open');

}

});


loadNotifications();

})();
</script>