<?php
// Kiểm tra lại quyền, trạng thái và phiên từ database ở mỗi yêu cầu được bảo vệ.
ini_set('display_errors', '0');
require_once __DIR__ . '/db.php';

function planme_current_user(PDO $pdo): ?array
{
    $session = $_SESSION['planme_user'] ?? null;
    if (!is_array($session)) return null;
    if (!isset($session['phien_ban_phien']) || !isset($session['vai_tro'])) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $id = filter_var($session['id'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    if (!$id) { $_SESSION = []; return null; }
    $stmt = $pdo->prepare('SELECT id, ho_ten, email, vai_tro, trang_thai, phien_ban_phien FROM nguoi_dung WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || $user['trang_thai'] !== 'hoat_dong'
        || !in_array($user['vai_tro'], ['user', 'admin'], true)
        || $session['vai_tro'] !== $user['vai_tro']
        || (int)$session['phien_ban_phien'] !== (int)$user['phien_ban_phien']) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['planme_user'] = [
        'id' => (int)$user['id'], 'ho_ten' => $user['ho_ten'], 'email' => $user['email'],
        'vai_tro' => $user['vai_tro'], 'phien_ban_phien' => (int)$user['phien_ban_phien'],
    ];
    return $_SESSION['planme_user'];
}

function planme_require_user(PDO $pdo): void
{
    header('Cache-Control: private, no-store');
    $user = planme_current_user($pdo);
    if (!$user) { header('Location: dang-nhap.php'); exit; }
    if ($user['vai_tro'] === 'admin') { header('Location: admin/index.php'); exit; }
}

function planme_require_admin(PDO $pdo): array
{
    $user = planme_current_user($pdo);
    if (!$user) { header('Location: ../dang-nhap.php'); exit; }
    if ($user['vai_tro'] !== 'admin') {
        http_response_code(403); exit('Bạn không có quyền quản trị PlanMe.');
    }
    return $user;
}
