<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-light-teal my-shadow">
    <!-- Brand Logo -->
    <a href="<?= base_url(); ?>" class="brand-link bg-white">
        <?php $logo_app = $setting->logo_kiri == null ? base_url() . 'assets/img/favicon.png' : base_url() . $setting->logo_kiri; ?>
        <img src="<?= $logo_app ?>" alt="App Logo" class="brand-image"
             style="opacity: .8">
        <span class="brand-text font-weight-light"><?= $setting->nama_aplikasi ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <?php $avatar = isset($user->foto) && file_exists($user->foto) ? base_url() . $user->foto : base_url() . 'assets/adminlte/dist/img/avatar5.png'; ?>
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel border-0 d-flex mt-3 mb-3">
            <div class="image">
                <img src="<?= $avatar ?>" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block" style="line-height: 1">
                    <?= $user->nama_lengkap ?? 'NoName' ?>
                    <br>
                    <small class="text-muted">
                        <?= $user->jabatan ?? 'Admin' ?>
                    </small>
                </a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2 pb-5">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent"
                id="tree-menus" data-widget="treeview" role="menu" data-accordion="false">
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

<script>
    const page = <?= json_encode($this->uri->segment(1)) ?>;
    const pageact = <?= json_encode($this->uri->segment(2)) ?>;
    const menus = [
        {
            'header': 'HOME', 'cbt': '1',
            'menu': [
                {'name': 'Dashboard', 'link': 'dashboard', 'icon': 'fas fa-desktop', 'cbt': '1'},
                {
                    'name': 'Data Umum', 'icon': 'fas fa-server', 'cbt': '1',
                    'submenu': [
                        {'name':"Tahun Pelajaran", 'link':"datatahun", 'icon': 'far fa-calendar-check'},
                        {'name':"Mata Pelajaran", 'link':"datamapel", 'icon': 'fa fa-book'},
                        {'name':"Jurusan", 'link':"datajurusan", 'icon': 'fa fa-flask'},
                        {'name':"Kelas / Rombel", 'link':"datakelas", 'icon': 'fa fa-school'},
                        {'name':"Siswa", 'link':"datasiswa", 'icon': 'fa fa-users'},
                        {'name':"Orangtua", 'link':"dataorangtua", 'icon': 'fa fa-user-friends'},
                        {'name':"Ekstrakurikuler", 'link':"dataekstra", 'icon': 'fa fa-chess'},
                        {'name':"Guru", 'link':"dataguru", 'icon': 'fa fa-chalkboard-teacher'}
                    ]
                },
                {
                    'name': 'Data E-Learning', 'icon': 'fas fa-chalkboard', 'cbt': '0',
                    'submenu': [
                        {'name': "Jadwal Pelajaran", 'link': "elearning/jadwal", 'icon': 'fa fa-calendar-alt'},
                        {'name': "Materi", 'link': "elearning/materi", 'icon': 'fa fa-pencil-ruler'},
                        {'name': "Tugas", 'link': "elearning/tugas", 'icon': 'fa fa-drafting-compass'},
                        {'name': "Perpustakaan Digital", 'link': "elearning/perpustakaan", 'icon': 'fa fa-book'},
                    ]
                },
                {
                    'name': 'Data Ujian', 'icon': 'fa fa-user-graduate', 'cbt': '1',
                    'submenu': [
                        {'name':"Jenis Ujian", 'link':"cbtjenis", 'icon': 'fa fa-project-diagram'},
                        {'name':"Sesi", 'link':"cbtsesi", 'icon': 'far fa-clock'},
                        {'name':"Ruang", 'link':"cbtruang", 'icon': 'fa fa-door-open'},
                        {'name':"Nomor Peserta", 'link':"cbtnomorpeserta", 'icon': 'far fa-id-card'},
                        {'name':"Atur Ruang/Sesi", 'link':"cbtsesisiswa", 'icon': 'fa fa-user-clock'},
                        {'name':"Bank Soal", 'link':"cbtbanksoal", 'icon': 'far fa-folder-open'},
                        {'name':"Jadwal", 'link':"cbtjadwal", 'icon': 'far fa-calendar-alt'},
                        {'name':"Alokasi Waktu", 'link':"cbtalokasi", 'icon': 'fa fa-clock-o'},
                        {'name':"Pengawas", 'link':"cbtpengawas", 'icon': 'fa fa-briefcase'},
                        {'name':"Token", 'link':"cbttoken", 'icon': 'fa fa-key'}
                    ]
                },
                {
                    'name': 'Pengumuman', 'link': 'pengumuman', 'icon': 'fas fa-bullhorn', 'cbt': '1'
                },
                {
                    'name': 'Log Aktivitas', 'link': 'datalogs', 'icon': 'fas fa-clock', 'cbt': '1'
                },
            ]
        },
        {
            'header': 'PEMBAYARAN', 'cbt': '1',
            'menu': [
                {
                    'name': 'Kelola Pembayaran', 'icon': 'fas fa-money-bill-wave', 'cbt': '1',
                    'submenu': [
                        {'name': 'Jenis Pembayaran', 'link':"pembayaran/jenis", 'icon': 'fa fa-list'},
                        {'name': 'Tagihan', 'link':"pembayaran/tagihan", 'icon': 'fa fa-file-invoice'},
                        {'name': 'Transaksi', 'link':"pembayaran/transaksi", 'icon': 'fa fa-receipt'}
                    ]
                },
            ]
        },
        {
            'header': 'PELAKSANAAN', 'cbt': '1',
            'menu': [
                {
                    'name': 'Hasil E-Learning', 'icon': 'fas fa-microscope', 'cbt': '0',
                    'submenu': [
                        {'name': 'Nilai Harian', 'link':"elearning/status", 'icon': 'far fa-clipboard'},
                        {'name': 'Kehadiran Harian', 'link':"elearning/harian", 'icon': 'fa fa-user-check'},
                        {'name': 'Kehadiran Bulanan', 'link':"elearning/bulanan", 'icon': 'fa fa-tasks'},
                        {'name': 'Rekap Nilai', 'link':"elearning/nilaisemester", 'icon': 'fa fa-trophy'},
                    ]
                },
                {
                    'name': 'Pelaksanaan Ujian', 'icon': 'fas fa-graduation-cap', 'cbt': '1',
                    'submenu': [
                        {'name': 'Cetak', 'link':"cbtcetak", 'icon': 'fa fa-print'},
                        {'name': 'Aktivasi Peserta', 'link':"cbtactivate", 'icon': 'fa fa-users-cog'},
                        {'name': 'Status Siswa', 'link':"cbtstatus", 'icon': 'fa fa-user-clock'},
                        {'name': 'Hasil Ujian', 'link':"cbtnilai", 'icon': 'fa fa-file-alt'},
                        {'name': 'Rekap Nilai', 'link':"cbtrekap", 'icon': 'fas fa-trophy'},
                    ]
                },
            ]
        },
        {
            'header': 'RAPOR', 'cbt': '1',
            'menu': [
                {'name': 'Setting Rapor', 'link': 'rapor', 'icon': 'fas fa-book', 'cbt': '1'},
                {'name': 'Kumpulan Nilai Rapor', 'link': 'bukurapor', 'icon': 'fas fa-book', 'cbt': '0'},
                {'name': 'Alumni', 'link': 'dataalumni', 'icon': 'fa fa-users', 'cbt': '0'},
            ]
        },
        {
            'header': 'PENGATURAN',  'cbt': '1',
            'menu': [
                {'name': 'Profile Sekolah', 'link': 'sekolah', 'icon': 'fas fa-university', 'cbt': '1',},
                {
                    'name': 'User Management', 'icon': 'fa fa-users-cog', 'cbt': '1',
                    'submenu': [
                        {'name': 'Administrator', 'link':"useradmin", 'icon': 'fas fa-cog'},
                        {'name': 'Guru', 'link':"userguru", 'icon': 'fas fa-user-tie'},
                        {'name': 'Siswa', 'link':"usersiswa", 'icon': 'fas fa-users'},
                        {'name': 'Orangtua', 'link':"userorangtua", 'icon': 'fas fa-user-friends'}
                    ]
                },
                {
                    'name': 'Database', 'icon': 'fa fa-users-cog', 'cbt': '1',
                    'submenu': [
                        {'name': 'Backup', 'link':"dbmanager", 'icon': 'fas fa-database'},
                        {'name': 'Data Manager', 'link':"dbclear", 'icon': 'fas fa-database'},
                        {'name': 'Image Converter', 'link':"dbconvert", 'icon': 'fas fa-image'},
                    ]
                },
            ]
        },
        {'name': 'LOGOUT', 'link': 'pengumuman', 'icon': 'fas fa-sign-out-alt',  'cbt': '1'},
    ];

    const loginModeSetting = <?= json_encode(isset($setting->login_mode) ? (string) $setting->login_mode : null) ?>;
    const storedLoginMode = localStorage.getItem('garudaCBT.login');
    const isForcedMode = loginModeSetting === '0' || loginModeSetting === '1';
    const loginMode = isForcedMode ? loginModeSetting : ((storedLoginMode === '1' || storedLoginMode === '0') ? storedLoginMode : '0');
    localStorage.setItem('garudaCBT.login', loginMode);
    const isCbtMode = loginMode === '1'
    let htmlMenu = '';
    menus.forEach(function (header) {
        //console.log(header)
        if (isCbtMode && header.cbt === '0') {
            return
        }
        if (header.header) {
            htmlMenu += `<li class="nav-header">${header.header}</li>`;
            header.menu.forEach(function (menu) {
                if (isCbtMode && menu.cbt === '0') {
                    return
                }
                if (menu.submenu) {
                    var subs = menu.submenu.map(function(item) {
                        if (item['link'].includes('/')) {
                            return item['link'].split('/')[1]
                        } else return item['link'];
                    });
                    htmlMenu += `<li class="nav-item has-treeview ${subs.includes(pageact) || subs.includes(page) ? "menu-open" : ""}">
                    <a href="#" class="nav-link ${subs.includes(pageact) || subs.includes(page) ? "active" : ""}">
                        <i class="nav-icon ${menu.icon}"></i>
                        <p>${menu.name}<i class="fas fa-angle-left right"></i></p>
                    </a><ul class="nav nav-treeview">`;
                    menu.submenu.forEach(function (sub) {
                        htmlMenu += `<li class="nav-item">
                            <a href="${base_url + sub.link}"
                               class="nav-link ${page+'/'+pageact === sub.link || page === sub.link ? "active" : ""}">
                                <i class="${sub.icon} nav-icon"></i>
                                <p>${sub.name}</p>
                            </a>
                        </li>`;
                    })
                    htmlMenu += `</ul></li>`;
                } else {
                    htmlMenu += `<li class="nav-item"><a href="${base_url + menu.link}"
                       class="nav-link ${page === menu.link ? "active" : ""}">
                        <i class="nav-icon ${menu.icon}"></i>
                        <p>${menu.name}</p>
                    </a></li>`
                }
            })
        } else {
            htmlMenu += `<hr /><li class="nav-item">
                    <a href="#" onclick="logout()" class="nav-link">
                        <i class="${header.icon} nav-icon"></i>
                        <p>${header.name}</p>
                    </a>
                </li>`;
        }
    })
    $('#tree-menus').html(htmlMenu)
</script>
