<!-- Import FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --sidebar-width: 230px;
        --overlay-color: rgba(163, 21, 21, 0.88);
    }

    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        background: linear-gradient(
            var(--overlay-color),
            var(--overlay-color)
        ), url("{{ asset('images/background-login.jpeg') }}");
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        color: white;
        position: fixed;
        left: 0;
        top: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.3s ease;
        z-index: 1000;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .sidebar.hide {
        transform: translateX(-100%);
    }

    .sidebar::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 4px;
    }

    .sidebar-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 15px 15px 5px;
        flex-shrink: 0;
    }

    .sidebar-header img {
        width: 40px;
        background: rgba(255,255,255,0.9);
        border-radius: 50%;
        padding: 2px;
        object-fit: contain;
    }

    .sidebar-header h3 {
        font-size: 11.5px;
        line-height: 1.2;
        font-weight: 700;
        margin: 0;
    }

    .menu-label {
        padding: 5px 15px;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.7);
        font-weight: 600;
        flex-shrink: 0;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0 10px;
        margin: 0;
    }

    .sidebar-menu li {
        margin-bottom: 6px;
    }

    .sidebar-menu li a {
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.2s;
    }

    .sidebar-menu li a i.icon-main {
        width: 22px;
        font-size: 16px;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
        background-color: white;
        color: #a31515;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .sidebar-menu li a.active i.icon-main {
        color: #a31515;
    }

    .has-dropdown > a {
        justify-content: space-between;
    }

    .has-dropdown > a .left-content {
        display: flex;
        align-items: center;
    }

    .dropdown-icon {
        font-size: 11px !important;
        transition: transform 0.3s;
    }

    .sidebar-menu li a.expanded {
        background-color: white;
        color: #a31515;
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
    }

    .sidebar-menu li a.expanded i.icon-main,
    .sidebar-menu li a.expanded .dropdown-icon {
        color: #a31515;
    }

    .sidebar-menu li a.expanded .dropdown-icon {
        transform: rotate(180deg);
    }

    .submenu {
        list-style: none;
        background: rgba(0, 0, 0, 0.25);
        border-bottom-left-radius: 10px;
        border-bottom-right-radius: 10px;
        overflow: hidden;
        display: none;
        padding: 0;
        margin: 0;
    }

    .submenu.show {
        display: block;
    }

    .submenu li {
        margin-bottom: 0;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .submenu li a {
        padding: 8px 12px 8px 35px;
        font-size: 13px;
        border-radius: 0;
        color: white;
        background: transparent !important;
        box-shadow: none !important;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .submenu li a i {
        width: 16px;
        text-align: center;
    }

    .submenu li a:hover {
        background: rgba(255, 255, 255, 0.2) !important;
        color: white !important;
    }

    .sidebar-menu .submenu li a.active {
        background: rgba(255, 255, 255, 0.3) !important;
        color: white !important;
        font-weight: 700;
        box-shadow: inset 4px 0 0 white !important;
    }

    .sidebar-footer {
        padding: 15px 20px;
        flex-shrink: 0;
        margin-top: auto;
    }

    .sidebar-footer hr {
        border: none;
        border-top: 1px solid rgba(255, 255, 255, 0.4);
        margin-bottom: 10px;
    }

    .sidebar-footer a {
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
    }

    .sidebar-footer a:hover {
        opacity: 0.8;
    }

    /* =====================================================
       POPUP KONFIRMASI LOGOUT
    ===================================================== */

    #logoutPopup {
        display: none;
        position: fixed;
        top: 30px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 99999;
    }

    #logoutPopup .logout-popup-box {
        width: 380px;
        background: #ffffff;
        border-radius: 15px;
        padding: 25px 30px;
        text-align: center;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.18);
        border-top: 5px solid #d12027;
    }

    #logoutPopup h3 {
        margin: 5px 0 10px;
        color: #d12027;
        font-size: 20px;
        font-weight: 700;
    }

    #logoutPopup p {
        margin: 0 0 22px;
        color: #555;
        font-size: 14px;
    }

    #logoutPopup button {
        border: none;
        border-radius: 8px;
        padding: 10px 25px;
        font-family: 'Poppins', sans-serif;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        margin: 0 5px;
    }

    #logoutPopup .btn-batal {
        background: #eeeeee;
        color: #555;
    }

    #logoutPopup .btn-batal:hover {
        background: #dddddd;
    }

    #logoutPopup .btn-keluar {
        background: #d12027;
        color: #ffffff;
    }

    #logoutPopup .btn-keluar:hover {
        background: #b51b21;
    }
</style>


<!-- =====================================================
     STRUKTUR SIDEBAR
===================================================== -->

@php
    // Data user yang sedang login
    $user = auth()->user();
    $role = $user->role;
    $idPoli = (int) ($user->id_poli ?? 0);

    // Admin, perawat, dan PMIK dapat melihat semua poli
    $bolehLihatSemuaPoli = in_array($role, [
        'admin',
        'perawat',
        'pmik'
    ]);

    // Dokter hanya melihat menu poli miliknya
    $tampilkanMenuPoli = $bolehLihatSemuaPoli
        || ($role === 'dokter' && in_array($idPoli, [1, 2, 3, 4]));

    // Radiologi untuk admin, role radiologi, dan dokter poli Radiologi
    $tampilkanRadiologi = in_array($role, ['admin', 'radiologi'])
        || ($role === 'dokter' && $idPoli === 5);
@endphp


<div class="sidebar" id="mySidebar">

    <div>

        <div class="sidebar-header">
            <img src="{{ asset('images/logo.png') }}" alt="Logo">
            <h3>KLINIK UTAMA<br>MERAH PUTIH</h3>
        </div>

        <div class="menu-label">Menu Utama</div>

        <ul class="sidebar-menu">

            {{-- Dashboard: semua role --}}
            <li>
                <a href="{{ route('dashboard') }}"
                   class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">

                    <div class="left-content">
                        <i class="fa-solid fa-house icon-main"></i>
                        Dashboard
                    </div>

                </a>
            </li>


            {{-- Pendaftaran: admin dan PMIK --}}
            @if(in_array($role, ['admin', 'pmik']))

            <li>
                <a href="{{ route('pendaftaran.index') }}"
                   class="{{ request()->routeIs('pendaftaran*') ? 'active' : '' }}">

                    <div class="left-content">
                        <i class="fa-solid fa-address-book icon-main"></i>
                        Pendaftaran
                    </div>

                </a>
            </li>

            @endif


            {{-- =================================================
                 MENU POLI
                 Admin, perawat, PMIK: semua poli
                 Dokter: hanya poli miliknya
            ================================================== --}}

            @if($tampilkanMenuPoli)

            @php
                $isSyaraf = request()->routeIs('poli.syaraf*')
                    || request()->is('*syaraf*');

                $isObgyn = request()->routeIs('poli.obgyn*')
                    || request()->is('*obgyn*');

                $isJantung = request()->routeIs('poli.jantung*')
                    || request()->is('*jantung*');

                $isJiwa = request()->routeIs('poli.jiwa*')
                    || request()->is('*jiwa*');

                $poliOpen = $isSyaraf
                    || $isObgyn
                    || $isJantung
                    || $isJiwa
                    || request()->routeIs('poli.*');
            @endphp

            <li class="has-dropdown">

                <a href="#"
                   id="btnPoli"
                   class="{{ $poliOpen ? 'expanded' : '' }}">

                    <div class="left-content">
                        <i class="fa-solid fa-stethoscope icon-main"></i>
                        Poli
                    </div>

                    <i class="fa-solid fa-chevron-down dropdown-icon"></i>

                </a>

                <ul class="submenu {{ $poliOpen ? 'show' : '' }}"
                    id="menuPoli">

                    {{-- Poli Saraf --}}
                    @if($bolehLihatSemuaPoli || $idPoli === 1)

                    <li>
                        <a href="{{ route('poli.syaraf') }}"
                           class="{{ $isSyaraf ? 'active' : '' }}">

                            <i class="fa-solid fa-brain"></i>
                            Poli Syaraf

                        </a>
                    </li>

                    @endif


                    {{-- Poli Obgyn --}}
                    @if($bolehLihatSemuaPoli || $idPoli === 2)

                    <li>
                        <a href="{{ route('poli.obgyn') }}"
                           class="{{ $isObgyn ? 'active' : '' }}">

                            <i class="fa-solid fa-person-dress"></i>
                            Poli Obgyn

                        </a>
                    </li>

                    @endif


                    {{-- Poli Jantung --}}
                    @if($bolehLihatSemuaPoli || $idPoli === 3)

                    <li>
                        <a href="{{ route('poli.jantung') }}"
                           class="{{ $isJantung ? 'active' : '' }}">

                            <i class="fa-solid fa-heart-pulse"></i>
                            Poli Jantung

                        </a>
                    </li>

                    @endif


                    {{-- Poli Jiwa --}}
                    @if($bolehLihatSemuaPoli || $idPoli === 4)

                    <li>
                        <a href="{{ route('poli.jiwa') }}"
                           class="{{ $isJiwa ? 'active' : '' }}">

                            <i class="fa-solid fa-head-side-virus"></i>
                            Poli Jiwa

                        </a>
                    </li>

                    @endif

                </ul>

            </li>

            @endif


            {{-- =================================================
                 MENU RADIOLOGI
                 Admin, role radiologi, dokter id_poli 5
            ================================================== --}}

            @if($tampilkanRadiologi)

            <li>
                <a href="{{ route('radiologi.index') }}"
                   class="{{ request()->routeIs('radiologi*') ? 'active' : '' }}">

                    <div class="left-content">
                        <i class="fa-solid fa-radiation icon-main"></i>
                        Radiologi
                    </div>

                </a>
            </li>

            @endif


            {{-- Audit Trail: admin saja --}}
            @if($role === 'admin')

            <li>
                <a href="{{ route('audit-trail.index') }}"
                   class="{{ request()->routeIs('audit-trail*') ? 'active' : '' }}">

                    <div class="left-content">
                        <i class="fa-solid fa-clock-rotate-left icon-main"></i>
                        Audit Trail
                    </div>

                </a>
            </li>

            @endif


            {{-- =================================================
                 PENGATURAN: ADMIN DAN PMIK
            ================================================== --}}

            @if(in_array($role, ['admin', 'pmik']))

                @php
                    $pengaturanOpen = request()->is('pengaturan/*');
                @endphp

                <li class="has-dropdown">

                    <a href="#"
                       id="btnPengaturan"
                       class="{{ $pengaturanOpen ? 'expanded' : '' }}">

                        <div class="left-content">
                            <i class="fa-solid fa-gear icon-main"></i>
                            Pengaturan
                        </div>

                        <i class="fa-solid fa-chevron-down dropdown-icon"></i>

                    </a>

                    <ul class="submenu {{ $pengaturanOpen ? 'show' : '' }}"
                        id="menuPengaturan">

                        <li>
                            <a href="{{ url('/pengaturan/integrasi-satusehat') }}"
                               class="{{ request()->is('pengaturan/integrasi-satusehat*') ? 'active' : '' }}">

                                <i class="fa-solid fa-plug"></i>
                                Integrasi SATUSEHAT

                            </a>
                        </li>

                    </ul>

                </li>

            @endif

        </ul>

    </div>


    {{-- =====================================================
         KELUAR: SEMUA ROLE
    ====================================================== --}}

    <div class="sidebar-footer">

        <hr>

        <form id="logoutForm"
              method="POST"
              action="{{ route('logout') }}">

            @csrf

            <button
                type="button"
                onclick="showLogoutPopup()"
                style="background:none; border:none; padding:0; cursor:pointer; width:100%;">

                <a href="#" onclick="event.preventDefault();">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    Keluar
                </a>

            </button>

        </form>

    </div>

</div>


<!-- =====================================================
     POPUP LOGOUT
===================================================== -->

<div id="logoutPopup">

    <div class="logout-popup-box">

        <h3>Konfirmasi Keluar</h3>

        <p>
            Apakah Anda yakin ingin keluar dari sistem?
        </p>

        <button
            type="button"
            class="btn-batal"
            onclick="closeLogoutPopup()">

            Batal

        </button>

        <button
            type="button"
            class="btn-keluar"
            onclick="confirmLogout()">

            Keluar

        </button>

    </div>

</div>


<!-- =====================================================
     JAVASCRIPT SIDEBAR
===================================================== -->

<script>

    // Dropdown Poli
    const btnPoli = document.getElementById('btnPoli');

    if (btnPoli) {

        btnPoli.addEventListener('click', function(e) {

            e.preventDefault();

            document.getElementById('menuPoli')
                .classList.toggle('show');

            this.classList.toggle('expanded');

        });

    }


    // Dropdown Pengaturan
    const btnPengaturan = document.getElementById('btnPengaturan');

    if (btnPengaturan) {

        btnPengaturan.addEventListener('click', function(e) {

            e.preventDefault();

            document.getElementById('menuPengaturan')
                .classList.toggle('show');

            this.classList.toggle('expanded');

        });

    }


    // Toggle Sidebar
    function toggleSidebar() {

        const sidebar = document.getElementById('mySidebar');

        sidebar.classList.toggle('hide');

        document.body.classList.toggle('sidebar-collapsed');

    }


    // Popup Logout
    function showLogoutPopup() {

        document.getElementById('logoutPopup').style.display = 'block';

    }


    function closeLogoutPopup() {

        document.getElementById('logoutPopup').style.display = 'none';

    }


    function confirmLogout() {

        document.getElementById('logoutForm').submit();

    }

</script>
