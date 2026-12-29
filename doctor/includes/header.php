<?php
$doctorName=$doctorName??'Doctor';
$doctorInitial=$doctorInitial??strtoupper(substr($doctorName,0,1));
$clinicName=$clinicName??'Clinic';
$currentPage=$currentPage??'';
?>

<style>
.navbar{
    height:78px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 28px;
    background:#fff;
    border-bottom:1px solid #edf2f0;
    box-sizing:border-box;
}

.nav-left{
    display:flex;
    align-items:center;
    gap:11px;
    min-width:0;
}

.breadcrumb{
    display:flex;
    align-items:center;
    gap:10px;
    font-size:13px;
    white-space:nowrap;
}

.breadcrumb-parent{
    color:#64748b;
    font-weight:600;
}

.breadcrumb-arrow{
    color:#cbd5e1;
    font-size:15px;
}

.breadcrumb-current{
    color:#0f172a;
    font-weight:800;
}

.nav-right{
    display:flex;
    align-items:center;
    gap:13px;
}

.header-date{
    display:flex;
    align-items:center;
    justify-content:center;
    min-height:38px;
    padding:0 14px;
    border:1px solid #dff1ed;
    border-radius:20px;
    background:#f5fbf9;
    color:#0a7b6c;
    font-size:12px;
    font-weight:700;
    white-space:nowrap;
}

.notification-wrap{
    position:relative;
    display:flex;
    align-items:center;
    justify-content:center;
}

.notification-btn{
    width:40px;
    height:40px;
    border:1px solid #e2e8f0;
    border-radius:12px;
    background:#fff;
    color:#334155;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    transition:.15s ease;
    position:relative;
}

.notification-btn:hover{
    border-color:#0a7b6c;
    color:#0a7b6c;
    background:#f8fcfb;
}

.notification-btn svg{
    width:18px;
    height:18px;
}

.notification-badge{
    position:absolute;
    top:2px;
    right:1px;
    min-width:17px;
    height:17px;
    padding:0 4px;
    border-radius:999px;
    background:#dc2626;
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
    border:1px solid #e2e8f0;
    border-radius:14px;
    box-shadow:0 10px 28px rgba(0,0,0,.12);
    z-index:9999;
    opacity:0;
    pointer-events:none;
    transform:translateY(-6px);
    transition:all .15s;
    overflow:hidden;
}

.notification-dropdown.open{
    opacity:1;
    pointer-events:auto;
    transform:translateY(0);
}

.notification-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:14px 16px;
    border-bottom:1px solid #e2e8f0;
    font-size:14px;
    font-weight:600;
    color:#334155;
}

.notification-header button{
    border:none;
    background:none;
    color:#0a7b6c;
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
    cursor:pointer;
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
    color:#334155;
    margin-bottom:4px;
}

.notification-message{
    font-size:12px;
    color:#64748b;
    line-height:1.55;
}

.notification-time{
    font-size:10px;
    color:#94a3b8;
    margin-top:6px;
}

.notification-empty{
    padding:35px 20px;
    text-align:center;
    font-size:12px;
    color:#94a3b8;
}

.profile-dropdown{
    position:relative;
    display:flex;
    align-items:center;
    gap:11px;
    min-width:190px;
    padding:5px 3px 5px 7px;
    border-radius:14px;
    cursor:pointer;
    user-select:none;
    transition:.15s ease;
}

.profile-dropdown:hover{
    background:#f8fafc;
}

.avatar{
    width:38px;
    height:38px;
    flex:0 0 38px;
    border-radius:50%;
    background:#0a7b6c;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:13px;
    font-weight:800;
}

.doctor-user-info{
    min-width:0;
    flex:1;
}

.doctor-user-name{
    font-size:13px;
    font-weight:800;
    color:#0f172a;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.doctor-user-clinic{
    margin-top:2px;
    font-size:11px;
    color:#64748b;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.profile-chevron{
    width:17px;
    height:17px;
    color:#64748b;
    flex:0 0 17px;
    transition:.15s ease;
}

.profile-dropdown.menu-open .profile-chevron{
    transform:rotate(180deg);
}

.profile-menu{
    position:absolute;
    top:calc(100% + 10px);
    right:0;
    width:220px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:14px;
    box-shadow:0 14px 35px rgba(15,23,42,.12);
    padding:7px;
    display:none;
    z-index:9999;
}

.profile-menu.show-profile-menu{
    display:block;
}

.profile-menu-header{
    padding:10px 12px 11px;
    margin-bottom:5px;
    border-bottom:1px solid #eef2f7;
}

.profile-menu-name{
    font-size:12px;
    font-weight:800;
    color:#0f172a;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.profile-menu-clinic{
    margin-top:3px;
    font-size:10px;
    color:#94a3b8;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.profile-menu-link{
    display:flex;
    align-items:center;
    gap:10px;
    padding:11px 12px;
    border-radius:9px;
    color:#334155;
    text-decoration:none;
    font-size:12px;
    font-weight:600;
    transition:.15s ease;
}

.profile-menu-link svg{
    width:16px;
    height:16px;
    flex:0 0 16px;
    color:#64748b;
}

.profile-menu-link:hover{
    background:#f5faf9;
    color:#0a7b6c;
}

.profile-menu-link:hover svg{
    color:#0a7b6c;
}

.profile-menu-link.active{
    background:#f0fdfa;
    color:#0a7b6c;
}

.profile-menu-link.active svg{
    color:#0a7b6c;
}

.profile-menu-link.logout-item{
    margin-top:4px;
    border-top:1px solid #eef2f7;
    padding-top:13px;
    color:#dc2626;
}

.profile-menu-link.logout-item svg{
    color:#dc2626;
}

.profile-menu-link.logout-item:hover{
    background:#fef2f2;
    color:#b91c1c;
}

.profile-menu-link.logout-item:hover svg{
    color:#b91c1c;
}

@media(max-width:800px){
    .navbar{
        padding:0 18px;
    }

    .breadcrumb-parent{
        display:none;
    }

    .breadcrumb-arrow{
        display:none;
    }

    .breadcrumb-current{
        font-size:13px;
    }

    .header-date{
        display:none;
    }

    .profile-dropdown{
        min-width:auto;
    }

    .doctor-user-info{
        display:none;
    }
}

@media(max-width:500px){
    .navbar{
        padding:0 12px;
        gap:10px;
    }

    .nav-right{
        gap:7px;
    }

    .notification-btn{
        width:36px;
        height:36px;
    }

    .avatar{
        width:36px;
        height:36px;
        flex-basis:36px;
    }

    .profile-menu{
        right:-5px;
        width:205px;
    }

    .notification-dropdown{
        width:calc(100vw - 30px);
        right:-55px;
    }
}
</style>


<div class="navbar">

    <div class="nav-left">

        <div class="breadcrumb">

            <span class="breadcrumb-parent">
                Doctor Panel
            </span>

            <span class="breadcrumb-arrow">
                ›
            </span>

            <span class="breadcrumb-current">

                <?php
                $pageNames=[
                    'dashboard'=>'Dashboard',
                    'appointments'=>'My Appointments',
                    'schedule'=>'My Schedule',
                    'profile'=>'Profile'
                ];

                echo htmlspecialchars(
                    $pageNames[$currentPage]??'Dashboard'
                );
                ?>

            </span>

        </div>

    </div>


    <div class="nav-right">

        <!-- DATE -->
        <div class="header-date">
            <?php echo date('D, d M Y'); ?>
        </div>


        <!-- NOTIFICATION -->
        <div class="notification-wrap">

            <button
                type="button"
                class="notification-btn"
                id="doctorNotificationBtn"
                title="Notifications"
                aria-label="Notifications"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>

                <span
                    class="notification-badge"
                    id="doctorNotificationBadge"
                >
                    0
                </span>

            </button>


            <div
                class="notification-dropdown"
                id="doctorNotificationDropdown"
            >

                <div class="notification-header">

                    <span>
                        Notifications
                    </span>

                    <button
                        type="button"
                        id="refreshDoctorNotifications"
                    >
                        Refresh
                    </button>

                </div>


                <div
                    class="notification-list"
                    id="doctorNotificationList"
                >
                    <div class="notification-empty">
                        Loading notifications...
                    </div>
                </div>

            </div>

        </div>


        <!-- DOCTOR PROFILE DROPDOWN -->
        <div
            class="profile-dropdown"
            id="doctorProfileDropdown"
            onclick="toggleProfileMenu(event)"
        >

            <div class="avatar">
                <?php echo htmlspecialchars($doctorInitial); ?>
            </div>


            <div class="doctor-user-info">

                <div class="doctor-user-name">
                    Dr. <?php echo htmlspecialchars($doctorName); ?>
                </div>

                <div class="doctor-user-clinic">
                    <?php echo htmlspecialchars($clinicName); ?>
                </div>

            </div>


            <svg
                class="profile-chevron"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="m6 9 6 6 6-6"/>
            </svg>


            <!-- DROPDOWN MENU -->
            <div
                id="profileMenu"
                class="profile-menu"
            >

                <div class="profile-menu-header">

                    <div class="profile-menu-name">
                        Dr. <?php echo htmlspecialchars($doctorName); ?>
                    </div>

                    <div class="profile-menu-clinic">
                        <?php echo htmlspecialchars($clinicName); ?>
                    </div>

                </div>


                <!-- MY APPOINTMENTS -->
                <a
                    href="doctorappointments.php"
                    class="profile-menu-link <?php echo $currentPage==='appointments'?'active':''; ?>"
                >

                    <svg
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

                    <span>
                        My Appointments
                    </span>

                </a>


                <!-- MY SCHEDULE -->
                <a
                    href="doctormyschedule.php"
                    class="profile-menu-link <?php echo $currentPage==='schedule'?'active':''; ?>"
                >

                    <svg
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

                    <span>
                        My Schedule
                    </span>

                </a>


                <!-- PROFILE -->
                <a
                    href="doctorprofile.php"
                    class="profile-menu-link <?php echo $currentPage==='profile'?'active':''; ?>"
                >

                    <svg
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

                    <span>
                        My Profile
                    </span>

                </a>


                <!-- LOGOUT -->
                <a
                    href="../logout.php"
                    class="profile-menu-link logout-item"
                >

                    <svg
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

                    <span>
                        Logout
                    </span>

                </a>

            </div>

        </div>

    </div>

</div>


<script>
function toggleProfileMenu(event){

    event.stopPropagation();

    const dropdown=
        document.getElementById('doctorProfileDropdown');

    const menu=
        document.getElementById('profileMenu');

    if(!dropdown||!menu)return;

    const isOpen=
        menu.classList.contains('show-profile-menu');

    menu.classList.toggle(
        'show-profile-menu',
        !isOpen
    );

    dropdown.classList.toggle(
        'menu-open',
        !isOpen
    );
}


document.addEventListener(
    'click',
    function(e){

        const dropdown=
            document.getElementById(
                'doctorProfileDropdown'
            );

        const menu=
            document.getElementById(
                'profileMenu'
            );

        if(
            dropdown&&
            menu&&
            !dropdown.contains(e.target)
        ){

            menu.classList.remove(
                'show-profile-menu'
            );

            dropdown.classList.remove(
                'menu-open'
            );

        }

    }
);


/* =========================================================
   DOCTOR NOTIFICATIONS
   ========================================================= */

(function(){

    const wrap=
        document.querySelector('.notification-wrap');

    const button=
        document.getElementById(
            'doctorNotificationBtn'
        );

    const dropdown=
        document.getElementById(
            'doctorNotificationDropdown'
        );

    const badge=
        document.getElementById(
            'doctorNotificationBadge'
        );

    const list=
        document.getElementById(
            'doctorNotificationList'
        );

    const refresh=
        document.getElementById(
            'refreshDoctorNotifications'
        );


    if(
        !wrap||
        !button||
        !dropdown||
        !badge||
        !list
    ){
        return;
    }


    function formatTime(value){

        if(!value)return '';

        const date=
            new Date(
                String(value).replace(' ','T')
            );

        if(isNaN(date.getTime())){
            return value;
        }

        const diff=
            Math.floor(
                (new Date()-date)/1000
            );

        if(diff<60){
            return 'Just now';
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
                '<div class="notification-empty">'+
                'Unable to load notifications.'+
                '</div>';

            return;
        }


        const notifications=
            data.notifications||[];

        const unreadCount=
            Number(data.unread_count||0);


        if(unreadCount>0){

            badge.textContent=
                unreadCount>99
                    ?'99+'
                    :String(unreadCount);

            badge.classList.add('show');

        }else{

            badge.textContent='0';
            badge.classList.remove('show');

        }


        if(!notifications.length){

            list.innerHTML=
                '<div class="notification-empty">'+
                'No notifications yet.'+
                '</div>';

            return;
        }


        list.innerHTML=
            notifications.map(n=>{

                const unread=
                    Number(n.is_read)===0;

                return `
                    <div
                        class="notification-item ${unread?'unread':''}"
                        data-notification-id="${Number(n.id)||0}"
                    >

                        <div class="notification-title">
                            ${escapeHtml(n.title)}
                        </div>

                        <div class="notification-message">
                            ${escapeHtml(n.message)}
                        </div>

                        <div class="notification-time">
                            ${formatTime(n.created_at)}
                        </div>

                    </div>
                `;

            }).join('');


        list
            .querySelectorAll('.notification-item')
            .forEach(item=>{

                item.addEventListener(
                    'click',
                    function(){

                        const id=
                            Number(
                                this.dataset.notificationId||0
                            );

                        if(
                            !id||
                            !this.classList.contains('unread')
                        ){
                            return;
                        }


                        const body=
                            new URLSearchParams();

                        body.append(
                            'notification_id',
                            id
                        );


                        fetch(
                            'markdoctornotificationread.php',
                            {
                                method:'POST',
                                headers:{
                                    'Content-Type':
                                        'application/x-www-form-urlencoded',
                                    'Accept':
                                        'application/json'
                                },
                                body:body.toString()
                            }
                        )
                        .then(res=>res.json())
                        .then(result=>{

                            if(!result.success){
                                return;
                            }

                            this.classList.remove(
                                'unread'
                            );


                            const count=
                                Number(
                                    result.unread_count||0
                                );


                            if(count>0){

                                badge.textContent=
                                    count>99
                                        ?'99+'
                                        :String(count);

                                badge.classList.add(
                                    'show'
                                );

                            }else{

                                badge.textContent='0';

                                badge.classList.remove(
                                    'show'
                                );

                            }

                        })
                        .catch(error=>{

                            console.error(
                                'Doctor notification read error:',
                                error
                            );

                        });

                    }
                );

            });

    }


    function load(){

        fetch(
            'getdoctornotifications.php',
            {
                method:'GET',
                headers:{
                    'Accept':'application/json'
                },
                credentials:'same-origin'
            }
        )
        .then(async res=>{

            const text=
                await res.text();

            if(!res.ok){

                throw new Error(
                    'HTTP '+res.status+' - '+text
                );

            }

            let data;

            try{

                data=
                    JSON.parse(text);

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
                'Doctor notification load error:',
                error
            );

            list.innerHTML=
                '<div class="notification-empty">'+
                'Unable to load notifications.'+
                '</div>';

        });

    }


    button.addEventListener(
        'click',
        function(e){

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

        }
    );


    if(refresh){

        refresh.addEventListener(
            'click',
            function(e){

                e.stopPropagation();

                load();

            }
        );

    }


    document.addEventListener(
        'click',
        function(e){

            if(!wrap.contains(e.target)){

                dropdown.classList.remove(
                    'open'
                );

            }

        }
    );


    document.addEventListener(
        'keydown',
        function(e){

            if(e.key==='Escape'){

                dropdown.classList.remove(
                    'open'
                );

            }

        }
    );


    load();

})();
</script>