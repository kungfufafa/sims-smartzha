<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $judul ?></h1>
                </div>
                <div class="col-sm-6">
                     <a href="<?= base_url('dataorangtua') ?>" class="btn btn-sm btn-default float-right">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
             <?= form_open('dataorangtua/update', array('id' => 'formEditOrangtua')) ?>
             <input type="hidden" name="id_orangtua" value="<?= $orangtua->id_orangtua ?>">
            <div class="card card-default my-shadow mb-4">
                <div class="card-header">
                    <h6 class="card-title"><?= $subjudul ?></h6>
                </div>
                <div class="card-body">
                    <div class="form-group row">
                        <label for="nama_orangtua" class="col-sm-3 col-form-label">Nama Lengkap</label>
                        <div class="col-sm-9">
                             <input type="text" class="form-control" name="nama_orangtua" value="<?= $orangtua->nama_orangtua ?>" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="username" class="col-sm-3 col-form-label">Username</label>
                         <div class="col-sm-9">
                            <input type="text" class="form-control" name="username" value="<?= $orangtua->username ?>" required>
                         </div>
                    </div>
                    <div class="form-group row">
                        <label for="password" class="col-sm-3 col-form-label">Password (Biarkan kosong jika tidak diganti)</label>
                         <div class="col-sm-9">
                             <input type="password" class="form-control" name="password" placeholder="Password Baru">
                         </div>
                    </div>
                     <div class="form-group row">
                        <label for="email" class="col-sm-3 col-form-label">Email</label>
                         <div class="col-sm-9">
                             <input type="email" class="form-control" name="email" value="<?= $orangtua->email ?>">
                         </div>
                    </div>
                     <div class="form-group row">
                        <label for="nohp" class="col-sm-3 col-form-label">No. HP</label>
                         <div class="col-sm-9">
                             <input type="number" class="form-control" name="nohp" value="<?= $orangtua->nohp ?>">
                         </div>
                    </div>
                    <div class="form-group row">
                        <label for="alamat" class="col-sm-3 col-form-label">Alamat</label>
                         <div class="col-sm-9">
                             <textarea class="form-control" name="alamat"><?= $orangtua->alamat ?></textarea>
                         </div>
                    </div>
                </div>
                <div class="card-footer">
                     <button type="submit" class="btn btn-primary float-right">Simpan Perubahan</button>
                </div>
            </div>
            <?= form_close() ?>
        </div>
    </section>
</div>

<script>
    $(document).ready(function() {
        $('#formEditOrangtua').submit(function(e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.status) {
                        Swal.fire('Sukses', 'Data berhasil diperbarui', 'success').then(() => {
                            window.location.href = "<?= base_url('dataorangtua') ?>";
                        });
                    } else {
                        var errors = '';
                         if (response.errors) {
                            $.each(response.errors, function(key, val) {
                                errors += val + '<br>';
                            });
                         } else {
                             errors = 'Gagal menyimpan data';
                         }
                        Swal.fire('Gagal', errors, 'error');
                    }
                }
            });
        });
    });
</script>
