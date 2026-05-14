<?php
declare(strict_types=1);

function base_url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');
    return $base === '' ? '/' . $path : $base . '/' . $path;
}

function redirect(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function sanitize(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }

    return null;
}

function random_token(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

function ensure_upload_dir(): void
{
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
}

function upload_file(string $inputName, array $allowedTypes, array $allowedExtensions, string $subDir): ?string
{
    if (empty($_FILES[$inputName]['name'])) {
        return null;
    }

    if ($_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }

    if ($_FILES[$inputName]['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File size exceeds limit.');
    }

    $tmpName = $_FILES[$inputName]['tmp_name'];
    $mimeType = mime_content_type($tmpName);
    $ext = strtolower(pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION));

    if (!in_array($mimeType, $allowedTypes, true)) {
        throw new RuntimeException('Unsupported file type.');
    }

    if ($allowedExtensions && !in_array($ext, $allowedExtensions, true)) {
        throw new RuntimeException('Unsupported file extension.');
    }

    if (str_starts_with($mimeType, 'image/') && !getimagesize($tmpName)) {
        throw new RuntimeException('Invalid image file.');
    }

    ensure_upload_dir();
    $safeDir = trim($subDir, '/');
    $targetDir = rtrim(UPLOAD_DIR, '/') . '/' . $safeDir;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $filename = uniqid('upload_', true) . '.' . $ext;
    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $targetPath)) {
        throw new RuntimeException('Failed to save upload.');
    }

    return 'assets/uploads/' . $safeDir . '/' . $filename;
}

function client_ip(): string
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function password_errors(string $password): array
{
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must include an uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must include a lowercase letter.';
    }
    if (!preg_match('/\d/', $password)) {
        $errors[] = 'Password must include a number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must include a symbol.';
    }
    return $errors;
}

function log_audit(?int $userId, string $action, ?string $detail = null): void
{
    $stmt = db()->prepare('INSERT INTO audit_logs (user_id, action, detail, ip_address) VALUES (?, ?, ?, ?)');
    $ip = client_ip();
    $stmt->bind_param('isss', $userId, $action, $detail, $ip);
    $stmt->execute();
}

function record_login_attempt(string $email, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)');
    $ip = client_ip();
    $flag = $success ? 1 : 0;
    $stmt->bind_param('ssi', $email, $ip, $flag);
    $stmt->execute();
}

function is_rate_limited(string $email): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) AS total FROM login_attempts WHERE email = ? AND ip_address = ? AND success = 0 AND created_at >= (NOW() - INTERVAL ? MINUTE)');
    $ip = client_ip();
    $window = LOGIN_WINDOW_MINUTES;
    $stmt->bind_param('ssi', $email, $ip, $window);
    $stmt->execute();
    $count = (int) $stmt->get_result()->fetch_assoc()['total'];
    return $count >= LOGIN_MAX_ATTEMPTS;
}

function clear_login_attempts(string $email): void
{
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?');
    $ip = client_ip();
    $stmt->bind_param('ss', $email, $ip);
    $stmt->execute();
}

function paginate_links(int $total, int $perPage, int $page, string $basePath, array $params = []): string
{
    $pages = (int) ceil(max($total, 1) / $perPage);
    if ($pages <= 1) {
        return '';
    }

    $html = '<nav><ul class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $params['page'] = $i;
        $url = $basePath . '?' . http_build_query($params);
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $url . '">' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}
