<div class="container pt-4">
    <div class="info-box bg-transparent shadow-none">
        <?php
        $logo_app = $setting->logo_kanan == null ? base_url() . 'assets/img/favicon.png' : base_url() . $setting->logo_kanan;
        $login_mode = isset($setting->login_mode) ? (string) $setting->login_mode : '0';
        $login_allow_choose = $login_mode === '2';
        $login_label = $login_allow_choose ? 'User memilih mode login' : ($login_mode === '1' ? 'Login CBT' : 'Login Elearning & CBT');
        $login_default = $login_mode === '1' ? '1' : '0';
        $use_custom_auth_bg = !empty($setting->auth_bg_1);
        $auth_images = $use_custom_auth_bg
            ? [base_url() . $setting->auth_bg_1]
            : [
                base_url("/assets/img/wall1.jpg"),
                base_url("/assets/img/wall2.png"),
                base_url("/assets/img/wall3.jpg"),
            ];
        ?>
        <img src="<?= $logo_app ?>" width="60" height="60">
        <div class="info-box-content ml-2" style="text-shadow: 1px 1px 2px #000000">
            <h5 class="info-box-text text-white text-wrap"><b><?= $setting->nama_aplikasi ?></b></h5>
            <span class="info-box-text text-white"><?= $setting->alamat ?></span>
        </div>
    </div>
    <div class="container-fluid h-100">
        <div class="row h-100 justify-content-center">
            <div class="login-box">
                <div class="login-logo text-white" style="text-shadow: 1px 1px 2px #000000">
                    <b>S</b>elamat <b>D</b>atang
                </div>

                <div class="card form-signin">
                    <div class="card-body">
                        <p class="login-box-msg">L O G I N</p>
                        <div id="infoMessage"><?php echo $message; ?></div>

                        <?= form_open("auth/cek_login", array('id' => 'login')); ?>
                        <div class="input-group mb-3 has-feedback">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <span class="fas fa-user"></span>
                                </div>
                            </div>
                            <?= form_input($identity, '', 'required'); ?>
                            <div class="help-block"></div>
                        </div>
                        <div class="input-group mb-3 has-feedback">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <span class="fas fa-lock"></span>
                                </div>
                            </div>
                            <?= form_input($password, '', 'required'); ?>
                            <div class="input-group-append">
                                <div class="input-group-text">
                                    <span id="toggle-password" class="fas fa-eye-slash" style="cursor: pointer"></span>
                                </div>
                            </div>
                            <div class="help-block"></div>
                        </div>
                        <div class="row">
                            <div class="col-8">
                                <select class="form-control" id="cbt-only" name="cbt-only" <?= $login_allow_choose ? '' : 'disabled' ?>>
                                    <option value="1" <?= $login_default === '1' ? 'selected' : '' ?>>Login CBT</option>
                                    <option value="0" <?= $login_default === '0' ? 'selected' : '' ?>>Login Elearning & CBT</option>
                                </select>
                                <!-- <small class="form-text text-muted">
                                    <?= $login_allow_choose ? 'Pilih mode login sesuai kebutuhan.' : 'Mode login: ' . $login_label . ' (diatur admin).' ?>
                                </small> -->
                            </div>
                            <!-- /.col -->
                            <div class="col-4">
                                <?= form_submit('submit', lang('login_submit_btn'), array('id' => 'submit', 'class' => 'btn btn-primary btn-block btn-flat')); ?>
                            </div>
                            <!-- /.col -->
                        </div>
                        <?= form_close(); ?>
                        <!--
				<a href="<?= base_url() ?>auth/forgot_password" class="text-center"><?= lang('login_forgot_password'); ?></a>
				-->
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/app/js/jquery.backstretch.js"></script>
<script type="text/javascript">
    let base_url = '<?=base_url();?>';
    const loginModeSetting = <?= json_encode($login_mode) ?>;
    const allowLoginChoose = loginModeSetting === '2';
    const authImages = <?= json_encode($auth_images) ?>;

    if (authImages.length > 1) {
        $.backstretch(authImages, {
            fade: 1000,
            duration: 10000
        });
    } else if (authImages.length === 1) {
        $.backstretch(authImages[0], {fade: 1000});
    }

    $(document).ready(function(){
        const storedLoginMode = localStorage.getItem('garudaCBT.login');
        const validStored = storedLoginMode === '1' || storedLoginMode === '0';
        const resolvedMode = allowLoginChoose ? (validStored ? storedLoginMode : '0') : loginModeSetting;
        localStorage.setItem('garudaCBT.login', resolvedMode);
        $('#cbt-only').val(resolvedMode);
        if (allowLoginChoose) {
            $('#cbt-only').on('change', function () {
                localStorage.setItem('garudaCBT.login', $(this).val());
            });
        }
        $('#myCarousel').carousel({
            interval: 1000 * 2,
            pause: 'none'
        });

        $('form#login input').on('change', function(){
            $(this).parent().removeClass('has-error');
            $(this).next().next().text('');
        });

        $('form#login').on('submit', function(e){
            e.preventDefault();
            e.stopImmediatePropagation();

            var infobox = $('#infoMessage');
            infobox.addClass('info-box align-items-center justify-content-center bg-gradient-info').text('Checking...');

            var btnsubmit = $('#submit');
            btnsubmit.attr('disabled', 'disabled').val('Wait...');

            const submitMode = allowLoginChoose ? $('#cbt-only').val() : loginModeSetting;
            localStorage.setItem('garudaCBT.login', submitMode)

            $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(data){
                infobox.removeAttr('class').text('');
                btnsubmit.removeAttr('disabled').val('Login');
                console.log('login', data);
                if(data.status){
                    infobox.addClass('info-box align-items-center justify-content-center bg-gradient-success').text('Login Sukses');

                    const isCbtMode = submitMode === '1'
                    let go = base_url + data.url;
                    if (isCbtMode && data.role === 'siswa') {
                        go = 'cbtsiswa/cbt'
                    }
                    window.location.href = go;
                }else{
                    if(data.invalid){
                        $.each(data.invalid, function(key, val){
                        $('[name="'+key+'"').parent().addClass('has-error');
                        $('[name="'+key+'"').next().next().text(val);
                        if(val == ''){
                            $('[name="'+key+'"').parent().removeClass('has-error');
                            $('[name="'+key+'"').next().next().text('');
                        }
                        });
                    }
                        if(data.failed){
                            infobox.addClass('info-box align-items-center justify-content-center bg-gradient-danger').text(data.failed);
                        }
                    }
                }
            });
        });

        $('#toggle-password').on('click', function (e) {
            // toggle the type attribute
            const type = $('#password').attr('type') === 'password' ? 'text' : 'password';
            $('#password').attr('type', type);
            // toggle the eye / eye slash icon
            $(this).toggleClass('fa-eye-slash fa-eye');
        });
    });
</script>
