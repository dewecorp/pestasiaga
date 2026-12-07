<?php
require_once __DIR__ . '/taman_rekap_helper.php';

if (isset($_POST['bulk_delete_taman'])) {
    csrf_verify();
    $ids = [];
    foreach ((array) ($_POST['ids'] ?? []) as $rawId) {
        $id = (int) $rawId;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    $ids = array_values($ids);
    $bulkSuccess = false;
    $bulkMessage = 'Pilih minimal satu data taman.';

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = db_all($koneksi, "SELECT id_taman, nama_taman FROM tb_taman WHERE id_taman IN ($placeholders)", $ids);

        if (!empty($rows)) {
            $names = [];
            foreach ($rows as $row) {
                $names[] = $row['nama_taman'];
            }

            $koneksi->begin_transaction();
            try {
                if (!db_exec($koneksi, "DELETE FROM tb_taman WHERE id_taman IN ($placeholders)", $ids)) {
                    throw new RuntimeException('Gagal menghapus data taman.');
                }
                taman_rekap_cleanup_deleted($koneksi, $names);
                $koneksi->commit();
                $bulkSuccess = true;
                $bulkMessage = count($rows) . ' data taman berhasil dihapus.';
            } catch (Throwable $e) {
                $koneksi->rollback();
                $bulkMessage = 'Gagal menghapus data taman.';
            }
        } else {
            $bulkMessage = 'Data taman tidak ditemukan.';
        }
    }
    ?>
    <script>
        Swal.fire({
            position: 'top-center',
            icon: <?= json_encode($bulkSuccess ? 'success' : 'error') ?>,
            title: <?= json_encode($bulkSuccess ? 'Sukses' : 'Gagal') ?>,
            text: <?= json_encode($bulkMessage) ?>,
            showConfirmButton: true,
            timer: <?= $bulkSuccess ? 2000 : 0 ?>
        });
        <?php if ($bulkSuccess): ?>
        window.setTimeout(function() {
            window.location.href = '?page=taman';
        }, 1500);
        <?php endif; ?>
    </script>
    <?php
}
?>
    <div class="body">
        <ol class="breadcrumb breadcrumb-bg-green">
            <li><a href="index.php"><i class="material-icons">dashboard</i> Dashboard</a></li>
            <li class="active"><i class="material-icons">domain</i> Taman-taman</li>
        </ol>
    </div>
    <div class="row clearfix">
        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header bg-green">
                    <h2>
                        TAMAN-TAMAN
                    </h2>
                </div>
                <div class="body">
                    <div class=" pull-right">
                        <a href="../laporan/taman_excel.php" target="_blank" class="btn btn-success btn-sm waves-effect"><i class="fa fa-download"></i> Export to Excel</a>
                        <a href="../laporan/taman_pdf.php" target="_blank" class="btn btn-danger btn-sm waves-effect"><i class="fa fa-print"></i> Export to PDF</a>
                        <button type="button" class="btn btn-info btn-sm waves-effect" data-toggle="modal" data-target="#modal_tambah"><i class="fa fa-plus"></i> Tambah</button>
                        <button type="button" class="btn btn-danger btn-sm waves-effect" id="btnBulkDeleteTaman" disabled><i class="material-icons">delete_sweep</i> Hapus Terpilih</button>
                        <button type="button" class="btn btn-danger btn-sm waves-effect" data-toggle="modal" data-target="#modal_reset_taman"><i class="material-icons">delete_forever</i> Reset Data</button>
                    </div>
                    <br><br>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover dataTable js-basic-example dataTable">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align:center;">
                                        <input type="checkbox" id="checkAllTaman" class="filled-in chk-col-green">
                                        <label for="checkAllTaman" style="margin:0; padding-left:20px; height:20px; line-height:20px;" title="Pilih semua"></label>
                                        <span class="sr-only">Pilih</span>
                                    </th>
                                    <th style="width: 5px;">No.</th>
                                    <th style="text-align: center;">Nama Taman</th>
                                    <th style="text-align: center;">Lokasi</th>
                                    <th style="text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $no = 1;
                                    $tamans = db_all($koneksi, "SELECT * FROM tb_taman ORDER BY nama_taman ASC");
                                    foreach ($tamans as $data) {
                                    ?>
                                <tr>
                                    <td align="center">
                                        <input type="checkbox" id="taman_check_<?= (int)$data['id_taman']; ?>" class="filled-in chk-col-green taman-check" value="<?= (int)$data['id_taman']; ?>">
                                        <label for="taman_check_<?= (int)$data['id_taman']; ?>" style="margin:0; padding-left:20px; height:20px; line-height:20px;"></label>
                                    </td>
                                    <td><?= $no++ . "."; ?></td>
                                    <td><?= e($data['nama_taman']); ?></td>
                                    <td><?= e($data['lokasi']); ?></td>
                                    <td align="center">
                                        <a data-toggle="modal" data-target="#modal_edit<?= (int)$data['id_taman']; ?>"><button class="btn btn-warning btn-xs waves-effect" title="Edit"><i class="material-icons">edit</i></button></a>
                                        <button class="btn btn-danger btn-xs waves-effect btn-delete-taman" data-id="<?= (int)$data['id_taman']; ?>" data-name="<?= e($data['nama_taman']); ?>" title="Hapus"><i class="material-icons">delete</i></button>
                                    </td>
                                </tr>
                                <?php
                                    }
                                    ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="formBulkDeleteTaman" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="bulk_delete_taman" value="1">
        <div id="bulkDeleteTamanIds"></div>
    </form>

    <?php
    include "modal_tambah.php";
    include "modal_edit.php";
    include "modal_reset.php";
    ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
    var buttons = document.querySelectorAll('.btn-delete-taman');
    buttons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name');
            Swal.fire({
                title: 'Hapus Taman?',
                html: 'Taman <b>'+name+'</b> akan dihapus dan tidak dapat dipulihkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?page=taman&aksi=hapus&id=' + id + '&<?= csrf_query() ?>';
                }
            });
        });
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var checkAll = document.getElementById('checkAllTaman');
    var bulkButton = document.getElementById('btnBulkDeleteTaman');
    var form = document.getElementById('formBulkDeleteTaman');
    var idContainer = document.getElementById('bulkDeleteTamanIds');
    var selectedIds = new Set();

    function getChecks() {
        return Array.prototype.slice.call(document.querySelectorAll('.taman-check'));
    }

    function applyStoredSelection() {
        getChecks().forEach(function(item) {
            item.checked = selectedIds.has(String(item.value));
        });
    }

    function syncSelection() {
        var checks = getChecks();
        var visibleSelected = checks.filter(function(item) { return item.checked; });
        if (bulkButton) {
            bulkButton.disabled = selectedIds.size === 0;
        }
        if (checkAll) {
            checkAll.checked = checks.length > 0 && visibleSelected.length === checks.length;
            checkAll.indeterminate = visibleSelected.length > 0 && visibleSelected.length < checks.length;
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            getChecks().forEach(function(item) {
                item.checked = checkAll.checked;
                if (checkAll.checked) {
                    selectedIds.add(String(item.value));
                } else {
                    selectedIds.delete(String(item.value));
                }
            });
            syncSelection();
        });
    }

    document.addEventListener('change', function(event) {
        if (event.target && event.target.classList.contains('taman-check')) {
            var value = String(event.target.value);
            if (event.target.checked) {
                selectedIds.add(value);
            } else {
                selectedIds.delete(value);
            }
            syncSelection();
        }
    });

    if (bulkButton && form && idContainer) {
        bulkButton.addEventListener('click', function() {
            if (selectedIds.size === 0) {
                if (window.Swal) {
                    Swal.fire({ icon: 'info', title: 'Belum Ada Data', text: 'Pilih minimal satu data taman.' });
                } else {
                    alert('Pilih minimal satu data taman.');
                }
                return;
            }

            function submitBulk() {
                idContainer.innerHTML = '';
                Array.from(selectedIds).forEach(function(value) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = value;
                    idContainer.appendChild(input);
                });
                form.submit();
            }

            if (window.Swal) {
                Swal.fire({
                    title: 'Hapus Data Terpilih?',
                    html: '<b>' + selectedIds.size + '</b> data taman akan dihapus. Kolom rekap terkait juga akan dihapus dan nilai akhir dihitung ulang.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result && (result.isConfirmed || result.value)) {
                        submitBulk();
                    }
                });
            } else if (window.confirm('Hapus ' + selectedIds.size + ' data taman terpilih?')) {
                submitBulk();
            }
        });
    }

    if (window.jQuery && jQuery.fn && jQuery.fn.DataTable) {
        jQuery(document).on('draw.dt', function() {
            applyStoredSelection();
            syncSelection();
        });
    }

    applyStoredSelection();
    syncSelection();
});
</script>
