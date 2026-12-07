<?php
// Ambil data taman untuk Putri
$sql_taman = $koneksi->query("SELECT * FROM tb_taman WHERE nama_taman LIKE '%PUTRI%' ORDER BY id_taman ASC");
$data_taman = [];
while ($t = $sql_taman->fetch_assoc()) {
    $data_taman[] = $t;
}

if (!function_exists('map_col_public_pi')) {
    function map_col_public_pi($nama) {
        $nama = strtolower(trim($nama));
        if (strpos($nama, 'scout') !== false) return 'scout_skill';
        if (strpos($nama, 'kim') !== false) return 'kim';
        if (strpos($nama, 'bumbung') !== false) return 'bumbung';
        if (strpos($nama, 'ketakwaan') !== false) return 'ketakwaan';
        if (strpos($nama, 'toleransi') !== false) return 'toleransi';
        if (strpos($nama, 'tanda') !== false) return 'tanda_pengenal';
        if (strpos($nama, 'ranking') !== false || strpos($nama, 'rangking') !== false) return 'rangking';
        if (strpos($nama, 'lbb') !== false) return 'lbb';
        if (strpos($nama, 'seni') !== false) return 'seni_budaya';
        if (strpos($nama, 'lempar') !== false) return 'lempar_bola';
        if (strpos($nama, 'kereta') !== false) return 'kereta_bola';
        $nama = str_replace([' putra', ' putri'], '', $nama);
        return str_replace(' ', '_', $nama);
    }
}

$total_peserta_sql = $koneksi->query("SELECT COUNT(*) as total FROM tb_peserta_pi");
$total_peserta = $total_peserta_sql->fetch_assoc()['total'];

$total_taman = count($data_taman);
$total_sel = $total_peserta * $total_taman;

$terisi = 0;
$sql_rekap = $koneksi->query("SELECT * FROM tb_rekap_pi");
while ($r = $sql_rekap->fetch_assoc()) {
    foreach ($data_taman as $t) {
        $col = map_col_public_pi($t['nama_taman']);
        if (isset($r[$col]) && $r[$col] !== "" && $r[$col] !== null) {
            $terisi++;
        }
    }
}

$persentase = ($total_sel > 0) ? ($terisi / $total_sel) * 100 : 0;
$persentase = round($persentase, 2);

$col_names = [
    'ketakwaan' => 'Ketakwaan',
    'toleransi' => 'Toleransi',
    'tanda_pengenal' => 'Tanda Pengenal',
    'rangking' => 'Rangking 1',
    'kim' => 'KIM',
    'scout_skill' => 'Scout Skill',
    'lbb' => 'LBB',
    'kereta_bola' => 'Kereta Bola',
    'seni_budaya' => 'Seni Budaya',
    'bumbung' => 'Bumbung',
    'lempar_bola' => 'Lempar Bola',
    'kerapian' => 'Kerapian',
    'patriotisme' => 'Patriotisme'
];

$sql = $koneksi->query("SELECT * FROM tb_rekap_pi 
                      JOIN tb_peserta_pi ON tb_rekap_pi.id_pi = tb_peserta_pi.id_pi 
                      ORDER BY CAST(tb_peserta_pi.no_dada AS UNSIGNED) ASC, tb_peserta_pi.no_dada ASC");
$rows = [];
while ($r = $sql->fetch_assoc()) $rows[] = $r;
?>
<!-- TAMPILAN DESKTOP: TABEL STANDAR -->
<div class="container content-section desktop-table-view">
    <div class="card">
        <style>
            .table thead th {
                text-align: center !important;
                vertical-align: middle !important;
            }
            #tblRekapPi {
                width: 100% !important;
                table-layout: fixed;
            }
            #tblRekapPi th,
            #tblRekapPi td {
                white-space: normal;
                word-break: break-word;
                vertical-align: middle;
            }
            #tblRekapPi .btn-detail {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 30px;
                height: 30px;
                padding: 0;
                border-radius: 8px;
            }
        </style>
        <div class="header bg-purple">
            <h2>REKAP NILAI PUTRI</h2>
        </div>
        <div class="body">
            <div class="row" style="margin-bottom: 20px;">
                <div class="col-md-12">
                    <b>Progres Nilai Masuk: <?= $persentase ?>% (<?= $terisi ?> / <?= $total_sel ?>)</b>
                    <div class="progress" style="height: 20px; margin-top: 10px;">
                        <div class="progress-bar progress-bar-success progress-bar-striped active" role="progressbar" aria-valuenow="<?= $persentase ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?= $persentase ?>%; line-height: 20px;">
                            <?= $persentase ?>%
                        </div>
                    </div>
                </div>
            </div>

            <div class="row" style="margin-bottom: 14px;">
                <div class="col-md-5 col-sm-6">
                    <div style="position: relative;">
                        <i class="material-icons" style="position: absolute; left: 12px; top: 11px; font-size: 20px; color: #94a3b8;">search</i>
                        <input type="text" id="searchRekapPiDesktop" class="form-control" placeholder="Cari pangkalan atau no dada..."
                               style="height: 42px; padding-left: 40px; padding-right: 38px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 13px;"
                               onkeyup="filterRekapDesktop('searchRekapPiDesktop', 'tblRekapPi', 'rekapPiEmpty')">
                        <button type="button" id="btnClearRekapPiDesktop" onclick="clearRekapDesktop('searchRekapPiDesktop', 'tblRekapPi', 'rekapPiEmpty')"
                                style="position: absolute; right: 8px; top: 8px; border: none; background: transparent; color: #94a3b8; width: 26px; height: 26px; display: none; align-items: center; justify-content: center; cursor: pointer;">
                            <i class="material-icons" style="font-size: 18px;">close</i>
                        </button>
                    </div>
                </div>
                <div class="col-md-7 col-sm-6" style="padding-top: 6px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                    <span id="searchRekapPiDesktop-count" style="font-size: 12.5px; color: #78909c;">
                        Menampilkan <?= count($rows) ?> barung
                    </span>
                    <div style="display: flex; gap: 6px;">
                        <a href="laporan/rekappi_excel.php" target="_blank" onclick="window.open(this.href); return false;"
                           class="btn btn-success btn-sm" style="border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; font-weight: 700;">
                            <i class="material-icons" style="font-size: 16px;">grid_on</i> Excel
                        </a>
                        <a href="laporan/rekappi_pdf.php" target="_blank" onclick="window.open(this.href); return false;"
                           class="btn btn-danger btn-sm" style="border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; font-weight: 700;">
                            <i class="material-icons" style="font-size: 16px;">picture_as_pdf</i> PDF
                        </a>
                    </div>
                </div>
            </div>

            <div class="table-responsive" style="overflow-x: hidden;">
                <table class="table table-bordered table-striped table-hover js-basic-example dataTable" id="tblRekapPi">
                    <thead>
                        <tr>
                            <th style="width:45px;">No</th>
                            <th style="width:82px;">No Dada</th>
                            <th>Pangkalan</th>
                            <th style="width:105px;">Nilai Akhir</th>
                            <th style="width:62px;">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $data): ?>
                        <tr data-search="<?= htmlspecialchars(strtolower($data['pangkalan'].' '.$data['no_dada'])) ?>">
                            <td class="rekap-no"><?= $i + 1 ?></td>
                            <td><?= e($data['no_dada']) ?></td>
                            <td><?= e($data['pangkalan']) ?></td>
                            <td><strong><?= e($data['nilai_akhir_pi']) ?></strong></td>
                            <td style="text-align: center;">
                                <button type="button" class="btn btn-info btn-detail" data-toggle="modal"
                                        data-target="#detailNilaiPi<?= $i ?>" title="Lihat rincian nilai"
                                        aria-label="Lihat rincian nilai <?= e($data['pangkalan']) ?>">
                                    <i class="material-icons" style="font-size:17px;">add</i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr id="rekapPiEmpty" style="display: none;">
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 22px;">
                                Data barung tidak ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- TAMPILAN MOBILE: KARTU INDAH TANPA GESER KANAN KIRI -->
<div class="container mobile-card-view" style="padding-top: 15px;">
    <!-- Progress Info -->
    <div class="mob-card-item" style="border-left:4px solid #10b981; margin-bottom:14px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <span style="font-size:12px; font-weight:700; color:#2e7d32; text-transform:uppercase;">
                <i class="material-icons" style="font-size:16px; vertical-align:middle;">donut_large</i> Progres Nilai PI
            </span>
            <span style="font-size:14px; font-weight:800; color:#2e7d32;"><?= $persentase ?>%</span>
        </div>
        <div class="progress" style="height:10px; margin-bottom:4px; border-radius:6px; background:#e2e8f0;">
            <div class="progress-bar progress-bar-success" role="progressbar" style="width: <?= $persentase ?>%; border-radius:6px;"></div>
        </div>
        <div style="font-size:11px; color:#78909c; text-align:right;">Terisi <?= $terisi ?> dari <?= $total_sel ?> item</div>
    </div>

    <!-- Tombol Ekspor Mobile -->
    <div style="display: flex; gap: 8px; margin-bottom: 12px;">
        <a href="laporan/rekappi_excel.php" onclick="window.open(this.href); return false;"
           class="btn btn-success btn-sm" style="flex: 1; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 6px; font-weight: 700; font-size: 12.5px;">
            <i class="material-icons" style="font-size: 17px;">grid_on</i> Excel
        </a>
        <a href="laporan/rekappi_pdf.php" onclick="window.open(this.href); return false;"
           class="btn btn-danger btn-sm" style="flex: 1; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; gap: 6px; font-weight: 700; font-size: 12.5px;">
            <i class="material-icons" style="font-size: 17px;">picture_as_pdf</i> PDF
        </a>
    </div>

    <!-- Search Box Mobile -->
    <div style="margin-bottom: 12px; position: relative;">
        <i class="material-icons" style="position: absolute; left: 12px; top: 10px; font-size: 20px; color: #94a3b8;">search</i>
        <input type="text" id="searchNilaiPi" class="form-control" placeholder="Cari nama pangkalan atau no dada..." 
               style="height: 42px; padding-left: 40px; padding-right: 36px; border-radius: 12px; border: 1px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.03); font-size: 13px;"
               onkeyup="filterCards('searchNilaiPi', 'mob-card-pi')">
        <button type="button" id="btnClearSearchPi" onclick="clearCards('searchNilaiPi', 'mob-card-pi')" 
                style="position: absolute; right: 8px; top: 8px; border: none; background: transparent; color: #94a3b8; width: 26px; height: 26px; display: none; align-items: center; justify-content: center; cursor: pointer;">
            <i class="material-icons" style="font-size: 18px;">close</i>
        </button>
    </div>
    <div id="searchNilaiPi-nodata" style="display: none; text-align: center; padding: 25px 15px; color: #94a3b8; font-size: 13px;">
        <i class="material-icons" style="font-size: 36px; display: block; margin-bottom: 6px; color: #cbd5e1;">search_off</i>
        Data barung tidak ditemukan.
    </div>

    <div style="font-size:13px; font-weight:700; color:#c2185b; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
        <i class="material-icons" style="font-size:18px;">analytics</i> Rekap Nilai Barung Putri
    </div>

    <?php if (empty($rows)): ?>
        <div class="mob-card-item" style="text-align:center; color:#78909c;">Belum ada data nilai putri.</div>
    <?php endif; ?>

    <?php foreach ($rows as $i => $data): ?>
    <div class="mob-card-item mob-card-pi" style="border-left: 4px solid #c2185b;" data-search="<?= htmlspecialchars(strtolower($data['pangkalan'].' '.$data['no_dada'])) ?>">
        <div class="mob-card-header">
            <div class="mob-card-badge" style="background:#c2185b; font-size:11px; padding:0 4px;">
                #<?= htmlspecialchars($data['no_dada']) ?>
            </div>
            <div class="mob-card-title"><?= htmlspecialchars($data['pangkalan']) ?></div>
        </div>

        <!-- Rincian Nilai Per Taman (Grid 2 Kolom) -->
        <div class="mob-chips-grid">
            <?php foreach ($data_taman as $t):
                $col = map_col_public_pi($t['nama_taman']);
                $lbl = $t['nama_taman'];
            ?>
            <?php if (isset($data[$col]) && $data[$col] !== ''): ?>
            <div class="mob-chip">
                <div class="chip-name"><?= e($lbl) ?></div>
                <div class="chip-val"><?= e($data[$col]) ?></div>
            </div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- Total Nilai Akhir -->
        <div class="mob-final-score" style="background: linear-gradient(135deg, #ad1457 0%, #c2185b 100%);">
            <span class="score-title">Nilai Akhir Barung</span>
            <span class="score-val"><?= e($data['nilai_akhir_pi'] ?: '0') ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php foreach ($rows as $i => $data): ?>
<div class="modal fade" id="detailNilaiPi<?= $i ?>" tabindex="-1" role="dialog"
     aria-labelledby="detailNilaiPiLabel<?= $i ?>" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="detailNilaiPiLabel<?= $i ?>">Rincian Nilai Barung Putri</h4>
            </div>
            <div class="modal-body">
                <div style="margin-bottom: 12px;">
                    <strong><?= e($data['pangkalan']) ?></strong><br>
                    <span style="color: #78909c;">No Dada #<?= e($data['no_dada']) ?></span>
                </div>
                <div style="max-height: 60vh; overflow-y: auto;">
                    <table class="table table-bordered table-striped" style="margin-bottom: 0; table-layout: fixed; width: 100%;">
                        <thead>
                            <tr>
                                <th>Komponen Penilaian</th>
                                <th style="width: 90px; text-align: center;">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data_taman as $t):
                                $col = map_col_public_pi($t['nama_taman']);
                                $lbl = $t['nama_taman'];
                            ?>
                            <tr>
                                <td><?= e($lbl) ?></td>
                                <td style="text-align: center;"><?= e($data[$col] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="active">
                                <th>Nilai Akhir</th>
                                <th style="text-align: center;"><?= e($data['nilai_akhir_pi']) ?></th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default waves-effect" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<link href="assets/plugins/jquery-datatable/skin/bootstrap/css/dataTables.bootstrap.css" rel="stylesheet">
<script src="assets/plugins/jquery-datatable/jquery.dataTables.js"></script>
<script src="assets/plugins/jquery-datatable/skin/bootstrap/js/dataTables.bootstrap.js"></script>
<script>
    function filterRekapDesktop(inputId, tableId, emptyId) {
        var inputEl = document.getElementById(inputId);
        if (!inputEl) return;
        var query = inputEl.value.toLowerCase().trim();
        var tbody = document.querySelector('#' + tableId + ' tbody');
        if (!tbody) return;
        var rows = tbody.querySelectorAll('tr[data-search]');
        var found = 0;
        for (var i = 0; i < rows.length; i++) {
            var term = rows[i].getAttribute('data-search') || '';
            if (term.indexOf(query) > -1) {
                rows[i].style.display = '';
                found++;
                var noCell = rows[i].querySelector('.rekap-no');
                if (noCell) noCell.textContent = found;
            } else {
                rows[i].style.display = 'none';
            }
        }
        var emptyRow = document.getElementById(emptyId);
        if (emptyRow) emptyRow.style.display = (found === 0) ? '' : 'none';
        var clearBtn = document.getElementById('btnClearRekapPiDesktop');
        if (clearBtn) clearBtn.style.display = query.length > 0 ? 'inline-flex' : 'none';
        var counter = document.getElementById('searchRekapPiDesktop-count');
        if (counter) counter.textContent = 'Menampilkan ' + found + ' barung';
    }
    function clearRekapDesktop(inputId, tableId, emptyId) {
        var inp = document.getElementById(inputId);
        if (inp) {
            inp.value = '';
            filterRekapDesktop(inputId, tableId, emptyId);
            inp.focus();
        }
    }

    function filterCards(inputId, cardClass) {
        var inputEl = document.getElementById(inputId);
        var query = inputEl.value.toLowerCase().trim();
        var cards = document.getElementsByClassName(cardClass);
        var wrap = inputEl.parentElement;
        var clearBtn = wrap ? wrap.querySelector('button') : null;
        if (clearBtn) {
            clearBtn.style.display = query.length > 0 ? 'inline-flex' : 'none';
        }
        var found = 0;
        for (var i = 0; i < cards.length; i++) {
            var term = cards[i].getAttribute('data-search') || cards[i].innerText.toLowerCase();
            if (term.indexOf(query) > -1) {
                cards[i].style.display = '';
                found++;
            } else {
                cards[i].style.display = 'none';
            }
        }
        var noData = document.getElementById(inputId + '-nodata');
        if (noData) {
            noData.style.display = (found === 0) ? 'block' : 'none';
        }
    }
    function clearCards(inputId, cardClass) {
        var inp = document.getElementById(inputId);
        if (inp) {
            inp.value = '';
            filterCards(inputId, cardClass);
            inp.focus();
        }
    }
</script>
