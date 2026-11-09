
<?php
// ==========================================
// PLANME - ĐĂNG XUẤT TÀI KHOẢN
// ==========================================

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

// Chỉ cho phép đăng xuất qua POST
if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
) {
    header('Location: dang-nhap.php');
    exit;
}

// ==========================================
// 1. KIỂM TRA CSRF TOKEN
// ==========================================

$sentToken = (string) (
    $_POST['csrf_token'] ?? ''
);

$savedToken = (string) (
    $_SESSION['planme_logout_csrf'] ?? ''
);

if (
    $savedToken === ''
    || !hash_equals($savedToken, $sentToken)
) {

    http_response_code(403);

    exit('Yêu cầu đăng xuất không hợp lệ.');
}

// ==========================================
// 2. XÓA THÔNG TIN PHIÊN
// ==========================================

$_SESSION = [];

// Xóa cookie phiên đăng nhập
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// Hủy Session
session_destroy();

// ==========================================
// 3. CHUYỂN VỀ TRANG ĐĂNG NHẬP
// ==========================================

header(
    'Location: dang-nhap.php?logged_out=1',
    true,
    303
);

exit;
