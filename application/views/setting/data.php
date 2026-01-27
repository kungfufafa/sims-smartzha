<?php
$satuan = ["1" => ["SD", "MI"], "2" => ["SMP", "MTS"], "3" => ["SMA", "MA", "SMK"]];
$login_mode = isset($setting->login_mode) ? (string) $setting->login_mode : '0';
?>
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
            <div class="card my-shadow">
                <div class="card-header">
                    <div class="card-title">
                        <h6>Setting</h6>
                    </div>
                    <div class="card-tools">
                        <button class="btn btn-primary btn-sm" onclick="submitSetting()">
                            <i class="fa fa-plus mr-1"></i>Simpan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?= form_open('', array('id' => 'savesetting')) ?>
                    <ul class="nav nav-tabs" id="setting-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-school-link" data-toggle="tab" href="#tab-school"
                               role="tab" aria-controls="tab-school" aria-selected="true">Informasi Sekolah</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-app-link" data-toggle="tab" href="#tab-app"
                               role="tab" aria-controls="tab-app" aria-selected="false">Informasi Aplikasi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-asset-link" data-toggle="tab" href="#tab-asset"
                               role="tab" aria-controls="tab-asset" aria-selected="false">Aset</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-payment-link" data-toggle="tab" href="#tab-payment"
                               role="tab" aria-controls="tab-payment" aria-selected="false">Pembayaran</a>
                        </li>
                    </ul>
                    <div class="tab-content pt-3" id="setting-tabs-content">
                        <div class="tab-pane fade show active" id="tab-school" role="tabpanel" aria-labelledby="tab-school-link">
                            <div class="row">
                                <div class="col-md-6 col-lg-8 mb-3">
                                    <label>Nama Sekolah *</label>
                                    <input type="text" name="nama_sekolah" class="form-control required"
                                           value="<?= $setting->sekolah ?>" required>
                                </div>
                                <div class="col-md-3 col-lg-2 mb-3">
                                    <label>NPSN</label>
                                    <input type="number" name="npsn" class="form-control" value="<?= $setting->npsn ?>">
                                </div>
                                <div class="col-md-3 col-lg-2 mb-3">
                                    <label>NSS/NSM</label>
                                    <input type="number" name="nss" class="form-control" value="<?= $setting->nss ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Jenjang *</label>
                                    <select id="jenjang" class="form-control required" data-placeholder="Pilih Jenjang"
                                            name="jenjang" required>
                                        <option value="" disabled>Pilih Jenjang</option>
                                        <?php
                                        $jenjang = ["SD/MI", "SMP/MTS", "SMA/MA/SMK"];
                                        for ($i = 0; $i < 3; $i++) {
                                            $arrJenjang[$i + 1] = $jenjang[$i];
                                        }
                                        foreach ($arrJenjang as $key => $val) :
                                            $selected = $setting->jenjang == $key ? 'selected' : '';
                                            ?>
                                            <option value="<?= $key ?>" <?= $selected ?>><?= $val ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Satuan Pend. *</label>
                                    <select id="satuan-pend" class="form-control required" data-placeholder="Satuan Pendidikan"
                                            name="satuan_pendidikan" required>
                                        <option value="0" disabled>Satuan Pendidikan</option>
                                        <?php
                                        $satuan_selected = $satuan[$setting->jenjang];
                                        for ($i = 0; $i < count($satuan_selected); $i++) {
                                            $arrSatuan[$i + 1] = $satuan_selected[$i];
                                        }
                                        foreach ($arrSatuan as $keys => $vals) :
                                            $selecteds = $setting->satuan_pendidikan == $keys ? 'selected' : '';
                                            ?>
                                            <option value="<?= $keys ?>" <?= $selecteds ?>><?= $vals ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Kepala Sekolah *</label>
                                    <input type="text" name="kepsek" class="form-control required"
                                           value="<?= $setting->kepsek ?>" required>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label>NIP</label>
                                    <input type="number" name="nip" class="form-control" value="<?= $setting->nip ?>">
                                </div>
                                <div class="col-12 mb-3">
                                    <label>Alamat *</label>
                                    <textarea class="form-control required" name="alamat" rows="4"
                                              required><?= $setting->alamat ?></textarea>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Desa/Kelurahan *</label>
                                    <input type="text" name="desa" class="form-control required"
                                           value="<?= $setting->desa ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Kecamatan *</label>
                                    <input type="text" name="kec" class="form-control required"
                                           value="<?= $setting->kecamatan ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Kabupaten/Kota *</label>
                                    <input type="text" name="kota" class="form-control required"
                                           value="<?= $setting->kota ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Provinsi *</label>
                                    <input type="text" name="provinsi" class="form-control required"
                                           value="<?= $setting->provinsi ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Kode Pos</label>
                                    <input type="number" name="kode_pos" class="form-control" value="<?= $setting->kode_pos ?>">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Nomor Telepon</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">+62</span>
                                        </div>
                                        <input type="number" name="tlp" class="form-control" value="<?= $setting->telp ?>">
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Email</label>
                                    <input type="text" name="email" class="form-control" value="<?= $setting->email ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Website</label>
                                    <input type="text" name="web" class="form-control" value="<?= $setting->web ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Faksimili</label>
                                    <input type="text" name="fax" class="form-control" value="<?= $setting->fax ?>">
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab-app" role="tabpanel" aria-labelledby="tab-app-link">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Nama Aplikasi *</label>
                                    <input type="text" name="nama_aplikasi" class="form-control required"
                                           value="<?= $setting->nama_aplikasi ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Mode Login *</label>
                                    <select name="login_mode" class="form-control required">
                                        <option value="0" <?= $login_mode === '0' ? 'selected' : '' ?>>Login Elearning & CBT</option>
                                        <option value="1" <?= $login_mode === '1' ? 'selected' : '' ?>>Login CBT</option>
                                        <option value="2" <?= $login_mode === '2' ? 'selected' : '' ?>>User memilih mode login</option>
                                    </select>
                                    <small class="form-text text-muted">Pilih mode login global atau biarkan user memilih.</small>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab-asset" role="tabpanel" aria-labelledby="tab-asset-link">
                            <div class="row">
                                <div class="col-md-6 col-lg-3 mb-4">
                                    <div class="form-group pb-2 mb-0">
                                        <label for="tanda-tangan">Tandatangan</label>
                                        <input type="file" id="tanda-tangan" name="logo" class="dropify"
                                               data-max-file-size-preview="2M" data-allowed-file-extensions="jpg jpeg png"
                                               data-default-file="<?= base_url() . $setting->tanda_tangan ?>"/>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3 mb-4">
                                    <div class="form-group pb-2 mb-0">
                                        <label for="logo-kiri">Logo Kiri / Logo Aplikasi</label>
                                        <input type="file" id="logo-kiri" name="logo" class="dropify"
                                               data-max-file-size-preview="2M"
                                               data-allowed-file-extensions="jpg jpeg png"
                                               data-default-file="<?= base_url() . $setting->logo_kiri ?>"/>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3 mb-4">
                                    <div class="form-group pb-2 mb-0">
                                        <label for="logo-kanan">Logo Kanan</label>
                                        <input type="file" id="logo-kanan" name="logo" class="dropify"
                                               data-max-file-size-preview="2M"
                                               data-allowed-file-extensions="jpg jpeg png"
                                               data-default-file="<?= base_url() . $setting->logo_kanan ?>"/>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3 mb-4">
                                    <div class="form-group pb-2 mb-0">
                                        <label for="auth-bg-1">Background Login</label>
                                        <input type="file" id="auth-bg-1" name="logo" class="dropify"
                                               data-max-file-size-preview="2M"
                                               data-allowed-file-extensions="jpg jpeg png"
                                               data-default-file="<?= isset($setting->auth_bg_1) ? base_url() . $setting->auth_bg_1 : '' ?>"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab-payment" role="tabpanel" aria-labelledby="tab-payment-link">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Nama Bank</label>
                                    <input type="text" name="bank_nama" class="form-control" value="<?= isset($setting->bank_nama) ? $setting->bank_nama : '' ?>" placeholder="Contoh: BCA">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Nomor Rekening</label>
                                    <input type="text" name="bank_rekening" class="form-control" value="<?= isset($setting->bank_rekening) ? $setting->bank_rekening : '' ?>" placeholder="Contoh: 1234567890">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Atas Nama Rekening</label>
                                    <input type="text" name="bank_atas_nama" class="form-control" value="<?= isset($setting->bank_atas_nama) ? $setting->bank_atas_nama : '' ?>" placeholder="Contoh: Sekolah Kita">
                                </div>
                                <div class="col-md-6 col-lg-3 mb-4">
                                    <div class="form-group pb-2 mb-0">
                                        <label for="qris-image">QRIS Image</label>
                                        <input type="file" id="qris-image" name="logo" class="dropify"
                                               data-max-file-size-preview="2M"
                                               data-allowed-file-extensions="jpg jpeg png"
                                               data-default-file="<?= isset($setting->qris_image) && $setting->qris_image != '' ? base_url() . $setting->qris_image : '' ?>"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    var logoKanan = '<?=base_url() . $setting->logo_kanan?>';
    var logoKiri = '<?=base_url() . $setting->logo_kiri?>';
    var tandatangan = '<?=base_url() . $setting->tanda_tangan?>';
    var authBg1 = '<?= isset($setting->auth_bg_1) ? base_url() . $setting->auth_bg_1 : '' ?>';
    var qrisImage = '<?= isset($setting->qris_image) && $setting->qris_image != '' ? base_url() . $setting->qris_image : '' ?>';
    var csrfName = '<?= $this->security->get_csrf_token_name() ?>';
    var csrfHash = '<?= $this->security->get_csrf_hash() ?>';
    var satuanPend = JSON.parse(JSON.stringify(<?= json_encode($satuan)?>));

    function submitSetting() {
        $('#savesetting').submit();
    }

    $(document).ready(function () {
        ajaxcsrf();

        var drEvent = $('.dropify').dropify({
            messages: {
                'default': 'Seret logo kesini atau klik',
                'replace': 'Seret atau klik<br>untuk mengganti logo',
                'remove': 'Hapus',
                'error': 'Ooops, ada kesalahan!!.'
            },
            error: {
                'fileSize': 'The file size is too big ({{ value }} max).',
                'minWidth': 'The image width is too small ({{ value }}}px min).',
                'maxWidth': 'The image width is too big ({{ value }}}px max).',
                'minHeight': 'The image height is too small ({{ value }}}px min).',
                'maxHeight': 'The image height is too big ({{ value }}px max).',
                'imageFormat': 'The image format is not allowed ({{ value }} only).'
            }
        });


        drEvent.on('dropify.beforeClear', function (event, element) {
            //return confirm("Hapus logo \"" + element.file.name + "\" ?");
        });

        drEvent.on('dropify.afterClear', function (event, element) {
            deleteImage($(event.currentTarget).data('default-file'));
            if (element.element.id === 'logo-kanan') {
                logoKanan = '';
                $('#prev-logo-kanan').attr('src', '');
            } else if (element.element.id === 'logo-kiri') {
                logoKiri = '';
                $('#prev-logo-kiri').attr('src', '');
            } else if (element.element.id === 'tanda-tangan') {
                tandatangan = '';
                $('#prev-tandatangan').css(
                    {'background': 'url() no-repeat center'},
                    {'font-family': 'Times New Roman'},
                    {'font-size': '10pt'},
                    {'background-size': '100px 60px'}
                );
            } else if (element.element.id === 'auth-bg-1') {
                authBg1 = '';
            } else if (element.element.id === 'qris-image') {
                qrisImage = '';
            }
        });

        drEvent.on('dropify.errors', function (event, element) {
            console.log('Has Errors');
            $.toast({
                heading: "Error",
                text: "file rusak",
                icon: 'warning',
                showHideTransition: 'fade',
                allowToastClose: true,
                hideAfter: 5000,
                position: 'top-right'
            });
        });

        $('#jenjang').change(function () {
            var htmlOptions = '<option value="0" disabled="">Satuan Pendidikan</option>\n';
            var satSelected = satuanPend[$(this).val()];
            for (let i = 0; i < satSelected.length; i++) {
                htmlOptions += '<option value="' + (i + 1) + '">' + satSelected[i] + '</option>';
            }
            $('#satuan-pend').html(htmlOptions);
        });

        $('#savesetting').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var hasInput = true;
            $('.required').each(function () {
                if ($(this).val() === "") {
                    hasInput = false;
                    return false;
                }
            });

            console.log(hasInput);

            if (!hasInput) {
                Swal.fire({
                    title: "ERROR",
                    text: "Isi semua pilihan yang bertanda bintang (*)",
                    icon: "error"
                });
            } else {
                swal.fire({
                    text: "Silahkan tunggu....",
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    onOpen: () => {
                        swal.showLoading();
                    }
                });
                $.ajax({
                    url: base_url + 'sekolah/savesetting',
                    type: 'POST',
                    data: $(this).serialize() + '&logo_kanan=' + logoKanan + '&logo_kiri=' + logoKiri + '&tanda_tangan=' + tandatangan +
                        '&auth_bg_1=' + authBg1 + '&qris_image=' + qrisImage,
                    success: function (response) {
                        console.log(response);
                        swal.fire({
                            title: "Sukses",
                            html: "Berhasil menyimpan pengaturan",
                            icon: "success",
                            showCancelButton: false,
                            confirmButtonColor: "#3085d6",
                        }).then(result => {
                            if (result.value) {
                                window.location.href = base_url + 'sekolah';
                            }
                        });
                    },
                    error: function (xhr, error, status) {
                        console.log(xhr.responseText);
                        const err = JSON.parse(xhr.responseText)
                        swal.fire({
                            title: "Error",
                            text: err.Message,
                            icon: "error"
                        });
                    }
                });
            }
        });

        $("#logo-kanan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#prev-logo-kanan').attr('src', e.target.result);
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData();
                form.append('logo', input.files[0]);
                uploadAttach(base_url + 'sekolah/uploadfile/logo_kanan', form);
            }
        });

        $("#logo-kiri").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#prev-logo-kiri').attr('src', e.target.result);
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData();
                form.append('logo', input.files[0]);
                uploadAttach(base_url + 'sekolah/uploadfile/logo_kiri', form);
            }
        });

        $("#tanda-tangan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    //style="font-family: 'Times New Roman'; font-size: 10pt; background: url('<?=base_url('assets/img/user.jpg')?>') no-repeat center; background-size: 100px 60px
                    $('#prev-tandatangan').css({'background': 'url(' + e.target.result + ') no-repeat center'}, {'font-family': 'Times New Roman'}, {'font-size': '10pt'}, {'background-size': '100px 60px'});
                    //$('#prev-tandatangan').attr('src', e.target.result);
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData();
                form.append('logo', input.files[0]);
                uploadAttach(base_url + 'sekolah/uploadfile/tandatangan', form);
            }
        });

        $("#auth-bg-1").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var form = new FormData();
                form.append('logo', input.files[0]);
                uploadAttach(base_url + 'sekolah/uploadfile/auth_bg_1', form);
            }
        });

        $("#qris-image").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var form = new FormData();
                form.append('logo', input.files[0]);
                uploadAttach(base_url + 'sekolah/uploadfile/qris_image', form);
            }
        });

        function uploadAttach(action, data) {
            if (csrfName && csrfHash) {
                data.append(csrfName, csrfHash);
            }
            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: action,
                data: data,
                processData: false,
                contentType: false,
                cache: false,
                timeout: 600000,
                success: function (data) {
                    if (data.src.includes('auth_bg_1')) {
                        authBg1 = data.src;
                    } else if (data.src.includes('kanan')) {
                        logoKanan = data.src;
                        //console.log('kanan', data.src);
                    } else if (data.src.includes('kiri')) {
                        logoKiri = data.src;
                        //console.log('kiri', data.src);
                    } else if (data.src.includes('tanda')) {
                        tandatangan = data.src;
                        //console.log('tandatangan', data.src);
                    } else if (data.src.includes('qris')) {
                        qrisImage = data.src;
                    }
                },
                error: function (e) {
                    console.log("error", e.responseText);
                    $.toast({
                        heading: "ERROR!!",
                        text: "file tidak terbaca",
                        icon: 'error',
                        showHideTransition: 'fade',
                        allowToastClose: true,
                        hideAfter: 5000,
                        position: 'top-right'
                    });
                }
            });
        }

        function deleteImage(src) {
            console.log(src);
            $.ajax({
                data: {src: src},
                type: "POST",
                url: base_url + "sekolah/deletefile",
                cache: false,
                success: function (response) {
                    console.log(response);
                }
            });
        }
    });
</script>
