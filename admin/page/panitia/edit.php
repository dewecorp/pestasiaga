<?php
require_once __DIR__ . '/../../../config/koneksi.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$data = db_one($koneksi, "SELECT * FROM tb_panitia WHERE id_panitia = ?", [$id]);
$data = $data ?: [];
$logo_lama = safe_basename($data['logo'] ?? '');
?>
    <div class="row clearfix">
        <div class="col-lg-12">
            <div class="card">
                <div class="header bg-green">
                    <h2>
                        EDIT DATA KEGIATAN
                    </h2>
                </div>
                <div class="body">
                    <div class="row clearfix">
                        <div class="col-sm-6 col-sm-offset-3">
                            <form action="#" method="POST" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div class="form-group">
                                    <div class="form-line">
                                        <label for="nama_kegiatan">Nama Kegiatan</label>
                                        <input type="hidden" name="id" value="<?= (int)($data['id_panitia'] ?? 0); ?>">
                                        <input type="text" name="nama_kegiatan" value="<?= e($data['nama_kegiatan'] ?? ''); ?>" class="form-control" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="form-line">
                                        <label for="ketua">Ketua Panitia</label>
                                        <input type="text" name="ketua" value="<?= e($data['ketua_panitia'] ?? ''); ?>" class="form-control" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="form-line">
                                        <label for="juri">Ketua Dewan Juri</label>
                                        <input type="text" name="juri" value="<?= e($data['ketua_juri'] ?? ''); ?>" class="form-control" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="form-line">
                                        <label for="kwarran">Ketua Kwartir</label>
                                        <input type="text" name="kwarran" value="<?= e($data['ka_kwarran'] ?? ''); ?>" class="form-control" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <div class="image">
                                        <img src="../assets/images/<?= e($logo_lama); ?>" width="100" height="100" alt="Logo" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input class="form-control" type="hidden" name="logo_lama" value="<?= e($logo_lama); ?>">
                                    <input class="form-control" type="file" name="logo">
                                    <span>
                                        <font color="red"><i>*Abaikan Jika Logo Tidak Diganti</i></font>
                                    </span>
                                </div>
                                <div class="form-group">
                                    <input type="submit" name="edit" class="btn btn-success waves-effect" value="Simpan">
                                    <a href="?page=panitia" class="btn btn-danger waves-effect">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    if (isset($_POST['edit'])) {
        csrf_verify();

        $ketua = trim($_POST['ketua'] ?? '');
        $juri = trim($_POST['juri'] ?? '');
        $kwarran = trim($_POST['kwarran'] ?? '');
        $nama_kegiatan = trim($_POST['nama_kegiatan'] ?? '');

        $cek = $koneksi->query("SHOW COLUMNS FROM tb_panitia LIKE 'nama_kegiatan'");
        if ($cek && $cek->num_rows == 0) {
            $koneksi->query("ALTER TABLE tb_panitia ADD nama_kegiatan VARCHAR(255) NOT NULL DEFAULT ''");
        }

        $nama_logo = $logo_lama;
        $upload_error = false;

        if (!empty($_FILES['logo']['name'])) {
            $uploaded = safe_upload($_FILES['logo'], __DIR__ . '/../../../assets/images/', 'logo');
            if ($uploaded) {
                $nama_logo = $uploaded;
            } else {
                $upload_error = true;
            }
        }

        if (!$upload_error) {
            $stmt = db_exec(
                $koneksi,
                "UPDATE tb_panitia SET nama_kegiatan=?, ketua_panitia=?, ketua_juri=?, ka_kwarran=?, logo=? WHERE id_panitia=?",
                [$nama_kegiatan, $ketua, $juri, $kwarran, $nama_logo, $id]
            );

            if ($stmt) {
                if ($nama_logo !== $logo_lama && $logo_lama !== '') {
                    $old_file = __DIR__ . '/../../../assets/images/' . $logo_lama;
                    if (is_file($old_file)) {
                        @unlink($old_file);
                    }
                }
                ?>
                <script>
                    alert('Data Giat Berhasil Diedit');
                    window.location.href = "?page=panitia";
                </script>
                <?php
            } else {
                ?>
                <script type="text/javascript">
                    alert("Gagal Menyimpan Data");
                </script>
                <?php
            }
        } else {
            ?>
            <script type="text/javascript">
                alert("Gagal Mengganti Logo. Gunakan file gambar JPG/PNG/GIF/WEBP.");
            </script>
            <?php
        }
    }
    ?>
