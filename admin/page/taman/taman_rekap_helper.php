<?php
/**
 * Helper keterkaitan data taman dengan kolom rekap nilai.
 *
 * Nama taman dipetakan ke kolom nilai tetap di tb_rekap / tb_rekap_pi.
 * Saat taman dihapus, kolom rekap yang hanya dipakai taman tersebut
 * dikosongkan dan nilai akhir dihitung ulang.
 */

if (!function_exists('taman_column_name')) {
    function taman_column_name($nama)
    {
        $nama = strtolower(trim((string) $nama));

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
        if (strpos($nama, 'kerapian') !== false) return 'kerapian';
        if (strpos($nama, 'patriot') !== false) return 'patriotisme';

        $nama = str_replace([' putra', ' putri'], '', $nama);
        return str_replace(' ', '_', $nama);
    }
}

if (!function_exists('taman_rekap_allowed_columns')) {
    function taman_rekap_allowed_columns()
    {
        return [
            'ketakwaan', 'toleransi', 'tanda_pengenal', 'rangking', 'kim',
            'scout_skill', 'lbb', 'kereta_bola', 'lempar_bola', 'seni_budaya',
            'bumbung', 'kerapian', 'patriotisme',
        ];
    }
}

if (!function_exists('taman_rekap_scope')) {
    function taman_rekap_scope($nama)
    {
        $nama = strtoupper((string) $nama);
        if (strpos($nama, 'PUTRI') !== false) return 'putri';
        if (strpos($nama, 'PUTRA') !== false) return 'putra';
        return 'both';
    }
}

if (!function_exists('taman_rekap_remaining_columns')) {
    function taman_rekap_remaining_columns($koneksi, $type)
    {
        $rows = db_all(
            $koneksi,
            "SELECT nama_taman FROM tb_taman WHERE UPPER(nama_taman) LIKE ?",
            ['%' . strtoupper($type) . '%']
        );
        $allowed = taman_rekap_allowed_columns();
        $columns = [];
        foreach ($rows as $row) {
            $column = taman_column_name($row['nama_taman']);
            if (in_array($column, $allowed, true)) {
                $columns[$column] = true;
            }
        }
        return array_keys($columns);
    }
}

if (!function_exists('taman_rekap_recalculate')) {
    function taman_rekap_recalculate($koneksi, $table, $finalColumn, array $columns)
    {
        if (empty($columns)) {
            db_exec($koneksi, "UPDATE `$table` SET `$finalColumn` = '0'");
            return;
        }

        $parts = [];
        foreach ($columns as $column) {
            $parts[] = "CAST(`$column` AS UNSIGNED)";
        }
        db_exec($koneksi, "UPDATE `$table` SET `$finalColumn` = (" . implode(' + ', $parts) . ")");
    }
}

if (!function_exists('taman_rekap_cleanup_deleted')) {
    /**
     * Panggil setelah baris tb_taman benar-benar dihapus.
     * $deletedNames = daftar nama taman yang baru dihapus.
     */
    function taman_rekap_cleanup_deleted($koneksi, array $deletedNames)
    {
        $configs = [
            'putra' => ['table' => 'tb_rekap', 'final' => 'nilai_akhir_pa'],
            'putri' => ['table' => 'tb_rekap_pi', 'final' => 'nilai_akhir_pi'],
        ];
        $allowed = taman_rekap_allowed_columns();

        foreach ($configs as $type => $config) {
            $remaining = taman_rekap_remaining_columns($koneksi, $type);
            $toClear = [];

            foreach ($deletedNames as $name) {
                $scope = taman_rekap_scope($name);
                if ($scope !== 'both' && $scope !== $type) {
                    continue;
                }

                $column = taman_column_name($name);
                if (!in_array($column, $allowed, true)) {
                    continue;
                }
                if (!in_array($column, $remaining, true)) {
                    $toClear[$column] = true;
                }
            }

            foreach (array_keys($toClear) as $column) {
                db_exec($koneksi, "UPDATE `{$config['table']}` SET `$column` = '0'");
            }

            taman_rekap_recalculate($koneksi, $config['table'], $config['final'], $remaining);
        }
    }
}
