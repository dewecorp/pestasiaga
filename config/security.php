<?php
/**
 * Central security helpers.
 * Include AFTER config/koneksi.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $secure,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Escape output for HTML context. */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize limited rich text from CKEditor.
 * Keeps basic formatting tags, removes scripts/events/unsafe URLs.
 */
function safe_html($html)
{
    $html = (string)$html;
    if (trim($html) === '') {
        return '';
    }

    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'h5' => [], 'h6' => [], 'blockquote' => [], 'span' => [], 'div' => [],
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    $previous = libxml_use_internal_errors(true);
    $doc = new DOMDocument('1.0', 'UTF-8');
    $loaded = $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div id="safe-html-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if (!$loaded || !$doc->documentElement) {
        return e(strip_tags($html));
    }

    $walk = function (DOMNode $node) use (&$walk, $allowed) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tag = strtolower($child->nodeName);
            if (!isset($allowed[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            for ($i = $child->attributes->length - 1; $i >= 0; $i--) {
                $attr = $child->attributes->item($i);
                if (!in_array(strtolower($attr->name), $allowed[$tag], true)) {
                    $child->removeAttribute($attr->name);
                }
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if ($href !== '' && !preg_match('#^(https?:|mailto:|/|\#)#i', $href)) {
                    $child->removeAttribute('href');
                }
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            $walk($child);
        }
    };

    $root = $doc->documentElement;
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

/** Get (or create) the per-session CSRF token. */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input field for a form. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** URL-safe token query string, e.g. for GET deletes. */
function csrf_query()
{
    return 'csrf_token=' . urlencode(csrf_token());
}

/** Validate a token (POST or GET). Dies on failure. */
function csrf_verify($token = null)
{
    $token = $token !== null ? $token : ($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token salah).');
    }
}

/** Require a logged-in session, optionally with a specific level. */
function require_login($level = null)
{
    if (empty($_SESSION['level'])) {
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/auth/login.php');
        exit;
    }
    if ($level !== null && $_SESSION['level'] !== $level) {
        http_response_code(403);
        die('Akses ditolak.');
    }
}

/** Require admin level. */
function require_admin()
{
    require_login('admin');
}

/**
 * Run a prepared statement.
 * Returns mysqli_stmt on success, false on failure.
 * For SELECT, caller fetches from the returned stmt.
 */
function db_exec($koneksi, $sql, $params = [])
{
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if (!empty($params)) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) {
                $types .= 'i';
            } elseif (is_float($p)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    return $stmt;
}

/** Fetch a single row as associative array. */
function db_one($koneksi, $sql, $params = [])
{
    $stmt = db_exec($koneksi, $sql, $params);
    if (!$stmt) {
        return null;
    }
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row;
}

/** Fetch all rows as associative array. */
function db_all($koneksi, $sql, $params = [])
{
    $rows = [];
    $stmt = db_exec($koneksi, $sql, $params);
    if (!$stmt) {
        return $rows;
    }
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $stmt->close();
    return $rows;
}

/** File path for per-IP+username login throttle state. */
function login_throttle_file($username)
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ps-login-' . hash('sha256', $ip . '|' . strtolower((string)$username)) . '.json';
}

/**
 * Check login throttle.
 * Returns ['blocked' => bool, 'retry' => seconds].
 */
function login_throttle_status($username, $max = 5, $window = 900)
{
    $file = login_throttle_file($username);
    if (!is_file($file)) {
        return ['blocked' => false, 'retry' => 0];
    }
    $data = json_decode((string)@file_get_contents($file), true);
    if (!is_array($data)) {
        @unlink($file);
        return ['blocked' => false, 'retry' => 0];
    }
    $first = (int)($data['first'] ?? 0);
    $count = (int)($data['count'] ?? 0);
    $now = time();
    if ($first <= 0 || $now - $first > $window) {
        @unlink($file);
        return ['blocked' => false, 'retry' => 0];
    }
    if ($count >= $max) {
        return ['blocked' => true, 'retry' => max(1, $window - ($now - $first))];
    }
    return ['blocked' => false, 'retry' => 0];
}

/** Record one failed login attempt. */
function login_record_failure($username, $window = 900)
{
    $file = login_throttle_file($username);
    $now = time();
    $data = ['first' => $now, 'count' => 1];
    if (is_file($file)) {
        $old = json_decode((string)@file_get_contents($file), true);
        if (is_array($old) && (int)($old['first'] ?? 0) > $now - $window) {
            $data = ['first' => (int)$old['first'], 'count' => (int)($old['count'] ?? 0) + 1];
        }
    }
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

/** Clear login failures after a successful login. */
function login_clear_failures($username)
{
    @unlink(login_throttle_file($username));
}

/** Strip directory components to prevent path traversal. */
function safe_basename($name)
{
    return basename(str_replace('\\', '/', (string)$name));
}

/**
 * Validate and store an uploaded image.
 * Returns the generated filename on success, or null on failure.
 */
function safe_upload($file, $destDir, $prefix, $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'])
{
    if (empty($file) || !isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return null;
    }
    $destDir = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($destDir) && !mkdir($destDir, 0755, true) && !is_dir($destDir)) {
        return null;
    }
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $destDir . $name)) {
        return null;
    }
    return $name;
}
