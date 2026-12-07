<?php
if (isset($_POST['reset_taman'])) {
    csrf_verify();
    $koneksi->query("SET FOREIGN_KEY_CHECKS = 0");
    $reset_juri = $koneksi->query("TRUNCATE TABLE tb_juri");
    $reset_taman = $koneksi->query("TRUNCATE TABLE tb_taman");
    $koneksi->query("SET FOREIGN_KEY_CHECKS = 1");

    if ($reset_juri && $reset_taman) {
        ?>
        <script>
            Swal.fire({
                position: 'top-center',
                icon: 'success',
                title: 'Sukses',
                text: 'Data taman dan juri berhasil dihapus!',
                showConfirmButton: true,
                timer: 3000
            });
            window.setTimeout(function() {
                window.location.href = '?page=taman';
            }, 3000);
        </script>
        <?php
    } else {
        ?>
        <script>
            Swal.fire({
                position: 'top-center',
                icon: 'error',
                title: 'Gagal',
                text: 'Gagal mereset data: <?= e($koneksi->error) ?>',
                showConfirmButton: true
            });
        </script>
        <?php
    }
}
?>

<div class="modal fade" id="modal_reset_taman" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">RESET DATA TAMAN</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="material-icons" style="float: left; margin-right: 10px;">warning</i>
                    <strong>PERHATIAN!</strong><br>
                    Anda akan menghapus <b>SELURUH</b> data taman.<br>
                    - Semua data taman akan hilang.<br>
                    - Semua data juri yang terhubung ke taman akan hilang.<br>
                    - Data peserta dan nilai tidak diubah.<br>
                    <br>
                    Tindakan ini <b>TIDAK DAPAT DIBATALKAN</b>.
                </div>
            </div>
            <div class="modal-footer">
                <form method="post">
                    <?= csrf_field() ?>
                    <button type="submit" name="reset_taman" class="btn btn-danger waves-effect">YA, RESET SEKARANG</button>
                    <button type="button" class="btn btn-link waves-effect" data-dismiss="modal">BATAL</button>
                </form>
            </div>
        </div>
    </div>
</div>
