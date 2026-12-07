<?php
$sql = $koneksi->query("SELECT * FROM tb_panitia");
while ($data = $sql->fetch_assoc()) {

?>
<!-- Modal -->
<div class="modal fade" id="modal_pesan<?= (int)$data['id_panitia']; ?>" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h5 class="modal-title" id="exampleModalLabel" align="center">EDIT PESAN & STATUS HOME</h5>
            </div>
            <form action="#" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= (int)$data['id_panitia']; ?>">
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="status_home">Status Home</label>
                            <div class="form-group">
                                <div class="demo-radio-button">
                                    <input name="status_home" type="radio" id="radio_buka_<?= $data['id_panitia']; ?>" value="Buka" class="with-gap radio-col-green" <?= $data['status_home'] == 'Buka' ? 'checked' : '' ?> />
                                    <label for="radio_buka_<?= $data['id_panitia']; ?>">Buka (Kegiatan Berjalan)</label>

                                    <input name="status_home" type="radio" id="radio_tutup_<?= $data['id_panitia']; ?>" value="Tutup" class="with-gap radio-col-red" <?= $data['status_home'] == 'Tutup' ? 'checked' : '' ?> />
                                    <label for="radio_tutup_<?= $data['id_panitia']; ?>">Tutup (Kegiatan Selesai)</label>
                                </div>
                                <small class="text-danger">* Pilih status home. Jika "Tutup", maka Pesan Tutup akan ditampilkan.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="tema">Tema Kegiatan</label>
                            <div class="form-group">
                                <div class="form-line">
                                    <input type="text" name="tema" id="tema" class="form-control" placeholder="Contoh: Siaga Tangguh, Ceria, dan Berprestasi" value="<?= e($data['tema'] ?? ''); ?>">
                                </div>
                                <small class="text-info">* Tema akan tampil di bawah sambutan pada beranda publik.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="info_image">Gambar Informasi Terkini</label>
                            <div class="form-group">
                                <?php if (!empty($data['info_image'])): ?>
                                    <div class="image" style="margin-bottom: 10px;">
                                        <img src="../assets/images/<?= e(safe_basename($data['info_image'])); ?>" width="200" alt="Info Image" class="img-thumbnail" />
                                    </div>
                                <?php endif; ?>
                                <div class="form-line">
                                    <input type="file" name="info_image" class="form-control">
                                    <input type="hidden" name="info_image_lama" value="<?= e(safe_basename($data['info_image'])); ?>">
                                </div>
                                <small class="text-info">* Format gambar: JPG, PNG, GIF. Biarkan kosong jika tidak ingin mengganti.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="pesan_beranda">Pesan Beranda</label>
                            <div class="form-group">
                                <div class="form-line">
                                    <textarea name="pesan_beranda" id="ckeditor_beranda" rows="5" class="form-control ckeditor"><?= e($data['pesan_beranda']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="tutup_image">Gambar Pengumuman Tutup</label>
                            <div class="form-group">
                                <?php if (!empty($data['tutup_image'])): ?>
                                    <div class="image" style="margin-bottom: 10px;">
                                        <img src="../assets/images/<?= e(safe_basename($data['tutup_image'])); ?>" width="200" alt="Tutup Image" class="img-thumbnail" />
                                    </div>
                                <?php endif; ?>
                                <div class="form-line">
                                    <input type="file" name="tutup_image" class="form-control">
                                    <input type="hidden" name="tutup_image_lama" value="<?= e(safe_basename($data['tutup_image'])); ?>">
                                </div>
                                <small class="text-info">* Format gambar: JPG, PNG, GIF. Biarkan kosong jika tidak ingin mengganti.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row clearfix">
                        <div class="col-lg-12">
                            <label for="pesan_tutup">Pesan Tutup</label>
                            <div class="form-group">
                                <div class="form-line">
                                    <textarea name="pesan_tutup" id="ckeditor_tutup" rows="5" class="form-control ckeditor"><?= e($data['pesan_tutup']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="modal-footer">
                    <button type="submit" name="ubah_pesan" class="btn btn-success waves-effect">Simpan</button>
                    <button type="button" class="btn btn-danger waves-effect" data-dismiss="modal">Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
}
?>
<?php
if (isset($_POST['ubah_pesan'])) {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $pesan_beranda = $_POST['pesan_beranda'] ?? '';
    $pesan_tutup = $_POST['pesan_tutup'] ?? '';
    $status_home = ($_POST['status_home'] ?? 'Buka') === 'Tutup' ? 'Tutup' : 'Buka';
    $tema = trim((string)($_POST['tema'] ?? ''));
    
    $info_image_lama = safe_basename($_POST['info_image_lama'] ?? '');
    $nama_image = $info_image_lama;

    if (!empty($_FILES['info_image']['name'])) {
        $uploaded = safe_upload($_FILES['info_image'], __DIR__ . '/../../../assets/images/', 'info');
        if ($uploaded) {
            $nama_image = $uploaded;
            if (!empty($info_image_lama)) {
                $old_file = __DIR__ . '/../../../assets/images/' . $info_image_lama;
                if (is_file($old_file)) {
                    @unlink($old_file);
                }
            }
        }
    }
    
    $tutup_image_lama = safe_basename($_POST['tutup_image_lama'] ?? '');
    $nama_image_tutup = $tutup_image_lama;

    if (!empty($_FILES['tutup_image']['name'])) {
        $uploaded_tutup = safe_upload($_FILES['tutup_image'], __DIR__ . '/../../../assets/images/', 'tutup');
        if ($uploaded_tutup) {
            $nama_image_tutup = $uploaded_tutup;
            if (!empty($tutup_image_lama)) {
                $old_file = __DIR__ . '/../../../assets/images/' . $tutup_image_lama;
                if (is_file($old_file)) {
                    @unlink($old_file);
                }
            }
        }
    }

    $stmt = $koneksi->prepare("UPDATE tb_panitia SET pesan_beranda=?, pesan_tutup=?, status_home=?, info_image=?, tutup_image=?, tema=? WHERE id_panitia=?");
    $stmt->bind_param("ssssssi", $pesan_beranda, $pesan_tutup, $status_home, $nama_image, $nama_image_tutup, $tema, $id);
    
    if ($stmt->execute()) {
?>
<script>
    Swal.fire({
        position: 'top-center',
        icon: 'success',
        title: 'Sukses',
        text: 'Pesan & Status Berhasil Diupdate',
        showConfirmButton: true,
        timer: 3000
    }, 10);
    window.setTimeout(function() {
        document.location.href = '?page=panitia';
    }, 1500);

</script>
<?php
    } else {
?>
<script>
    Swal.fire({
        position: 'top-center',
        icon: 'error',
        title: 'Gagal',
        text: 'Terjadi kesalahan saat menyimpan data',
        showConfirmButton: true,
        timer: 3000
    }, 10);
</script>
<?php
    }
}
?>