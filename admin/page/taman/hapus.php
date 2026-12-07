<?php
require_once __DIR__ . '/taman_rekap_helper.php';

csrf_verify();
$id = (int)($_GET['id'] ?? 0);
$data = db_one($koneksi, "SELECT * FROM tb_taman WHERE id_taman = ?", [$id]);
$berhasil = false;

if ($data) {
    $koneksi->begin_transaction();
    try {
        if (!db_exec($koneksi, "DELETE FROM tb_taman WHERE id_taman = ?", [$id])) {
            throw new RuntimeException('Gagal menghapus data taman.');
        }
        taman_rekap_cleanup_deleted($koneksi, [$data['nama_taman']]);
        $koneksi->commit();
        $berhasil = true;
    } catch (Throwable $e) {
        $koneksi->rollback();
    }
}
?>
<script type="text/javascript">
Swal.fire({
    position: 'top-center',
    icon: '<?= $berhasil ? 'success' : 'error' ?>',
    title: '<?= e($data['nama_taman'] ?? ''); ?>',
    text: '<?= $berhasil ? 'Berhasil Dihapus' : 'Gagal dihapus' ?>',
    showConfirmButton: true,
    timer: 3000
}, 10);
window.setTimeout(function(){
    document.location.href = '?page=taman';
}, 1500);
</script>
