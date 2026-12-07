<?php
/**
 * Penerap pembaruan aplikasi dari paket ZIP rilis.
 * Hanya untuk admin yang sudah login.
 *
 * Catatan keamanan:
 * - Tidak menyentuh database dan tidak menimpa config/koneksi.php.
 * - Tidak menimpa file SQL/ZIP/BAT, folder backup, atau gambar unggahan.
 * - File diganti secara atomik; jika gagal, perubahan dikembalikan.
 */

require __DIR__ . '/../config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function upd_response($success, $message, array $extra = [])
{
    echo json_encode(array_merge([
        'success' => (bool) $success,
        'message' => (string) $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function upd_remove_dir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (!$items) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path) && !is_link($path)) {
            upd_remove_dir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function upd_archive_url()
{
    return 'https://codeload.github.com/dewecorp/pestasiaga/zip/refs/heads/main';
}

function upd_version_state($root)
{
    $path = $root . '/config/app_version.php';
    $data = is_file($path) ? @include $path : null;
    $version = is_array($data) ? (string) ($data['version'] ?? '') : '';
    if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
        $version = '1.0.0';
    }
    return [
        'version' => $version,
        'updated_at' => is_array($data) ? ($data['updated_at'] ?? null) : null,
        'commit' => is_array($data) ? (string) ($data['commit'] ?? '') : '',
    ];
}

function upd_next_version($version)
{
    $parts = array_map('intval', explode('.', (string) $version));
    if (count($parts) !== 3) {
        $parts = [1, 0, 0];
    }
    $parts[2]++;
    return implode('.', $parts);
}

function upd_write_version($root, $version, $commit = '')
{
    $path = $root . '/config/app_version.php';
    $content = "<?php\n// Versi aplikasi. Naik otomatis setiap Update Sistem berhasil.\nreturn "
        . var_export([
            'version' => (string) $version,
            'updated_at' => date('c'),
            'commit' => (string) $commit,
        ], true)
        . ";\n";

    $temporary = $path . '.tmp-' . bin2hex(random_bytes(4));
    if (@file_put_contents($temporary, $content, LOCK_EX) === false) {
        throw new RuntimeException('Versi sistem tidak dapat disimpan.');
    }
    @chmod($temporary, 0644);
    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('Versi sistem tidak dapat diperbarui.');
    }
}

function upd_http_get($url, $accept = '*/*', $timeout = 15)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'PestaSiaga-Updater/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: ' . $accept],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status < 200 || $status >= 300) {
            return null;
        }
        return (string) $body;
    }

    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return null;
    }

    $context = stream_context_create([
        'http' => [
            'timeout' => $timeout,
            'user_agent' => 'PestaSiaga-Updater/1.0',
            'header' => "Accept: " . $accept . "\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    return $body === false ? null : (string) $body;
}

function upd_latest_commit()
{
    $body = upd_http_get(
        'https://api.github.com/repos/dewecorp/pestasiaga/commits/main?per_page=1',
        'application/vnd.github.sha',
        10
    );
    if (!is_string($body)) {
        return null;
    }
    $sha = trim($body);
    return preg_match('/^[0-9a-f]{40}$/', $sha) ? $sha : null;
}

function upd_download_archive($zipPath)
{
    $url = upd_archive_url();

    if (function_exists('curl_init')) {
        $fp = @fopen($zipPath, 'wb');
        if (!$fp) {
            throw new RuntimeException('File sementara tidak dapat dibuat.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_USERAGENT => 'PestaSiaga-Updater/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/zip'],
        ]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if (!$ok || $status < 200 || $status >= 300) {
            @unlink($zipPath);
            throw new RuntimeException('Paket pembaruan gagal diunduh' . ($error !== '' ? ': ' . $error : ' (HTTP ' . $status . ')') . '.');
        }
        return;
    }

    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        throw new RuntimeException('Server tidak mendukung unduhan paket pembaruan.');
    }

    $context = stream_context_create([
        'http' => [
            'timeout' => 180,
            'user_agent' => 'PestaSiaga-Updater/1.0',
            'header' => "Accept: application/zip\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $data = @file_get_contents($url, false, $context);
    if ($data === false || strlen($data) < 1024) {
        @unlink($zipPath);
        throw new RuntimeException('Paket pembaruan gagal diunduh.');
    }
    if (@file_put_contents($zipPath, $data) === false) {
        @unlink($zipPath);
        throw new RuntimeException('Paket pembaruan gagal disimpan.');
    }
}

function upd_is_protected($relativePath)
{
    $protectedExact = [
        'config/koneksi.php',
        'config/app_version.php',
        '.htaccess',
        'assets/.htaccess',
        'admin/.htaccess',
        'admin/update_system.php',
        'deploy.bat',
        'debug',
        '.env',
    ];
    if (in_array($relativePath, $protectedExact, true)) {
        return true;
    }

    $protectedPrefixes = [
        '.git/',
        '.github/',
        'admin/backup_data/',
        'assets/images/',
        'debug/',
    ];
    foreach ($protectedPrefixes as $prefix) {
        if (strpos($relativePath, $prefix) === 0) {
            return true;
        }
    }

    if (preg_match('/\.(sql|zip|bat|bak|log|ini|env)$/i', $relativePath)) {
        return true;
    }

    return false;
}

ignore_user_abort(true);
@set_time_limit(300);

if (($_SESSION['level'] ?? '') !== 'admin') {
    http_response_code(401);
    upd_response(false, 'Sesi admin tidak valid. Silakan login ulang.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    upd_response(false, 'Metode permintaan tidak diizinkan.');
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    upd_response(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
}

if (!class_exists('ZipArchive')) {
    upd_response(false, 'Ekstensi ZIP tidak tersedia di server.');
}

$root = realpath(__DIR__ . '/..');
if ($root === false || !is_dir($root)) {
    upd_response(false, 'Folder aplikasi tidak ditemukan.');
}

$versionState = upd_version_state($root);
$latestCommit = upd_latest_commit();
if ($latestCommit !== null && $latestCommit !== '' && !empty($versionState['commit']) && hash_equals($versionState['commit'], $latestCommit)) {
    upd_response(true, 'Sistem sudah versi terbaru. Tidak ada pembaruan baru.', [
        'updated' => 0,
        'skipped' => 0,
        'unchanged' => 0,
        'version' => $versionState['version'],
    ]);
}

$tmpBase = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'pestasiaga_update_' . bin2hex(random_bytes(6));
$zipPath = $tmpBase . '.zip';
$backupDir = $tmpBase . '_backup';

try {
    upd_download_archive($zipPath);

    if (!is_file($zipPath) || filesize($zipPath) < 1024) {
        throw new RuntimeException('Paket pembaruan kosong atau tidak valid.');
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException('Paket pembaruan tidak dapat dibuka.');
    }

    if ($zip->numFiles < 1 || $zip->numFiles > 20000) {
        $zip->close();
        throw new RuntimeException('Jumlah file dalam paket tidak wajar.');
    }

    $prefix = '';
    $totalSize = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        $stat = $zip->statIndex($i);
        $totalSize += (int) ($stat['size'] ?? 0);
        if ($prefix === '' && $name !== '' && substr($name, -1) !== '/') {
            $slash = strpos($name, '/');
            if ($slash !== false) {
                $prefix = substr($name, 0, $slash + 1);
            }
        }
    }

    if ($prefix === '') {
        $zip->close();
        throw new RuntimeException('Struktur paket pembaruan tidak dikenali.');
    }
    if ($totalSize > 512 * 1024 * 1024) {
        $zip->close();
        throw new RuntimeException('Ukuran paket pembaruan terlalu besar.');
    }

    $files = [];
    $skipped = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        if ($entry === '' || substr($entry, -1) === '/' || strpos($entry, $prefix) !== 0) {
            continue;
        }

        $relative = ltrim(substr($entry, strlen($prefix)), '/');
        if ($relative === '' || strpos($relative, "\0") !== false) {
            continue;
        }

        $segments = explode('/', $relative);
        if (in_array('..', $segments, true) || in_array('.', $segments, true) || in_array('', $segments, true)) {
            $skipped++;
            continue;
        }

        if (upd_is_protected($relative)) {
            $skipped++;
            continue;
        }

        $files[$relative] = [
            'entry' => $entry,
            'index' => $i,
        ];
    }

    if (empty($files)) {
        $zip->close();
        throw new RuntimeException('Tidak ada file aplikasi yang dapat diperbarui.');
    }

    if (!is_dir($backupDir) && !@mkdir($backupDir, 0755, true)) {
        $zip->close();
        throw new RuntimeException('Folder cadangan sementara tidak dapat dibuat.');
    }

    $updated = 0;
    $unchanged = 0;
    $applied = [];
    $newVersion = upd_next_version($versionState['version']);

    try {
        foreach ($files as $relative => $meta) {
            $entry = $meta['entry'];
            $destination = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            $destinationDir = dirname($destination);
            if (!is_dir($destinationDir) && !@mkdir($destinationDir, 0755, true)) {
                throw new RuntimeException('Folder tujuan tidak dapat dibuat: ' . $relative);
            }

            if (is_file($destination)) {
                $stat = $zip->statIndex((int) $meta['index']);
                $zipSize = is_array($stat) ? (int) ($stat['size'] ?? -1) : -1;
                $zipCrc = is_array($stat) ? (int) ($stat['crc'] ?? -2) : -2;
                $localSize = @filesize($destination);

                if ($zipSize >= 0 && $localSize === $zipSize) {
                    $localHash = @hash_file('crc32b', $destination, true);
                    if ($localHash !== false) {
                        $localCrc = unpack('N', $localHash)[1];
                        if ($localCrc === $zipCrc) {
                            $unchanged++;
                            continue;
                        }
                    }
                }
            }

            $backupPath = $backupDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $backupParent = dirname($backupPath);
            if (!is_dir($backupParent) && !@mkdir($backupParent, 0755, true)) {
                throw new RuntimeException('Cadangan sementara tidak dapat dibuat: ' . $relative);
            }

            if (is_file($destination)) {
                if (!@copy($destination, $backupPath)) {
                    throw new RuntimeException('File lama tidak dapat dicadangkan: ' . $relative);
                }
            }
            $applied[] = $relative;

            $stream = $zip->getStream($entry);
            if (!$stream) {
                throw new RuntimeException('Isi paket tidak dapat dibaca: ' . $relative);
            }

            $tmpDestination = $destination . '.upd-' . bin2hex(random_bytes(4));
            $output = @fopen($tmpDestination, 'wb');
            if (!$output) {
                fclose($stream);
                throw new RuntimeException('File tujuan tidak dapat ditulis: ' . $relative);
            }

            $copied = stream_copy_to_stream($stream, $output);
            fclose($stream);
            fclose($output);

            if ($copied === false) {
                @unlink($tmpDestination);
                throw new RuntimeException('Gagal menyalin file: ' . $relative);
            }

            @chmod($tmpDestination, 0644);
            if (!@rename($tmpDestination, $destination)) {
                // Windows tidak selalu mengganti file yang sudah ada lewat rename.
                @unlink($destination);
                if (!@rename($tmpDestination, $destination)) {
                    @unlink($tmpDestination);
                    throw new RuntimeException('File tidak dapat diganti: ' . $relative);
                }
            }
            $updated++;
        }

        if ($updated > 0) {
            upd_write_version($root, $newVersion, $latestCommit ?? '');
        }
    } catch (Throwable $e) {
        foreach (array_reverse($applied) as $relative) {
            $destination = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $backupPath = $backupDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_file($backupPath)) {
                @copy($backupPath, $destination);
            } elseif (is_file($destination)) {
                @unlink($destination);
            }
        }
        $zip->close();
        upd_remove_dir($backupDir);
        @unlink($zipPath);
        throw new RuntimeException($e->getMessage() . ' Perubahan dibatalkan.');
    }

    $zip->close();
    upd_remove_dir($backupDir);
    @unlink($zipPath);
    clearstatcache(true);
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    if ($updated === 0) {
        if (!empty($latestCommit) && $latestCommit !== ($versionState['commit'] ?? '')) {
            upd_write_version($root, $versionState['version'], $latestCommit);
        }
        upd_response(true, 'Sistem sudah versi terbaru. Tidak ada file yang berubah.', [
            'updated' => $updated,
            'skipped' => $skipped,
            'unchanged' => $unchanged,
            'version' => $versionState['version'],
        ]);
    }

    upd_response(true, 'Sistem berhasil diperbarui ke versi ' . $newVersion . '. ' . $updated . ' file diterapkan.', [
        'updated' => $updated,
        'skipped' => $skipped,
        'unchanged' => $unchanged,
        'version' => $newVersion,
    ]);
} catch (Throwable $e) {
    @unlink($zipPath);
    upd_remove_dir($backupDir);
    upd_response(false, 'Update gagal: ' . $e->getMessage());
}
