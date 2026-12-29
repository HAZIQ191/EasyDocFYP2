<?php
$clinicName=$clinicName??'Clinic';
$clinicInitial=$clinicInitial??'C';
$currentPage=$currentPage??'';
$pageHeading=$pageHeading??'';
?>

<div class="navbar">

    <!-- LEFT: mobile menu toggle + breadcrumb -->
    <div class="nav-left">

        <button type="button" class="sidebar-toggle" onclick="toggleClinicSidebar()" aria-label="Toggle menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
        </button>

        <?php if($pageHeading): ?>
            <div class="breadcrumb">
                <span class="breadcrumb-root">Clinic Panel</span>
                <span class="breadcrumb-sep">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                </span>
                <span class="breadcrumb-current"><?php echo htmlspecialchars($pageHeading); ?></span>
            </div>
        <?php endif; ?>

    </div>

    <!-- RIGHT -->
    <div class="nav-right">

        <div class="nav-date">
            <?php echo date('D, j M Y'); ?>
        </div>

        <div class="clinic-notification-wrap">

            <button type="button" class="icon-btn clinic-notification-btn" id="clinicNotificationBtn" aria-label="Notifications">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="clinic-notification-badge" id="clinicNotificationBadge">0</span>
            </button>

            <div class="clinic-notification-dropdown" id="clinicNotificationDropdown">
                <div class="clinic-notification-header">
                    <span>Notifications</span>
                    <button type="button" id="refreshClinicNotifications">Refresh</button>
                </div>

                <div class="clinic-notification-list" id="clinicNotificationList">
                    <div class="clinic-notification-empty">Loading notifications...</div>
                </div>
            </div>

        </div>

        <div class="nav-divider"></div>

        <div class="profile-dropdown" onclick="toggleProfileMenu()">

            <!-- AVATAR -->
            <div class="avatar-ring">
                <div class="avatar">
                    <?php echo htmlspecialchars($clinicInitial); ?>
                </div>
            </div>

            <!-- NAME + ROLE -->
            <div class="profile-text">
                <div class="clinic-user-name"><?php echo htmlspecialchars($clinicName); ?></div>
                <div class="clinic-user-role">Clinic Admin</div>
            </div>

            <svg class="chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>

            <!-- DROPDOWN -->
            <div id="profileMenu" class="profile-menu">

                <a href="clinicappointments.php" class="profile-menu-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Appointments
                </a>

                <a href="clinicadddoctor.php" class="profile-menu-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Add Doctor
                </a>

                <a href="clinicprofile.php" class="profile-menu-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M9 13h1M14 9h1M14 13h1"/></svg>
                    My Profile
                </a>

                <a href="../logout.php" class="profile-menu-link logout-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    Logout
                </a>

            </div>

        </div>

    </div>
</div>

<style>
.clinic-notification-wrap{position:relative;display:flex;align-items:center;justify-content:center}
.clinic-notification-btn{position:relative}
.clinic-notification-badge{position:absolute;top:2px;right:1px;min-width:17px;height:17px;padding:0 4px;border-radius:999px;background:#dc2626;color:#fff;font-size:9px;font-weight:700;display:none;align-items:center;justify-content:center;line-height:1}
.clinic-notification-badge.show{display:flex}
.clinic-notification-dropdown{position:absolute;top:calc(100% + 8px);right:0;width:360px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 10px 28px rgba(0,0,0,.12);padding:0;z-index:300;opacity:0;pointer-events:none;transform:translateY(-6px);transition:all .15s;overflow:hidden}
.clinic-notification-dropdown.open{opacity:1;pointer-events:auto;transform:translateY(0)}
.clinic-notification-header{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;font-weight:600;color:#334155}
.clinic-notification-header button{border:none;background:none;color:#0a7b6c;font-size:11px;font-weight:600;cursor:pointer;padding:4px}
.clinic-notification-list{max-height:390px;overflow-y:auto}
.clinic-notification-item{padding:13px 15px;border-bottom:1px solid #eef3f4;cursor:pointer;transition:background .12s}
.clinic-notification-item:hover{background:#fafcfb}
.clinic-notification-item.unread{background:#f2faf8}
.clinic-notification-item:last-child{border-bottom:none}
.clinic-notification-title{font-size:13px;font-weight:700;color:#334155;margin-bottom:4px}
.clinic-notification-message{font-size:12px;color:#64748b;line-height:1.55}
.clinic-notification-time{font-size:10px;color:#94a3b8;margin-top:6px}
.clinic-notification-empty{padding:35px 20px;text-align:center;font-size:12px;color:#94a3b8}
@media(max-width:580px){.clinic-notification-dropdown{width:calc(100vw - 30px);right:-60px}}
</style>

<script>
function toggleProfileMenu(){
    document.getElementById('profileMenu').classList.toggle('show-profile-menu');
    document.querySelector('.profile-dropdown').classList.toggle('profile-dropdown-open');
}

function toggleClinicSidebar(){
    document.getElementById('clinicSidebar').classList.toggle('sidebar-open');
}

window.addEventListener('click',function(e){
    const dropdown=document.querySelector('.profile-dropdown');

    if(dropdown&&!dropdown.contains(e.target)){
        document.getElementById('profileMenu').classList.remove('show-profile-menu');
        dropdown.classList.remove('profile-dropdown-open');
    }

    const sidebar=document.getElementById('clinicSidebar');
    const toggleBtn=document.querySelector('.sidebar-toggle');

    if(
        sidebar &&
        sidebar.classList.contains('sidebar-open') &&
        !sidebar.contains(e.target) &&
        toggleBtn &&
        !toggleBtn.contains(e.target)
    ){
        sidebar.classList.remove('sidebar-open');
    }
});


/* CLINIC NOTIFICATIONS */
(function(){

    const wrap=document.querySelector('.clinic-notification-wrap');
    const button=document.getElementById('clinicNotificationBtn');
    const dropdown=document.getElementById('clinicNotificationDropdown');
    const badge=document.getElementById('clinicNotificationBadge');
    const list=document.getElementById('clinicNotificationList');
    const refresh=document.getElementById('refreshClinicNotifications');

    if(!wrap||!button||!dropdown||!badge||!list)return;


    function formatTime(value){
        if(!value)return '';

        const date=new Date(String(value).replace(' ','T'));

        if(isNaN(date.getTime()))return value;

        const diff=Math.floor((new Date()-date)/1000);

        if(diff<60)return 'Just now';
        if(diff<3600)return Math.floor(diff/60)+' min ago';
        if(diff<86400)return Math.floor(diff/3600)+' hr ago';
        if(diff<604800)return Math.floor(diff/86400)+' days ago';

        return date.toLocaleDateString(
            'en-MY',
            {
                day:'2-digit',
                month:'short',
                year:'numeric'
            }
        );
    }


    function escapeHtml(value){
        return String(value??'')
            .replaceAll('&','&amp;')
            .replaceAll('<','&lt;')
            .replaceAll('>','&gt;')
            .replaceAll('"','&quot;')
            .replaceAll("'",'&#039;');
    }


    function render(data){

        if(!data||!data.success){
            list.innerHTML=
                '<div class="clinic-notification-empty">'+
                'Unable to load notifications.'+
                '</div>';
            return;
        }

        const notifications=data.notifications||[];
        const unreadCount=Number(data.unread_count||0);

        if(unreadCount>0){
            badge.textContent=
                unreadCount>99?'99+':String(unreadCount);

            badge.classList.add('show');

        }else{
            badge.textContent='0';
            badge.classList.remove('show');
        }


        if(!notifications.length){
            list.innerHTML=
                '<div class="clinic-notification-empty">'+
                'No notifications yet.'+
                '</div>';
            return;
        }


        list.innerHTML=notifications.map(n=>{

            const unread=Number(n.is_read)===0;

            return `
                <div
                    class="clinic-notification-item ${unread?'unread':''}"
                    data-notification-id="${Number(n.id)||0}"
                >
                    <div class="clinic-notification-title">
                        ${escapeHtml(n.title)}
                    </div>

                    <div class="clinic-notification-message">
                        ${escapeHtml(n.message)}
                    </div>

                    <div class="clinic-notification-time">
                        ${formatTime(n.created_at)}
                    </div>
                </div>
            `;

        }).join('');


        list.querySelectorAll('.clinic-notification-item').forEach(item=>{

            item.addEventListener('click',function(){

                const id=
                    Number(this.dataset.notificationId||0);

                if(
                    !id||
                    !this.classList.contains('unread')
                ){
                    return;
                }


                const body=new URLSearchParams();

                body.append(
                    'notification_id',
                    id
                );


                fetch('markclinicnotificationread.php',{
                    method:'POST',
                    headers:{
                        'Content-Type':
                            'application/x-www-form-urlencoded',
                        'Accept':
                            'application/json'
                    },
                    body:body.toString()
                })
                .then(res=>res.json())
                .then(result=>{

                    if(!result.success)return;

                    this.classList.remove('unread');

                    const count=
                        Number(result.unread_count||0);

                    if(count>0){

                        badge.textContent=
                            count>99
                                ?'99+'
                                :String(count);

                        badge.classList.add('show');

                    }else{

                        badge.textContent='0';
                        badge.classList.remove('show');

                    }

                })
                .catch(error=>{
                    console.error(
                        'Clinic notification read error:',
                        error
                    );
                });

            });

        });

    }


    function load(){

        fetch('getclinicnotifications.php',{
            method:'GET',
            headers:{
                'Accept':'application/json'
            },
            credentials:'same-origin'
        })
        .then(async res=>{

            const text=await res.text();

            console.log(
                'Clinic notification HTTP status:',
                res.status
            );

            console.log(
                'Clinic notification response:',
                text
            );

            if(!res.ok){
                throw new Error(
                    'HTTP '+res.status+' - '+text
                );
            }

            let data;

            try{
                data=JSON.parse(text);

            }catch(error){

                throw new Error(
                    'Invalid JSON response: '+text
                );

            }

            return data;
        })
        .then(data=>{
            render(data);
        })
        .catch(error=>{

            console.error(
                'Clinic notification load error:',
                error
            );

            list.innerHTML=
                '<div class="clinic-notification-empty">'+
                'Unable to load notifications.'+
                '</div>';

        });

    }


    button.addEventListener('click',function(e){

        e.stopPropagation();

        const open=
            dropdown.classList.contains('open');

        dropdown.classList.toggle(
            'open',
            !open
        );

        if(!open){
            load();
        }

    });


    if(refresh){

        refresh.addEventListener('click',function(e){

            e.stopPropagation();

            load();

        });

    }


    document.addEventListener('click',function(e){

        if(!wrap.contains(e.target)){
            dropdown.classList.remove('open');
        }

    });


    document.addEventListener('keydown',function(e){

        if(e.key==='Escape'){
            dropdown.classList.remove('open');
        }

    });


    load();

})();
</script>