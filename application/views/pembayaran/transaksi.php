<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <h1><?= $judul ?></h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Pending Verification -->
             <div class="card card-warning card-outline mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="card-title mb-0">Verifikasi Pembayaran (Pending) <small id="pendingCount" class="ml-2 badge badge-warning"><?= count($pending) ?></small></h6>
                    <div style="min-width:260px;">
                        <div class="input-group input-group-sm">
                            <input id="searchPending" type="text" class="form-control form-control-sm" placeholder="Cari Siswa, Kelas, atau Jenis pembayaran...">
                            <div class="input-group-append">
                                <button class="btn btn-default" type="button" onclick="$('#searchPending').val('').trigger('input')"><i class="fa fa-times"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table id="pendingTable" class="table table-striped text-sm">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Metode</th>
                                <th>Jenis</th>
                                <th>Bulan/Tahun</th>
                                <th>Nominal</th>
                                <th>Bukti</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($pending)): ?>
                                <tr><td colspan="8" class="text-center">Tidak ada pembayaran menunggu verifikasi.</td></tr>
                            <?php else: ?>
                                <?php foreach($pending as $p): ?>
                                <?php
                                    // format date/time for display and data-date for sorting
                                    $rawDate = isset($p->tanggal_bayar) ? $p->tanggal_bayar : null;
                                    $humanDate = $rawDate ? date('d M Y H:i', strtotime($rawDate)) : '-';
                                    $dataDate = $rawDate ? date('Y-m-d H:i:s', strtotime($rawDate)) : '';
                                    $kelasName = isset($p->nama_kelas) ? $p->nama_kelas : (isset($p->kelas) ? $p->kelas : '');
                                ?>
                                <tr data-id="<?= $p->id_pembayaran ?>" data-date="<?= $dataDate ?>" data-class="<?= $kelasName ?>">
                                    <td class="col-siswa"><?= $p->nama ?> (<?= $p->nis ?>)</td>
                                    <td>
                                        <?php 
                                        $badges = [
                                            'transfer' => 'badge-primary',
                                            'qris' => 'badge-info', 
                                            'tunai' => 'badge-success'
                                        ];
                                        $cls = isset($badges[$p->metode_pembayaran]) ? $badges[$p->metode_pembayaran] : 'badge-secondary';
                                        ?>
                                        <span class="badge <?= $cls ?>"><?= strtoupper($p->metode_pembayaran) ?></span>
                                    </td>
                                    <td class="col-jenis"><?= $p->nama_pembayaran ?></td>
                                    <td><?= $p->bulan ?> <?= $p->tahun ?></td>
                                    <?php
                                    $nominalFinal = isset($p->nominal_final) && $p->nominal_final
                                        ? (float) $p->nominal_final
                                        : (isset($p->nominal_tagihan) ? (float) $p->nominal_tagihan : (float) $p->jumlah_bayar);
                                    $totalTerbayar = isset($p->total_terbayar) ? (float) $p->total_terbayar : 0.0;
                                    $sisaSaatIni = max($nominalFinal - $totalTerbayar, 0);
                                    $sisaSetelah = max($sisaSaatIni - (float) $p->jumlah_bayar, 0);
                                    $potongan = isset($p->nominal_potongan) ? (float) $p->nominal_potongan : 0.0;
                                    ?>
                                    <td>
                                        Rp <?= number_format($p->jumlah_bayar) ?>
                                        <br><small class="text-muted">Tagihan: Rp <?= number_format($nominalFinal) ?></small>
                                        <?php if ($potongan > 0): ?>
                                            <br><small class="text-muted">Potongan: Rp <?= number_format($potongan) ?></small>
                                        <?php endif; ?>
                                        <br><small class="text-muted">Sisa setelah verifikasi: Rp <?= number_format($sisaSetelah) ?></small>
                                    </td>
                                    <td>
                                        <?php if($p->bukti_upload): ?>
                                            <button class="btn btn-xs btn-info" onclick="openPreview(<?= $p->id_pembayaran ?>, '<?= base_url($p->bukti_upload) ?>')"><i class="fa fa-image"></i> Lihat</button>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-tanggal text-nowrap"><?= $humanDate ?></td>
                                    <td>
                                        <button class="btn btn-xs btn-success" onclick="confirmVerify(<?= $p->id_pembayaran ?>, 'accept')"><i class="fa fa-check"></i> Terima</button>
                                        <button class="btn btn-xs btn-danger" onclick="confirmVerify(<?= $p->id_pembayaran ?>, 'reject')"><i class="fa fa-times"></i> Tolak</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
             </div>
        
            <!-- Input Manual (Existing) -->
            <div class="card card-default my-shadow collapsed-card">
                <div class="card-header">
                    <h6 class="card-title">Input Pembayaran Tunai (Manual)</h6>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pilih Kelas</label>
                                <select id="selectKelas" class="form-control">
                                    <option value="">Pilih Kelas</option>
                                    <?php foreach ($kelas as $k) : ?>
                                        <option value="<?= $k->id_kelas ?>"><?= $k->nama_kelas ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Pilih Siswa</label>
                                <select id="selectSiswa" class="form-control" disabled>
                                    <option value="">Pilih Siswa</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div id="billContainer" class="mt-3"></div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    $(document).ready(function() {
        // Search Handler
        $('#searchPending').on('input', function() {
            var q = $(this).val().toLowerCase().trim();
            $('#pendingTable tbody tr').each(function() {
                var $tr = $(this);
                if (!q) {
                    $tr.show();
                    return;
                }
                var siswa = ($tr.find('.col-siswa').text() || '').toLowerCase();
                var jenis = ($tr.find('.col-jenis').text() || '').toLowerCase();
                var kelas = ($tr.attr('data-class') || '').toLowerCase();
                var metode = ($tr.find('span.badge').first().text() || '').toLowerCase();
                var tanggal = ($tr.find('.col-tanggal').text() || '').toLowerCase();

                if (
                    siswa.indexOf(q) !== -1 ||
                    jenis.indexOf(q) !== -1 ||
                    kelas.indexOf(q) !== -1 ||
                    metode.indexOf(q) !== -1 ||
                    tanggal.indexOf(q) !== -1
                ) {
                    $tr.show();
                } else {
                    $tr.hide();
                }
            });
        });

        // Hook modal buttons
        var currentPreviewId = null;
        $('#previewAcceptBtn').on('click', function() {
            if (!currentPreviewId) return;
            processVerify(currentPreviewId, 'accept', null, function() {
                $('#modalPreview').modal('hide');
            });
        });

        $('#previewRejectToggleBtn').on('click', function() {
            var $noteContainer = $('#previewNoteContainer');
            if ($noteContainer.is(':visible')) {
                var note = $('#previewRejectNote').val().trim();
                if (!note) {
                    Swal.fire('Perhatian', 'Alasan penolakan harus diisi.', 'warning');
                    return;
                }
                processVerify(currentPreviewId, 'reject', note, function() {
                    $('#modalPreview').modal('hide');
                    $('#previewRejectNote').val('');
                    $('#previewNoteContainer').hide();
                    $('#previewRejectToggleBtn').text('Tolak');
                });
            } else {
                $noteContainer.show();
                $('#previewRejectToggleBtn').text('Kirim Tolak');
                $('#previewRejectNote').focus();
            }
        });

        $('#modalPreview').on('hidden.bs.modal', function () {
            currentPreviewId = null;
            $('#previewImage').attr('src', '');
            $('#previewRejectNote').val('');
            $('#previewNoteContainer').hide();
            $('#previewRejectToggleBtn').text('Tolak');
        });

        // Existing handlers
        $('#selectKelas').change(function() {
            var id = $(this).val();
            $('#selectSiswa').html('<option value="">Loading...</option>').prop('disabled', true);
            $('#billContainer').html('');
            
            if(id) {
                $.ajax({
                    url: "<?= base_url('pembayaran/getSiswaByKelas/') ?>" + id,
                    type: "GET",
                    dataType: 'json',
                    success: function(data) {
                        var html = '<option value="">Pilih Siswa</option>';
                        $.each(data, function(i, v) {
                            html += '<option value="'+v.id_siswa+'">'+v.nama+'</option>';
                        });
                        $('#selectSiswa').html(html).prop('disabled', false);
                    }
                });
            } else {
                $('#selectSiswa').html('<option value="">Pilih Siswa</option>');
            }
        });

        $('#selectSiswa').change(function() {
            var id = $(this).val();
            $('#billContainer').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading tagihan...</div>');
            
            if(id) {
                $.ajax({
                    url: "<?= base_url('pembayaran/getUnpaidBills/') ?>" + id,
                    type: "GET",
                    dataType: 'json',
                    success: function(data) {
                        if(data.length > 0) {
                            var table = '<table class="table table-bordered table-sm"><thead><tr><th>Jenis</th><th>Periode</th><th>Tagihan</th><th>Terbayar</th><th>Sisa</th><th>Potongan</th><th>Aksi</th></tr></thead><tbody>';
                            $.each(data, function(i, v) {
                                var nominalFinal = Number(v.nominal_final || v.nominal || 0);
                                var totalTerbayar = Number(v.total_terbayar || v.approved_total || 0);
                                var sisaBayar = Number(v.sisa_bayar || Math.max(nominalFinal - totalTerbayar, 0));
                                var sisaTersedia = Number(v.sisa_tersedia || sisaBayar);
                                var potongan = Number(v.nominal_potongan || 0);
                                var isLocked = sisaTersedia <= 0;
                                var potonganInfo = potongan > 0 ? ('Rp '+new Intl.NumberFormat('id-ID').format(potongan)) : '-';
                                if (v.potongan_keterangan) {
                                    potonganInfo += '<br><small class="text-muted">'+v.potongan_keterangan+'</small>';
                                }
                                var inputId = 'payAmount_' + v.id_tagihan;
                                table += '<tr>';
                                table += '<td>'+v.nama_pembayaran+'</td>';
                                table += '<td>'+v.bulan+' '+v.tahun+'</td>';
                                table += '<td>Rp '+new Intl.NumberFormat('id-ID').format(nominalFinal)+'</td>';
                                table += '<td>Rp '+new Intl.NumberFormat('id-ID').format(totalTerbayar)+'</td>';
                                table += '<td><b>Rp '+new Intl.NumberFormat('id-ID').format(sisaBayar)+'</b></td>';
                                table += '<td>'+potonganInfo+'</td>';
                                table += '<td>';
                                table += '<div class="input-group input-group-sm" style="min-width: 220px;">';
                                table += '<input type="number" min="1" max="'+Math.max(sisaTersedia, 0)+'" step="1000" class="form-control" id="'+inputId+'" value="'+Math.max(Math.floor(sisaTersedia), 0)+'" '+(isLocked ? 'disabled' : '')+'>';
                                table += '<div class="input-group-append">';
                                table += '<button class="btn btn-success" onclick="payTunai('+v.id_tagihan+')" '+(isLocked ? 'disabled' : '')+'><i class="fa fa-money-bill"></i> Bayar</button>';
                                table += '<button class="btn btn-outline-primary" onclick="openPotongan('+v.id_tagihan+')"><i class="fa fa-percent"></i></button>';
                                table += '</div>';
                                table += '</div>';
                                if (isLocked) {
                                    table += '<small class="text-warning">Menunggu verifikasi pembayaran sebelumnya.</small>';
                                } else {
                                    table += '<small class="text-muted">Sisa tersedia: Rp '+new Intl.NumberFormat('id-ID').format(sisaTersedia)+'</small>';
                                }
                                table += '</td>';
                                table += '</tr>';
                            });
                            table += '</tbody></table>';
                            $('#billContainer').html(table);
                        } else {
                            $('#billContainer').html('<div class="alert alert-success">Tidak ada tagihan tertunggak.</div>');
                        }
                    }
                });
            } else {
                $('#billContainer').html('');
            }
        });
    });

    function payTunai(id) {
        var amountEl = document.getElementById('payAmount_' + id);
        if (!amountEl || amountEl.disabled) {
            Swal.fire('Info', 'Tagihan ini masih menunggu verifikasi pembayaran sebelumnya.', 'info');
            return;
        }
        var jumlahBayar = amountEl ? parseFloat(amountEl.value || '0') : 0;
        if (!jumlahBayar || jumlahBayar <= 0) {
            Swal.fire('Gagal', 'Nominal bayar harus lebih besar dari 0', 'error');
            return;
        }
        Swal.fire({
            title: 'Konfirmasi Pembayaran',
            text: "Pastikan uang tunai sudah diterima dan nominal sudah benar.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Bayar',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed || result.value) {
                $.ajax({
                    url: "<?= base_url('pembayaran/payTunai') ?>",
                    type: "POST",
                    data: {id_tagihan: id, jumlah_bayar: jumlahBayar},
                    dataType: 'json',
                    success: function(response) {
                        if(response.status) {
                            Swal.fire('Sukses', response.message, 'success');
                            $('#selectSiswa').trigger('change'); // Reload bills
                        } else {
                            Swal.fire('Gagal', response.message, 'error');
                        }
                    }
                });
            }
        });
    }

    function openPotongan(idTagihan) {
        $.ajax({
            url: "<?= base_url('pembayaran/getTagihanDetail/') ?>" + idTagihan,
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (!response.status) {
                    Swal.fire('Gagal', response.message || 'Tidak bisa memuat detail tagihan', 'error');
                    return;
                }
                var t = response.data;
                var fmt = new Intl.NumberFormat('id-ID');
                var nominalDasar = Number(t.nominal_dasar || t.nominal || 0);
                var nominalPotongan = Number(t.nominal_potongan || 0);
                var nominalFinal = Number(t.nominal_final || t.nominal || 0);
                var totalTerbayar = Number(t.approved_total || t.total_terbayar || 0);
                var sisaBayar = Number(t.sisa_bayar || Math.max(nominalFinal - totalTerbayar, 0));
                var sisaTersedia = Number(t.sisa_tersedia || sisaBayar);

                $('#potongan_id_tagihan').val(t.id_tagihan);
                $('#potongan_nama').text(t.nama_pembayaran + ' - ' + (t.bulan || '') + ' ' + (t.tahun || ''));
                $('#potongan_nominal_dasar').text('Rp ' + fmt.format(nominalDasar));
                $('#potongan_nominal_final').text('Rp ' + fmt.format(nominalFinal));
                $('#potongan_total_terbayar').text('Rp ' + fmt.format(totalTerbayar));
                $('#potongan_sisa_tersedia').text('Rp ' + fmt.format(sisaTersedia));

                var $input = $('#potongan_nominal');
                $input.attr('max', Math.max(nominalDasar, 0));
                $input.val(Math.max(Math.floor(nominalPotongan), 0));
                $('#potongan_keterangan').val(t.potongan_keterangan || '');

                $('#modalPotongan').modal('show');
            },
            error: function() {
                Swal.fire('Gagal', 'Terjadi kesalahan saat mengambil detail tagihan', 'error');
            }
        });
    }

    $('#formPotongan').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: "<?= base_url('pembayaran/setPotongan') ?>",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function(response) {
                if (response.status) {
                    $('#modalPotongan').modal('hide');
                    Swal.fire('Sukses', response.message, 'success');
                    $('#selectSiswa').trigger('change');
                } else {
                    Swal.fire('Gagal', response.message || 'Gagal memperbarui potongan', 'error');
                }
            },
            error: function() {
                Swal.fire('Gagal', 'Terjadi kesalahan saat menyimpan potongan', 'error');
            }
        });
    });

    function openPreview(id, imgUrl) {
        currentPreviewId = id;
        $('#previewImage').attr('src', imgUrl);
        $('#modalPreview').modal('show');
    }

    function confirmVerify(id, action) {
        var isReject = action == 'reject';
        var title = isReject ? 'Tolak Pembayaran?' : 'Terima Pembayaran?';
        var text = isReject ? "Silahkan masukkan alasan penolakan:" : "Status pembayaran akan diperbarui menjadi diterima.";
        
        if (isReject) {
            Swal.fire({
                title: title,
                text: text,
                input: 'textarea',
                inputPlaceholder: 'Alasan penolakan...',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Tolak',
                cancelButtonText: 'Batal',
                inputValidator: (value) => {
                    if (!value) {
                        return 'Alasan penolakan harus diisi!'
                    }
                }
            }).then((result) => {
                if (result.isConfirmed || result.value) {
                    processVerify(id, action, result.value);
                }
            });
        } else {
            Swal.fire({
                title: title,
                text: text,
                icon: 'success',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed || result.value) {
                    processVerify(id, action, null);
                }
            });
        }
    }

    function processVerify(id, action, note, onSuccessCallback) {
        var $row = $('tr[data-id="' + id + '"]');
        var $rowAcceptBtns = $row.find('button.btn-success');
        var $rowRejectBtns = $row.find('button.btn-danger');

        var $modalAccept = $('#previewAcceptBtn');
        var $modalReject = $('#previewRejectToggleBtn');

        // Save original button html/text so we can restore
        if ($modalAccept.length && !$modalAccept.data('orig-html')) {
            $modalAccept.data('orig-html', $modalAccept.html());
        }
        if ($modalReject.length && !$modalReject.data('orig-html')) {
            $modalReject.data('orig-html', $modalReject.html());
        }
        
        // Disable UI: both row buttons and modal buttons
        if ($rowAcceptBtns.length) $rowAcceptBtns.prop('disabled', true).addClass('disabled');
        if ($rowRejectBtns.length) $rowRejectBtns.prop('disabled', true).addClass('disabled');

        if ($modalAccept.length) {
            $modalAccept.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memproses...');
        }
        if ($modalReject.length) {
            $modalReject.prop('disabled', true);
        }

        $.ajax({
            url: "<?= base_url('pembayaran/verify') ?>",
            type: "POST",
            data: {id_pembayaran: id, action: action, keterangan: note},
            dataType: 'json',
            success: function(response) {
                if(response.status) {
                    // Update UI optimistically
                    var $row = $('tr[data-id="' + id + '"]');
                    if ($row.length) {
                        $row.fadeOut(300, function() { 
                            $(this).remove(); 
                            // Update count
                            var $cnt = $('#pendingCount');
                            if($cnt.length) {
                                var c = parseInt($cnt.text()) - 1;
                                $cnt.text(c > 0 ? c : 0);
                            }
                        });
                    }
                    
                    Swal.fire({
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 1500,
                        toast: true
                    });
                    
                    if (typeof onSuccessCallback === 'function') onSuccessCallback();
                } else {
                    Swal.fire('Gagal', response.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem', 'error');
            },
            complete: function() {
                // Re-enable UI and restore original texts
                if ($rowAcceptBtns.length) $rowAcceptBtns.prop('disabled', false).removeClass('disabled');
                if ($rowRejectBtns.length) $rowRejectBtns.prop('disabled', false).removeClass('disabled');

                if ($modalAccept.length) {
                    var orig = $modalAccept.data('orig-html') || 'Terima';
                    $modalAccept.prop('disabled', false).html(orig);
                }
                if ($modalReject.length) {
                    var origR = $modalReject.data('orig-html') || 'Tolak';
                    $modalReject.prop('disabled', false).html(origR);
                }
            }
        });
    }
</script>

<!-- Preview & Quick Action Modal -->
<div class="modal fade" id="modalPreview" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Preview Bukti Pembayaran</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <div style="max-height:60vh; overflow:auto;">
            <img id="previewImage" src="" alt="Bukti pembayaran" class="img-fluid" style="max-width:100%; border-radius:4px;">
        </div>
        <div id="previewNoteContainer" class="mt-3" style="display:none;">
            <label>Alasan penolakan</label>
            <textarea id="previewRejectNote" class="form-control" rows="2" placeholder="Masukkan alasan penolakan jika menolak..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button id="previewAcceptBtn" type="button" class="btn btn-success">Terima</button>
        <button id="previewRejectToggleBtn" type="button" class="btn btn-danger">Tolak</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Potongan Tagihan -->
<div class="modal fade" id="modalPotongan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Atur Potongan / Beasiswa</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open('pembayaran/setPotongan', ['id' => 'formPotongan']) ?>
            <div class="modal-body">
                <input type="hidden" name="id_tagihan" id="potongan_id_tagihan">
                <p class="mb-2">Tagihan: <b id="potongan_nama">-</b></p>
                <div class="mb-2 small text-muted">
                    <div>Nominal dasar: <span id="potongan_nominal_dasar">Rp 0</span></div>
                    <div>Nominal tagihan saat ini: <span id="potongan_nominal_final">Rp 0</span></div>
                    <div>Total terbayar: <span id="potongan_total_terbayar">Rp 0</span></div>
                    <div>Sisa tersedia: <span id="potongan_sisa_tersedia">Rp 0</span></div>
                </div>
                <div class="form-group">
                    <label>Nominal Potongan</label>
                    <input type="number" min="0" step="1000" class="form-control" name="nominal_potongan" id="potongan_nominal" required>
                    <small class="text-muted">Isi 0 jika tidak ada potongan.</small>
                </div>
                <div class="form-group">
                    <label>Keterangan (opsional)</label>
                    <textarea class="form-control" name="keterangan" id="potongan_keterangan" rows="2" placeholder="Contoh: Beasiswa 50%"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Simpan Potongan</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
