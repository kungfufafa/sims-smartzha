<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
         <div class="container-fluid">
             <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Data Pembayaran</h1>
                </div>
                 <div class="col-sm-6">
                     <a href="<?= base_url('orangtua') ?>" class="btn btn-sm btn-default float-right">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
             <!-- Tagihan List -->
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h5 class="card-title">Tagihan Belum Lunas</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Jenis</th>
                                <th>Periode</th>
                                <th>Tagihan</th>
                                <th>Terbayar</th>
                                <th>Sisa</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $has_unpaid = false;
                            foreach($tagihan as $t): 
                                $nominal_final = isset($t->nominal_final) ? (float) $t->nominal_final : (float) $t->nominal;
                                $total_terbayar = isset($t->total_terbayar) ? (float) $t->total_terbayar : 0.0;
                                $sisa_bayar = isset($t->sisa_bayar) ? (float) $t->sisa_bayar : max($nominal_final - $total_terbayar, 0);
                                $sisa_tersedia = isset($t->sisa_tersedia) ? (float) $t->sisa_tersedia : $sisa_bayar;
                                $potongan = isset($t->nominal_potongan) ? (float) $t->nominal_potongan : 0.0;
                                if($sisa_bayar > 0): $has_unpaid = true;
                            ?>
                            <tr>
                                <td><?= $t->nama_pembayaran ?></td>
                                <td><?= $t->bulan ?> <?= $t->tahun ?></td>
                                <td>
                                    Rp <?= number_format($nominal_final) ?>
                                    <?php if ($potongan > 0): ?>
                                        <br><small class="text-muted">Potongan: Rp <?= number_format($potongan) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>Rp <?= number_format($total_terbayar) ?></td>
                                <td>
                                    <b>Rp <?= number_format($sisa_bayar) ?></b>
                                    <?php if ($sisa_tersedia <= 0): ?>
                                        <br><small class="text-warning">Menunggu verifikasi pembayaran sebelumnya</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button
                                        class="btn btn-sm btn-success"
                                        onclick="bayar(<?= (int) $t->id_tagihan ?>, <?= json_encode($t->nama_pembayaran) ?>)"
                                        <?= $sisa_tersedia <= 0 ? 'disabled' : '' ?>
                                    >
                                        <i class="fa fa-upload"></i> Bayar
                                    </button>
                                </td>
                            </tr>
                            <?php endif; endforeach; ?>
                            <?php if(!$has_unpaid): ?>
                                <tr><td colspan="6" class="text-center text-success">Tidak ada tagihan tertunggak. Terima kasih!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- History -->
            <div class="card collapsed-card">
                <div class="card-header">
                    <h5 class="card-title">Riwayat Pembayaran</h5>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-bordered table-striped text-sm">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Nominal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pembayaran as $p): ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($p->tanggal_bayar)) ?></td>
                                <td><?= $p->nama_pembayaran ?> (<?= $p->bulan_tagihan ?>)</td>
                                <td>Rp <?= number_format($p->jumlah_bayar) ?></td>
                                <td>
                                    <?php if($p->status == 1): ?>
                                        <span class="badge badge-success">Terverifikasi</span>
                                    <?php elseif($p->status == 2): ?>
                                        <span class="badge badge-danger">Ditolak</span>
                                        <?php if(!empty($p->keterangan_verify)): ?>
                                            <div class="mt-1 small text-danger">
                                                <b>Alasan:</b> <?= $p->keterangan_verify ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Menunggu Verifikasi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Upload -->
<div class="modal fade" id="modalUpload" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Bukti Pembayaran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?= form_open_multipart('orangtua/upload_bukti', array('id' => 'formUpload')) ?>
            <input type="hidden" name="id_tagihan" id="upload_id_tagihan">
            <div class="modal-body">
                <p>Pembayaran untuk: <b id="lbl_pembayaran"></b></p>

                <div class="mb-3 small text-muted">
                    <div>Nominal dasar: <span id="detail_nominal_dasar">Rp 0</span></div>
                    <div>Potongan: <span id="detail_nominal_potongan">Rp 0</span></div>
                    <div>Nominal tagihan: <span id="detail_nominal_final">Rp 0</span></div>
                    <div>Total terbayar: <span id="detail_total_terbayar">Rp 0</span></div>
                    <div>Sisa tersedia: <span id="detail_sisa_tersedia">Rp 0</span></div>
                </div>

                <div class="form-group">
                    <label>Nominal Bayar</label>
                    <input type="number" min="1" step="1000" class="form-control" name="jumlah_bayar" id="upload_jumlah_bayar" required>
                    <small class="text-muted">Anda bisa bayar cicilan sesuai sisa tersedia.</small>
                </div>
                
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <div class="custom-control custom-radio">
                        <input class="custom-control-input" type="radio" id="methodTransfer" name="metode_pembayaran" value="transfer" checked>
                        <label for="methodTransfer" class="custom-control-label">Transfer Bank</label>
                    </div>
                    <div class="custom-control custom-radio">
                        <input class="custom-control-input" type="radio" id="methodQris" name="metode_pembayaran" value="qris">
                        <label for="methodQris" class="custom-control-label">QRIS</label>
                    </div>
                </div>

                <div id="infoTransfer" class="alert alert-info">
                    <h6>Silahkan transfer ke:</h6>
                    <p>
                        <b>Bank:</b> <?= isset($setting->bank_nama) ? $setting->bank_nama : '-' ?><br>
                        <b>No. Rek:</b> <?= isset($setting->bank_rekening) ? $setting->bank_rekening : '-' ?><br>
                        <b>A.N:</b> <?= isset($setting->bank_atas_nama) ? $setting->bank_atas_nama : '-' ?>
                    </p>
                </div>

                <div id="infoQris" class="alert alert-info" style="display:none; text-align:center;">
                    <h6>Scan QRIS berikut:</h6>
                    <?php if(isset($setting->qris_image) && !empty($setting->qris_image)): ?>
                        <img src="<?= base_url($setting->qris_image) ?>" style="max-width: 200px; height: auto;">
                    <?php else: ?>
                        <p>QRIS belum diatur.</p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Pilih File Bukti (JPG/PNG/PDF)</label>
                    <input type="file" name="bukti_bayar" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
    $('input[name="metode_pembayaran"]').change(function() {
        if (this.value === 'qris') {
            $('#infoTransfer').hide();
            $('#infoQris').show();
        } else {
            $('#infoTransfer').show();
            $('#infoQris').hide();
        }
    });

    function bayar(id, nama) {
        $.ajax({
            url: "<?= base_url('orangtua/getTagihanDetail/') ?>" + id,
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
                var sisaTersedia = Number(t.sisa_tersedia || Math.max(nominalFinal - totalTerbayar, 0));
                if (sisaTersedia <= 0) {
                    Swal.fire('Info', 'Masih menunggu verifikasi pembayaran sebelumnya untuk tagihan ini.', 'info');
                    return;
                }

                var periode = (t.bulan ? (t.bulan + ' ') : '') + (t.tahun || '');
                $('#upload_id_tagihan').val(id);
                $('#lbl_pembayaran').text(nama + (periode ? (' - ' + periode) : ''));

                $('#detail_nominal_dasar').text('Rp ' + fmt.format(nominalDasar));
                $('#detail_nominal_potongan').text('Rp ' + fmt.format(nominalPotongan));
                $('#detail_nominal_final').text('Rp ' + fmt.format(nominalFinal));
                $('#detail_total_terbayar').text('Rp ' + fmt.format(totalTerbayar));
                $('#detail_sisa_tersedia').text('Rp ' + fmt.format(sisaTersedia));

                var $amount = $('#upload_jumlah_bayar');
                $amount.attr('max', Math.max(sisaTersedia, 0));
                $amount.val(Math.max(Math.floor(sisaTersedia), 0));

                $('#modalUpload').modal('show');
            },
            error: function() {
                Swal.fire('Gagal', 'Terjadi kesalahan saat mengambil detail tagihan', 'error');
            }
        });
    }
    
    $('#formUpload').submit(function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            success: function (data) {
                if(data.status) {
                    Swal.fire('Sukses', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            },
            cache: false,
            contentType: false,
            processData: false
        });
    });
</script>
