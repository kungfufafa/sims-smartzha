<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Dashboard Orangtua</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="alert alert-info">
                Selamat Datang, <strong><?= $parent->nama_orangtua ?></strong>
            </div>
            
            <div class="row">
                <?php foreach ($siswas as $siswa): ?>
                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        <div class="card-body box-profile">
                            <div class="text-center">
                                <img class="profile-user-img img-fluid img-circle"
                                     src="<?= base_url('assets/img/siswa.png') ?>" // Use actual photo if available
                                     alt="User profile picture">
                            </div>
                            <h3 class="profile-username text-center"><?= $siswa->nama ?></h3>
                            <p class="text-muted text-center"><?= $siswa->nama_kelas ?></p>
                            <ul class="list-group list-group-unbordered mb-3">
                                <li class="list-group-item">
                                    <b>NIS</b> <a class="float-right"><?= $siswa->nis ?></a>
                                </li>
                                 <li class="list-group-item">
                                    <b>NISN</b> <a class="float-right"><?= $siswa->nisn ?></a>
                                </li>
                            </ul>
                            <a href="<?= base_url('orangtua/pembayaran/'.$siswa->id_siswa) ?>" class="btn btn-primary btn-block"><b>Lihat Pembayaran</b></a>
                            <!-- Add more buttons for Rapor etc -->
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>
