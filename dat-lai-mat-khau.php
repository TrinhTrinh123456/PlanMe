<?php
require_once __DIR__ . '/config/reset-auth.php';
if (array_key_exists('token', $_GET)) {
    $token = is_string($_GET['token']) ? $_GET['token'] : '';
    unset($_SESSION['planme_reset_hash']);
    if (preg_match('/\A[a-f0-9]{64}\z/', $token)) $_SESSION['planme_reset_hash'] = hash('sha256', $token);
    header('Location: dat-lai-mat-khau.php', true, 303); exit;
}
$error = ''; $valid = false;
$hash = $_SESSION['planme_reset_hash'] ?? '';
try {
    $valid = reset_mail_ready($resetConfig) && is_string($hash) && preg_match('/\A[a-f0-9]{64}\z/', $hash) && reset_token_user($pdo, $hash) !== null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $valid) {
        $password = reset_post('mat-khau'); $confirmation = reset_post('xac-nhan');
        if (!reset_check_csrf()) { http_response_code(403); $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.'; }
        elseif (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) $error = 'Mật khẩu không hợp lệ. Hãy dùng mật khẩu từ 8 đến 72 byte.';
        elseif ($password !== $confirmation) $error = 'Mật khẩu xác nhận không khớp.';
        elseif (reset_change($pdo, $hash, $password)) {
            $_SESSION = []; session_regenerate_id(true);
            $_SESSION['planme_reset_success'] = true;
            header('Location: dang-nhap.php', true, 303); exit;
        } else { $valid = false; unset($_SESSION['planme_reset_hash']); }
    }
} catch (Throwable $e) { error_log('PlanMe password reset: validation or update failed.'); $error = 'Không thể xử lý yêu cầu lúc này. Vui lòng thử lại.'; $valid = false; }
reset_header('Đặt lại mật khẩu');
?>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= reset_h($error) ?></p><?php endif; ?>
<?php if ($valid): ?>
<p>Nhập mật khẩu mới cho tài khoản của bạn.</p><form method="post"><input type="hidden" name="csrf_token" value="<?= reset_h(reset_csrf()) ?>"><label for="mat-khau">Mật khẩu mới</label><input id="mat-khau" name="mat-khau" type="password" minlength="8" maxlength="72" autocomplete="new-password" required><label for="xac-nhan">Xác nhận mật khẩu</label><input id="xac-nhan" name="xac-nhan" type="password" minlength="8" maxlength="72" autocomplete="new-password" required><button type="submit"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="5"/><path d="m12 12 9 9m-5-5 3-3m0 6 3-3"/></svg> Cập nhật mật khẩu</button></form>
<?php else: ?><p class="notice">Liên kết không hợp lệ, đã hết hạn hoặc không còn sử dụng được.</p><p><a href="quen-mat-khau.php">Yêu cầu liên kết mới</a></p><?php endif; ?>
<p><a href="dang-nhap.php"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6-6 6 6 6"/></svg> Quay lại đăng nhập</a></p>
<?php reset_footer(); ?>
