<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <h1><?= $judul ?></h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-default my-shadow mb-4">
                <div class="card-header">
                    <h6 class="card-title">Generate Tagihan Bulanan</h6>
                </div>
                <div class="card-body">
                    <?= form_open('pembayaran/generateTagihan', array('id' => 'formGenerate')) ?>
                    <div class="row">
                         <div class="col-md-3">
                            <div class="form-group">
                                <label>Jenis Pembayaran</label>
                                <select class="form-control" name="id_jenis_pembayaran" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach($jenis_pembayaran as $j): ?>
                                    <option value="<?= $j->id_jenis_pembayaran ?>"><?= $j->nama_pembayaran ?> (<?= number_format($j->nominal) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kelas</label>
                                <select class="form-control" name="id_kelas" required>
                                    <option value="all">Semua Kelas</option>
                                    <?php foreach($kelas as $k): ?>
                                    <option value="<?= $k->id_kelas ?>"><?= $k->nama_kelas ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Bulan</label>
                                <select class="form-control" name="bulan">
                                    <?php 
                                    $bulans = ['Juli','Agustus','September','Oktober','November','Desember','Januari','Februari','Maret','April','Mei','Juni'];
                                    foreach($bulans as $b) echo "<option value='$b'>$b</option>";
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                             <div class="form-group">
                                <label>Tahun</label>
                                <input type="number" class="form-control" name="tahun" value="<?= date('Y') ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                             <label>&nbsp;</label>
                             <button type="submit" class="btn btn-primary btn-block">Generate</button>
                        </div>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
            
            <!-- List of Bills could go here, loading via Ajax -->
        </div>
    </section>
</div>

<script>
    $('#formGenerate').submit(function(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Generate Tagihan?',
            text: "Proses ini akan membuat tagihan untuk siswa yang dipilih.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Generate!'
        }).then((result) => {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if(response.status) {
                            Swal.fire('Sukses', response.message, 'success');
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }
                    }
                });
            }
        });
    });
</script>
