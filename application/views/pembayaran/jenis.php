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
                        <button type="button" onclick="add()" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i><span class="d-none d-sm-inline-block ml-1">Tambah Jenis</span>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="jenis_table" class="table table-striped table-bordered table-hover table-sm">
                            <thead>
                            <tr>
                                <th width="50" class="text-center">No</th>
                                <th>Nama Pembayaran</th>
                                <th>Kategori</th>
                                <th>Nominal</th>
                                <th>Tahun/Semester</th>
                                <th width="100" class="text-center">Aksi</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal -->
<div class="modal fade" id="modalJenis" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Jenis Pembayaran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('pembayaran/saveJenis', array('id' => 'formJenis')) ?>
            <input type="hidden" name="id_jenis_pembayaran">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Pembayaran</label>
                    <input type="text" class="form-control" name="nama_pembayaran" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select class="form-control" name="kategori">
                        <option value="Bulanan">Bulanan</option>
                        <option value="Bebas">Bebas (Sekali Bayar)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nominal (Rp)</label>
                    <input type="number" class="form-control" name="nominal" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
    var table;

    $(document).ready(function() {
        ajaxcsrf();
        
        table = $('#jenis_table').DataTable({
            "processing": true,
            "serverSide": true,
            "ajax": {
                "url": "<?= base_url('pembayaran/dataJenis') ?>",
                "type": "POST"
            },
             "columns": [
                { "data": "id_jenis_pembayaran", "orderable": false },
                { "data": "nama_pembayaran" },
                { "data": "kategori" },
                { "data": "nominal", "render": $.fn.dataTable.render.number('.', ',', 0, 'Rp ') },
                { "data": "tahun", "render": function(data, type, row) { return row.tahun + ' ' + row.nama_smt; } },
                { "data": null, "className": "text-center", "render": function(data, type, row) {
                    return '<button class="btn btn-warning btn-xs mr-1" onclick=\'edit('+JSON.stringify(row)+')\'><i class="fa fa-edit"></i></button>' +
                           '<button class="btn btn-danger btn-xs" onclick="hapus('+row.id_jenis_pembayaran+')"><i class="fa fa-trash"></i></button>';
                }}
            ]
        });

        $('#formJenis').submit(function(e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.status) {
                        $('#modalJenis').modal('hide');
                        reload_ajax();
                        Swal.fire('Sukses', 'Data disimpan', 'success');
                    }
                }
            });
        });
    });

    function reload_ajax() {
        table.ajax.reload(null, false);
    }

    function add() {
        $('#formJenis')[0].reset();
        $('[name="id_jenis_pembayaran"]').val('');
        $('#modalJenis').modal('show');
    }

    function edit(data) {
        $('#formJenis')[0].reset();
        $('[name="id_jenis_pembayaran"]').val(data.id_jenis_pembayaran);
        $('[name="nama_pembayaran"]').val(data.nama_pembayaran);
        $('[name="kategori"]').val(data.kategori);
        $('[name="nominal"]').val(data.nominal);
        $('#modalJenis').modal('show');
    }

    function hapus(id) {
         Swal.fire({
            title: 'Hapus?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Tidak'
        }).then((result) => {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    url: "<?= base_url('pembayaran/deleteJenis') ?>",
                    type: "POST",
                    data: {id_jenis_pembayaran: id},
                    dataType: 'json',
                    success: function(response) {
                        reload_ajax();
                        Swal.fire('Terhapus', '', 'success');
                    }
                });
            }
        });
    }
</script>
