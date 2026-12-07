<?php
ob_start();
include "../config/koneksi.php";
$versionData = @include __DIR__ . '/../config/app_version.php';
$appVersion = is_array($versionData) ? ($versionData['version'] ?? '1.0.0') : '1.0.0';
$sql = $koneksi->query("SELECT * FROM tb_panitia");
while ($data = $sql->fetch_assoc()) {
if (@$_SESSION['level'] == 'admin') {
header("location:../admin/index.php");
} elseif (@$_SESSION['level'] == 'peserta') {
header("location:../index.php");
} else {
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <title>Login Pesta Siaga <?=date('Y')?></title>
    <!-- Favicon-->
    <link rel="icon" href="../assets/images/<?= e(safe_basename($data['logo'] ?? '')); ?>" type="image/x-icon">
    <!-- Google Fonts -->
    <link href="../assets/css/material-google-font.css" rel="stylesheet" type="text/css">
    <link href="../assets/css/roboto-google-font.css" rel="stylesheet" type="text/css">
    <!-- Bootstrap Core Css -->
    <link href="../assets/plugins/bootstrap/css/bootstrap.css" rel="stylesheet">
    <!-- Waves Effect Css -->
    <link href="../assets/plugins/node-waves/waves.css" rel="stylesheet" />
    <!-- Animation Css -->
    <link href="../assets/plugins/animate-css/animate.css" rel="stylesheet" />
    <!-- Custom Css -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/sweetalert2.min.css" rel="stylesheet">
    <!-- <script src="../assets/plugins/sweetalert/sweetalert.min.js"></script> -->
    <script src="../assets/js/sweetalert2.all.min.js"></script>
</head>
<style>
    img {
        width: 130px;
        height: 130px;
    }

    html {
        height: 100%;
    }

    body.login-page {
        background-image: url('../assets/images/<?= e(safe_basename($data['bg'] ?? '')); ?>');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        min-height: 100vh;
        width: 100%;
        max-width: none;
        margin: 0;
        padding: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-y: auto;
    }

    body.login-page .login-box {
        width: 100%;
        max-width: 360px;
        margin: 0;
    }

    h1 {
        color: #228B22;
        text-align: center;
        font-size: 25px;
    }

    h4 {
        color: #A52A2A;
        text-align: center;
    }

    .login-footer {
        margin-top: 15px;
        text-align: center;
        color: #777;
        font-size: 12px;
    }

</style>

<body class="login-page">
        <div class="login-box">
            <div class="card">
                <div class="body">
                    <div class="logo">
                        <div align="center">
                            <img src="../assets/images/<?= e(safe_basename($data['logo'] ?? '')); ?>" alt="Login">
                        </div>
                        <h1>SISTEM INFORMASI NILAI</h1>
                        <h4 style="text-transform: uppercase;"><?=htmlspecialchars($data['nama_kegiatan']); ?> <?=date('Y')?></h4>
                    </div>
                    <div class="alert alert-success">
                        <center>Masukkan Username dan Password Anda</center>
                    </div>
                    <!-- <div class="msg">Masukkan Username dan Password</div> -->
                    <form id="sign_in" method="POST">
                        <?= csrf_field() ?>
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="material-icons">person</i>
                            </span>
                            <div class="form-line">
                                <input type="text" class="form-control" name="username" placeholder="Username" required autofocus>
                            </div>
                        </div>
                        <div class="input-group">
                            <span class="input-group-addon">
                                <i class="material-icons">lock</i>
                            </span>
                            <div class="form-line">
                                <input type="password" class="form-control" name="password" id="passwordInput"
                                       placeholder="Password" autocomplete="current-password" required>
                            </div>
                            <span class="input-group-addon" id="togglePassword" role="button" tabindex="0"
                                  aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password"
                                  style="cursor:pointer; user-select:none;">
                                <i class="material-icons" id="togglePasswordIcon">visibility</i>
                            </span>
                        </div>
                        <button class="btn btn-success btn-block btn-lg waves-effect" type="submit" name="login"><strong>LOGIN</strong>
                        </button>
                    </form>
                    <div class="login-footer align-center">
                        Sistem Informasi Nilai &copy; <?= date('Y') ?> &middot; Versi <?= e($appVersion) ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Jquery Core Js -->
        <script src="../assets/plugins/jquery/jquery.min.js"></script>
        <!-- Bootstrap Core Js -->
        <script src="../assets/plugins/bootstrap/js/bootstrap.js"></script>
        <!-- Waves Effect Plugin Js -->
        <script src="../assets/plugins/node-waves/waves.js"></script>
        <!-- Validation Plugin Js -->
        <script src="../assets/plugins/jquery-validation/jquery.validate.js"></script>
        <!-- Custom Js -->
        <script src="../assets/js/admin.js"></script>
        <script src="../assets/js/pages/examples/sign-in.js"></script>
    <script>
        (function () {
            var toggle = document.getElementById('togglePassword');
            var input = document.getElementById('passwordInput');
            var icon = document.getElementById('togglePasswordIcon');
            if (!toggle || !input || !icon) return;

            function setVisible(visible) {
                input.type = visible ? 'text' : 'password';
                icon.textContent = visible ? 'visibility_off' : 'visibility';
                toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
                toggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
                toggle.setAttribute('title', visible ? 'Sembunyikan password' : 'Tampilkan password');
            }

            function togglePassword() {
                setVisible(input.type === 'password');
                input.focus();
            }

            toggle.addEventListener('click', togglePassword);
            toggle.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    togglePassword();
                }
            });
        })();
    </script>
</body>

</html>
<?php
    if (isset($_POST['login'])) {
        csrf_verify();
        $username = trim($_POST['username'] ?? '');
        $pass     = $_POST['password'] ?? '';

        $throttle = login_throttle_status($username);
        if ($throttle['blocked']) {
            $menit = max(1, (int)ceil($throttle['retry'] / 60));
            echo '<script>Swal.fire({icon:"warning",title:"Terlalu Banyak Percobaan",text:"Coba lagi dalam ' . $menit . ' menit."});</script>';
            exit;
        }

        $user = db_one($koneksi, "SELECT * FROM tb_user WHERE username = ?", [$username]);
        
        $authenticated = false;
        if ($user && password_verify($pass, $user['password'])) {
            $authenticated = true;

            // Upgrade hash otomatis jika algoritma default berubah.
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($pass, PASSWORD_DEFAULT);
                db_exec($koneksi, "UPDATE tb_user SET password = ? WHERE id = ?", [$newHash, $user['id']]);
            }
        }
        
        if ($authenticated) {
            login_clear_failures($username);
            session_regenerate_id(true);
            $_SESSION['level'] = $user['level'];
            $_SESSION['id_user'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            
            $redirect_url = ($_SESSION['level'] == "admin") ? '../admin/index.php' : '../index.php';
            ?>
<script type="text/javascript">
    Swal.fire({
        icon: 'success',
        title: 'Login Berhasil',
        text: 'Selamat datang. Mengalihkan ke halaman utama...',
        timer: 1500,
        showConfirmButton: false,
        allowOutsideClick: false
    }).then(function () {
        window.location.href = '<?= $redirect_url ?>';
    });
</script>
<?php
            exit;
        } else {
            login_record_failure($username);
?>
<script type="text/javascript">
    Swal.fire({
        icon: 'error',
        title: 'Login Gagal',
        text: 'Username atau password salah.',
        confirmButtonText: 'Coba Lagi'
    });
</script>
<?php
        }
    }
    }
}
    ?>
