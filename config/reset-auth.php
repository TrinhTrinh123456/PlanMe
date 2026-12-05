<?php
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly'=>true, 'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/db.php';
$resetConfig = require __DIR__ . '/reset-mail.php';
$localConfig = __DIR__ . '/reset-mail.local.php';
if (is_file($localConfig)) $resetConfig = array_replace($resetConfig, require $localConfig);
function reset_h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function reset_post(string $key): string { return is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
function reset_csrf(): string {
    if (empty($_SESSION['planme_reset_csrf'])) $_SESSION['planme_reset_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['planme_reset_csrf'];
}
function reset_check_csrf(): bool { return hash_equals(reset_csrf(), reset_post('csrf_token')); }
function reset_mail_ready(array $config): bool {
    $url = $config['base_url'] ?? '';
    $from = $config['from'] ?? '';
    return ($config['enabled'] ?? false) === true && function_exists('mail') && is_string($url) && is_string($from)
        && (preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[0-9]+)?(?:/[a-zA-Z0-9_-]+)*\z~', $url) || $url === 'http://127.0.0.1:8000')
        && filter_var($from, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $from);
}
// SMTP trực tiếp chỉ dùng với Mailpit trên localhost khi bật chế độ kiểm thử.
function reset_mailpit_send(string $email, string $body): bool {
    $socket = @stream_socket_client('tcp://127.0.0.1:1025', $errno, $errstr, 3);
    if (!$socket) return false;
    stream_set_timeout($socket, 3);
    $reply = static function (int $expected) use ($socket): bool {
        for ($i = 0; $i < 30; $i++) {
            $line = fgets($socket, 2048);
            if ($line === false || !preg_match('/\A([0-9]{3})([ -])/', $line, $m)) return false;
            if ((int)$m[1] !== $expected) return false;
            if ($m[2] === ' ') return true;
        }
        return false;
    };
    $write = static function (string $data) use ($socket): bool {
        while ($data !== '') {
            $n = @fwrite($socket, $data);
            if ($n === false || $n === 0) return false;
            $data = substr($data, $n);
        }
        return true;
    };
    try {
        if (!$reply(220) || !$write("EHLO localhost\r\n") || !$reply(250)
            || !$write("MAIL FROM:<planme@example.test>\r\n") || !$reply(250)
            || !$write("RCPT TO:<" . $email . ">\r\n") || !$reply(250)
            || !$write("DATA\r\n") || !$reply(354)) return false;
        $message = "From: planme@example.test\r\nTo: " . $email . "\r\n"
            . "Subject: PlanMe - Dat lai mat khau\r\nDate: " . gmdate('D, d M Y H:i:s') . " +0000\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . $body;
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message);
        if (!$write(rtrim($message, "\r\n") . "\r\n.\r\n") || !$reply(250)) return false;
        $write("QUIT\r\n");
        return true;
    } finally {
        fclose($socket);
    }
}
function reset_send(array $config, string $email, string $token): bool {
    if (!reset_mail_ready($config) || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) return false;
    $url = $config['base_url'] . '/dat-lai-mat-khau.php?token=' . rawurlencode($token);
    $body = "Ban da yeu cau dat lai mat khau PlanMe.\r\n\r\n" . $url . "\r\n\r\nLien ket het han sau 15 phut. Neu ban khong yeu cau, hay bo qua thu nay.\r\n";
    if (getenv('PLANME_RESET_TRANSPORT') === 'mailpit') {
        if (PHP_SAPI !== 'cli-server' || $config['base_url'] !== 'http://127.0.0.1:8000') return false;
        return reset_mailpit_send($email, $body);
    }
    return @mail($email, 'PlanMe - Dat lai mat khau', $body, ['From'=>$config['from'], 'Content-Type'=>'text/plain; charset=UTF-8']);
}
function reset_issue(PDO $pdo, array $config, string $email): void {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id, email FROM nguoi_dung WHERE email = ? AND vai_tro = 'user' AND trang_thai = 'hoat_dong' FOR UPDATE");
        $stmt->execute([$email]); $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) { $pdo->commit(); return; }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM dat_lai_mat_khau WHERE nguoi_dung_id = ? AND ngay_tao >= CURRENT_TIMESTAMP - INTERVAL 1 HOUR');
        $stmt->execute([$user['id']]); $count = (int)$stmt->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM dat_lai_mat_khau WHERE nguoi_dung_id = ? AND ngay_tao >= CURRENT_TIMESTAMP - INTERVAL 1 MINUTE');
        $stmt->execute([$user['id']]);
        if ($count >= 5 || (int)$stmt->fetchColumn() > 0) { $pdo->commit(); return; }
        $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
        $stmt = $pdo->prepare('INSERT INTO dat_lai_mat_khau (nguoi_dung_id, token_hash, het_han) VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 15 MINUTE)');
        $stmt->execute([$user['id'], $hash]); $pdo->commit();
        // Không giữ khóa database trong thời gian gửi thư.
        if (!reset_send($config, $user['email'], $token)) {
            $stmt = $pdo->prepare('UPDATE dat_lai_mat_khau SET da_su_dung = 1 WHERE token_hash = ?'); $stmt->execute([$hash]);
            error_log('PlanMe password reset: mail submission failed.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('PlanMe password reset: request failed.');
    }
}
function reset_token_user(PDO $pdo, string $hash): ?array {
    $stmt = $pdo->prepare("SELECT r.nguoi_dung_id FROM dat_lai_mat_khau r JOIN nguoi_dung u ON u.id = r.nguoi_dung_id WHERE r.token_hash = ? AND r.da_su_dung = 0 AND r.het_han > UTC_TIMESTAMP() AND u.vai_tro = 'user' AND u.trang_thai = 'hoat_dong'");
    $stmt->execute([$hash]); $user = $stmt->fetch(PDO::FETCH_ASSOC); return $user ?: null;
}
function reset_change(PDO $pdo, string $hash, string $password): bool {
    $candidate = reset_token_user($pdo, $hash);
    if (!$candidate) return false;
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        // Thứ tự khóa giống reset_issue: tài khoản trước, token sau.
        $stmt = $pdo->prepare("SELECT id FROM nguoi_dung WHERE id = ? AND vai_tro = 'user' AND trang_thai = 'hoat_dong' FOR UPDATE");
        $stmt->execute([$candidate['nguoi_dung_id']]);
        if (!$stmt->fetchColumn()) { $pdo->rollBack(); return false; }
        $stmt = $pdo->prepare('SELECT id FROM dat_lai_mat_khau WHERE token_hash = ? AND nguoi_dung_id = ? AND da_su_dung = 0 AND het_han > UTC_TIMESTAMP() FOR UPDATE');
        $stmt->execute([$hash, $candidate['nguoi_dung_id']]);
        if (!$stmt->fetchColumn()) { $pdo->rollBack(); return false; }
        $stmt = $pdo->prepare('UPDATE nguoi_dung SET mat_khau_hash = ?, phien_ban_phien = phien_ban_phien + 1 WHERE id = ?');
        $stmt->execute([$newHash, $candidate['nguoi_dung_id']]);
        $stmt = $pdo->prepare('UPDATE dat_lai_mat_khau SET da_su_dung = 1 WHERE nguoi_dung_id = ? AND da_su_dung = 0');
        $stmt->execute([$candidate['nguoi_dung_id']]); $pdo->commit(); return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack(); throw $e;
    }
}
function reset_header(string $title): void { ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title><?= reset_h($title) ?> | PlanMe</title><link rel="stylesheet" href="css/reset.css"></head><body><main><a href="index.html"><img src="images/logo-planme.png" alt="PlanMe"></a><h1><?= reset_h($title) ?></h1>
<?php }
function reset_footer(): void { ?></main></body></html><?php }
