<?php
require_once __DIR__ . '/config/reset-auth.php';
$ready = reset_mail_ready($resetConfig);
$notice = ''; $error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!reset_check_csrf()) { http_response_code(403); $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang.'; }
    elseif (!$ready) { $error = 'Dịch vụ khôi phục qua email hiện chưa khả dụng.'; }
    else {
        $email = strtolower(trim(reset_post('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) $error = 'Vui lòng nhập email hợp lệ.';
        else {
            if (time() - (int)($_SESSION['planme_reset_last_request'] ?? 0) >= 30) {
                $_SESSION['planme_reset_last_request'] = time();
                reset_issue($pdo, $resetConfig, $email);
            }
            $notice = 'Nếu email thuộc tài khoản người dùng đủ điều kiện, bạn sẽ nhận được hướng dẫn đặt lại mật khẩu. Vui lòng kiểm tra hộp thư đến và thư rác.';
        }
    }
}
reset_header('Quên mật khẩu');
?>
<p>Nhập địa chỉ email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>
<?php if ($notice !== ''): ?><p class="notice" role="status"><?= reset_h($notice) ?></p><?php endif; ?>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= reset_h($error) ?></p><?php endif; ?>
<?php if ($ready): ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= reset_h(reset_csrf()) ?>"><label for="email">Địa chỉ email</label><input id="email" name="email" type="email" maxlength="191" autocomplete="email" required><button type="submit"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></svg> Gửi liên kết đặt lại mật khẩu</button></form>
<?php else: ?><p class="notice">Dịch vụ khôi phục qua email hiện chưa khả dụng.</p><?php endif; ?>
<p><a href="dang-nhap.php"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6-6 6 6 6"/></svg> Quay lại đăng nhập</a></p>
<?php reset_footer(); ?>
