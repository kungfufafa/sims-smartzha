<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $judul ?></h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-default my-shadow mb-4">
                <div class="card-header">
                    <h6 class="card-title"><?= $subjudul ?></h6>
                    <div class="card-tools">
                        <button type="button" onclick="reload_ajax()" class="btn btn-sm btn-default">
                            <i class="fa fa-sync"></i> <span class="d-none d-sm-inline-block ml-1">Reload</span>
                        </button>
                        <button type="button" data-toggle="modal" data-target="#createModal" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i><span class="d-none d-sm-inline-block ml-1">Tambah Data</span>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="orangtua_table" class="table table-striped table-bordered table-hover table-sm">
                            <thead>
                            <tr>
                                <th width="50" class="text-center">No</th>
                                <th>Nama Orangtua</th>
                                <th>Username</th>
                                <th>No. HP</th>
                                <th>Email</th>
                                <th>Alamat</th>
                                <th width="80" class="text-center">Status</th>
                                <th width="180" class="text-center">Aksi</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Create -->
<div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createModalLabel">Tambah Orangtua</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('dataorangtua/create', array('id' => 'formOrangtua')) ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="nama_orangtua">Nama Lengkap</label>
                    <input type="text" class="form-control" name="nama_orangtua" required>
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" name="email">
                </div>
                 <div class="form-group">
                    <label for="nohp">No. HP</label>
                    <input type="number" class="form-control" name="nohp">
                </div>
                <div class="form-group">
                    <label for="alamat">Alamat</label>
                    <textarea class="form-control" name="alamat"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="btn-submit">Simpan</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
<!-- Modal Kelola Anak -->
<div class="modal fade" id="modalAnak" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kelola Anak / Siswa</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p><strong>Orangtua:</strong> <span id="lbl_orangtua"></span></p>
                
                <!-- Add Form -->
                <div class="form-group">
                    <label>Tambah Anak</label>
                    <div class="input-group">
                        <select class="form-control select2" id="search_siswa" style="width: 80%;"></select>
                        <div class="input-group-append">
                             <button class="btn btn-primary" onclick="addAnak()">Tambah</button>
                        </div>
                    </div>
                </div>
                
                <hr>
                <h6>Daftar Anak:</h6>
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="list_anak"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    var table;
    var current_id_orangtua;

    $(document).ready(function() {
        // Ensure CSRF token is attached to all AJAX requests on this page.
        ajaxcsrf();

        table = $('#orangtua_table').DataTable({
            "processing": true,
            "serverSide": true,
            "order": [],
            "ajax": {
                "url": "<?= base_url('dataorangtua/data') ?>",
                "type": "POST"
            },
            "columns": [
                { "data": "id_orangtua", "orderable": false }, 
                { "data": "nama_orangtua" },
                { "data": "username" },
                { "data": "nohp" },
                { "data": "email" },
                { "data": "alamat" },
                { "data": "active", "className": "text-center", "render": function(data, type, row) {
                    if (data == '1') {
                        return '<span class="badge badge-success">Aktif</span>';
                    } else if (data == '0') {
                        return '<span class="badge badge-danger">Nonaktif</span>';
                    } else {
                        return '<span class="badge badge-warning">Belum Diaktifkan</span>';
                    }
                }},
                { "data": null, "className": "text-center", "render": function(data) {
                    var activeBtn = '';
                    if (data.active == '1') {
                        activeBtn = `<button class="btn btn-secondary btn-xs mr-1" onclick="activate(${data.id_orangtua}, '${data.nama_orangtua}', 'nonaktifkan')"><i class="fa fa-ban"></i></button>`;
                    } else {
                        activeBtn = `<button class="btn btn-success btn-xs mr-1" onclick="activate(${data.id_orangtua}, '${data.nama_orangtua}', 'aktifkan')"><i class="fa fa-check"></i></button>`;
                    }
                    return `
                        ${activeBtn}
                        <button class="btn btn-info btn-xs mr-1" onclick="kelolaAnak(${data.id_orangtua}, '${data.nama_orangtua}')"><i class="fa fa-users"></i></button>
                        ${data.action}
                    `;
                }}
            ]
        });
        
        $('#search_siswa').select2({
            placeholder: 'Cari Siswa...',
            dropdownParent: $('#modalAnak'),
            minimumInputLength: 1,
            ajax: {
                url: '<?= base_url('dataorangtua/searchSiswa') ?>',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    var query = { q: params.term || '' };
                    if ($.ajaxSettings && $.ajaxSettings.data) {
                        query = $.extend({}, $.ajaxSettings.data, query);
                    }
                    return query;
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        $('#formOrangtua').submit(function(e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.status) {
                        $('#createModal').modal('hide');
                        reload_ajax();
                        Swal.fire('Sukses', 'Data berhasil disimpan', 'success');
                        $('#formOrangtua')[0].reset();
                    } else {
                        var errors = '';
                        $.each(response.errors, function(key, val) {
                            errors += val + '<br>';
                        });
                        Swal.fire('Gagal', errors, 'error');
                    }
                }
            });
        });
    });

    function kelolaAnak(id, nama) {
        current_id_orangtua = id;
        $('#lbl_orangtua').text(nama);
        $('#modalAnak').modal('show');
        loadAnak(id);
    }
    
    function loadAnak(id) {
        $.ajax({
            url: '<?= base_url('dataorangtua/getAnak/') ?>' + id,
            success: function(res) {
                var html = '';
                if(res.length > 0) {
                    $.each(res, function(i, v) {
                        html += `<tr>
                                    <td>${v.nama}</td>
                                    <td>${v.nama_kelas}</td>
                                    <td><button class="btn btn-xs btn-danger" onclick="hapusAnak(${v.id_siswa})"><i class="fa fa-trash"></i></button></td>
                                 </tr>`;
                    });
                } else {
                    html = '<tr><td colspan="3" class="text-center">Belum ada anak yang terhubung</td></tr>';
                }
                $('#list_anak').html(html);
            }
        });
    }
    
    function addAnak() {
        var id_siswa = $('#search_siswa').val();
         if(!id_siswa) {
             Swal.fire('Error', 'Pilih siswa dulu', 'error');
             return;
         }
         
         $.ajax({
             url: '<?= base_url('dataorangtua/addAnak') ?>',
             type: 'POST',
             data: {id_orangtua: current_id_orangtua, id_siswa: id_siswa},
             dataType: 'json',
             success: function(res) {
                 if(res.status) {
                     loadAnak(current_id_orangtua);
                     $('#search_siswa').val(null).trigger('change');
                     Swal.fire('Sukses', res.message, 'success');
                 } else {
                     Swal.fire('Gagal', res.message, 'error');
                 }
             }
         });
    }
    
    function hapusAnak(id_siswa) {
        Swal.fire({
            title: 'Hapus Link?',
            text: "Siswa ini akan dipisahkan dari orangtua ini.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                     url: '<?= base_url('dataorangtua/deleteAnak') ?>',
                     type: 'POST',
                     data: {id_siswa: id_siswa},
                     dataType: 'json',
                     success: function(res) {
                         if(res.status) {
                             loadAnak(current_id_orangtua);
                             Swal.fire('Sukses', res.message, 'success');
                         }
                     }
                 });
            }
        });
    }

    function reload_ajax() {
        table.ajax.reload(null, false);
    }
    
    function activate(id, nama, action) {
        var msg = action == 'aktifkan' ? 'Aktifkan' : 'Nonaktifkan';
        Swal.fire({
            title: msg + ' orangtua ini?',
            text: nama,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "<?= base_url('dataorangtua/activate') ?>",
                    type: "POST",
                    data: {id_orangtua: id, is_active: action, nama: nama},
                    dataType: 'json',
                    success: function(response) {
                        if (response.status) {
                            Swal.fire('Sukses', response.msg, 'success');
                            reload_ajax();
                        } else {
                            Swal.fire('Gagal', response.msg, 'error');
                        }
                    }
                });
            }
        });
    }
    
    function hapus(id) {
        Swal.fire({
            title: 'Apakah anda yakin?',
            text: "Data akan dihapus!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "<?= base_url('dataorangtua/delete') ?>",
                    type: "POST",
                    data: {id_orangtua: id},
                    dataType: 'json',
                    success: function(response) {
                        if (response.status) {
                            Swal.fire('Terhapus!', 'Data berhasil dihapus.', 'success');
                            reload_ajax();
                        } else {
                            Swal.fire('Gagal!', 'Terjadi kesalahan.', 'error');
                        }
                    }
                });
            }
        })
    }
</script>
