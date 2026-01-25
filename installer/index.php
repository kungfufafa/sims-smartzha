<?php
// Build a safe base URL from the incoming host, keeping port/IPv6 when present.
$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$raw_host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$host = 'localhost';
$port = '';
$host_from_header = false;

$parsed = parse_url($scheme . '://' . $raw_host);
if ($parsed !== false && isset($parsed['host'])) {
    $candidate_host = $parsed['host'];
    $candidate_port = $parsed['port'] ?? null;
    $is_ip = filter_var($candidate_host, FILTER_VALIDATE_IP);
    $is_domain = filter_var($candidate_host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || $candidate_host === 'localhost';

    if ($is_ip || $is_domain) {
        $host = strtolower($candidate_host);
        $host_from_header = true;
        if ($candidate_port) {
            $port = ':' . (int) $candidate_port;
        }
    }
}

if (!$host_from_header) {
    $fallback = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $is_fallback_ip = filter_var($fallback, FILTER_VALIDATE_IP);
    $is_fallback_domain = filter_var($fallback, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || $fallback === 'localhost';
    if ($is_fallback_ip || $is_fallback_domain) {
        $host = strtolower($fallback);
    }
}

if (strpos($host, ':') !== false && $host[0] !== '[') {
    $host = '[' . $host . ']';
}

$base_path = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
$base_url = $scheme . '://' . $host . $port . $base_path;
$base_url = str_replace('installer/', '', $base_url);
$installer_url = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

?>

<html lang="en">
<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SMARTZHA Installer</title>

    <link rel="shortcut icon" href="<?= $base_url ?>assets/img/favicon.png" type="image/x-icon">
    <link rel="stylesheet" href="<?= $base_url ?>assets/app/css/multi-step.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/app/css/multi-step-theme.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/app/css/animate.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/app/css/install.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="<?= $base_url ?>assets/adminlte/dist/css/adminlte.min.css">

    <style>
        body,
        body input,
        body select,
        body textarea,
        body button,
        body label {
            font-family: var(--font-family-sans-serif, "Poppins", "Calibri", "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif);
        }
        body {
            background-color: #f2f2f2;
        }
        .installer-instructions,
        .installer-instructions pre,
        .installer-instructions code {
            font-size: 1rem;
            line-height: 1.5;
        }
    </style>

    <script src="<?= $base_url ?>assets/plugins/jquery/jquery.min.js"></script>

    
<body id="page-top">
<section class="d-flex align-items-center">
    <div class="container py-4">
        <div class="row align-items-stretch">
            <div class="col-lg-6 d-lg-flex flex-lg-column align-items-stretch pt-5 aos-init aos-animate" data-aos="fade-up">
                <div class="card h-100" style="background-color: rgba(255,255,255,.7);">
                    <div class="card-body installer-instructions">
                        <i><b>A. Update Aplikasi</b></i>
                        <ul>
                            <li>
                                Isi kolom di atas, sesuaikan dengan pengaturan localhost/mySql dan nama database yang sudah ada,
                                lalu klik [INSTALL / UPDATE].
                            </li>
                        </ul>
                        <br>
                        <i><b>B. Install Otomatis</b></i>
                        <ul>
                            <li>
                                Isi kolom di atas, sesuaikan dengan pengaturan localhost/mySql, isi nama database, lalu klik
                                [INSTALL / UPDATE
                            </li>
                            <li>
                                Lanjutkan proses instalasi di halaman selanjutnya
                            </li>
                        </ul>
                        <br>
                        <i><b>C. Install Manual</b></i>
                        <br>Jika ingin menginstall manual, lakukan langkah dibawah ini:
                        <ol>
                            <li>
                                Buat database baru di <b>phpmyadmin</b>
                            </li>
                            <li>
                                IMPORT file database di dalam folder /assets/app/db/master.sql
                            </li>
                            <li>
                                Buka file <b>.env</b> di root project (atau copy <b>.env.example</b> menjadi <b>.env</b>).
                            </li>
                            <li>
                                Isi baris berikut di <b>.env</b>:
                                <pre style="white-space: pre-line">
                                    <code><span class="badge badge-light">DB_HOST=localhost</span></code>
                                    <code><span class="badge badge-light">DB_USERNAME=root</span></code>
                                    <code><span class="badge badge-light">DB_PASSWORD=</span></code>
                                    <code><span class="badge badge-light">DB_DATABASE=nama_database</span></code>
                                </pre>
                            </li>
                            <li>
                                Refresh halaman ini atau klik
                                <a class="btn btn-success" href="<?= $base_url ?>init" style="text-decoration: none">Tombol ini</a>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-lg-flex flex-lg-column align-items-stretch hero-img aos-init aos-animate pt-5" data-aos="fade-up">
                <div class="card multi-step h-100" style="background-color: rgba(255,255,255,.7);">
                    <div class="card-body">
                        <form action="#" id="create" method="post" accept-charset="utf-8">
                            <div class="row">
                                <div class="form-group col-12">
                                    <label for="input-nama-db">Host Name</label>
                                    <input type="text" class="form-control db" id="input-nama-host" name="hostname" value="" placeholder="localhost" required="">
                                </div>
                                <div class="form-group col-12" required="">
                                    <label for="input-nama-db">Host Username</label>
                                    <input type="text" class="form-control db" id="input-user-host" name="username" value="" placeholder="Host Username">
                                </div>
                                <div class="form-group col-12" required="">
                                    <label for="input-nama-db">Host Password</label>
                                    <input type="text" class="form-control" id="input-pass-host" value="" name="password" placeholder="Host Password">
                                    <small class="form-text text-muted">Kosongkan jika tidak menggunakan password.
                                    </small>
                                </div>
                                <div class="form-group col-12" required="">
                                    <label for="input-nama-db">Nama Database</label>
                                    <input type="text" class="form-control db" id="input-nama-db" name="database" value="" placeholder="Nama Database">
                                    <small class="form-text text-muted">Jangan gunakan spasi.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-end">
                                <button type="submit" id="install-db" class="btn-primary btn">INSTALL / UPDATE</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<script>
    let reason = 0;
    $(document).ready(function () {
        $('#create').submit(function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            console.log("data:", $(this).serialize());

            swal.fire({
                title: "Proses Instalasi",
                text: "Silahkan tunggu....",
                allowEscapeKey: false,
                allowOutsideClick: false,
                onOpen: () => {
                    swal.showLoading();
                }
            });

            //var $form = $(this);
            //var data = getFormData($form);
            //console.log(data);
            let formData = new FormData($(this)[0])
            formData.append('cond', reason)

            $.ajax({
                url: '<?= $installer_url ?>/install.php',
                method: 'POST',
                processData: false,
                contentType: false,
                data: formData,
                dataType: 'json',
                success: function (response) {
                    if (response.data) {
                        $('#input-nama-host').val(response.data.hostname);
                        $('#input-user-host').val(response.data.username);
                        $('#input-pass-host').val(response.data.password);
                        $('#input-nama-db').val(response.data.database);
                    }
                    reason = response.cond;
                    console.log(response.cond);
                    const isSuccess = response.cond == 9;
                    const isFirst = response.cond == 1;
                    const isNext = response.cond == 2 || response.cond == 3;
                    swal.close();
                    swal.fire({
                        title: isSuccess ? "Sukses" : (isNext || isFirst ? "Instal SMARTZHA" : "Gagal!"),
                        html: response.message,
                        icon: response.type,
                        showCancelButton: false,
                        allowEscapeKey: false,
                        allowOutsideClick: false,
                        confirmButtonColor: "#3085d6",
                        confirmButtonText: "OK"
                    }).then(result => {
                        if (result.value) {
                            if (isSuccess) {
                                window.location.href = '<?= $base_url ?>init';
                            } else if (isNext) {
                                repost()
                            }
                        }
                    });
                },
                error: function (xhr, error, status) {
                    swal.close();
                    Swal.fire({
                        title: "ERROR",
                        html: 'Gagal inisialisasi database',
                        icon: "error"
                    });
                    console.log(xhr.responseText);
                }
            });
        });

        repost();
    });

    function repost() {
        $('#create').submit();
    }

    function getFormData($form){
        var unindexed_array = $form.serializeArray();
        var indexed_array = {};

        $.map(unindexed_array, function(n, i){
            indexed_array[n['name']] = n['value'];
        });

        return indexed_array;
    }

</script>

<script src="<?= $base_url ?>assets/plugins/sweetalert2/sweetalert2.min.js"></script>

</body>
</html>
