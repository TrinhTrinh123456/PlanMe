<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['planme_admin_csrf'], $token)) { http_response_code(403); exit('Yêu cầu không hợp lệ.'); }
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $action = $_POST['action'] ?? '';
    if (!$id || !in_array($action, ['lock','unlock'], true) || $id === (int)$admin['id']) { http_response_code(400); exit('Thao tác không hợp lệ.'); }
    $status = $action === 'lock' ? 'bi_khoa' : 'hoat_dong';
    $oldStatus = $action === 'lock' ? 'hoat_dong' : 'bi_khoa';
    $stmt = $pdo->prepare("UPDATE nguoi_dung SET trang_thai = :status, phien_ban_phien = phien_ban_phien + 1 WHERE id = :id AND vai_tro = 'user' AND trang_thai = :old_status");
    $stmt->execute([':status'=>$status, ':id'=>$id, ':old_status'=>$oldStatus]);
    $_SESSION['planme_admin_notice'] = $stmt->rowCount() === 1 ? 'Đã cập nhật trạng thái tài khoản.' : 'Không có tài khoản người dùng phù hợp để cập nhật.';
    header('Location: nguoi-dung.php', true, 303); exit;
}
$notice = $_SESSION['planme_admin_notice'] ?? ''; unset($_SESSION['planme_admin_notice']);
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (strlen($q) > 191) $q = '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1;
$where = "WHERE vai_tro = 'user'";
$params = [];
if ($q !== '') { $where .= ' AND (LOCATE(:name, ho_ten) > 0 OR LOCATE(:email, email) > 0)'; $params = [':name'=>$q, ':email'=>$q]; }
$stmt = $pdo->prepare("SELECT COUNT(*) FROM nguoi_dung $where"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $pages = max(1, (int)ceil($total / 25)); $page = min($page, $pages); $offset = ($page - 1)*25;
$stmt = $pdo->prepare("SELECT id, ho_ten, email, ngay_tao, lan_dang_nhap_cuoi, trang_thai FROM nguoi_dung $where ORDER BY id DESC LIMIT 25 OFFSET $offset"); $stmt->execute($params); $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
admin_header('Quản lý người dùng', 'users', $admin);
?>
<p class="muted">Tìm kiếm tài khoản, khóa và mở khóa quyền truy cập.</p>
<?php if ($notice !== ''): ?><p class="notice" role="status"><?= admin_h($notice) ?></p><?php endif; ?>
<section class="card"><form class="search" method="get"><label for="q">Tìm theo họ tên hoặc email</label><div><input id="q" name="q" maxlength="191" value="<?= admin_h($q) ?>" placeholder="Nhập tên hoặc email"><button><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg> Tìm kiếm</button><a class="secondary button" href="nguoi-dung.php">Xóa lọc</a></div></form><p class="muted"><?= admin_h($total) ?> tài khoản phù hợp</p>
<div class="table-wrap"><table><thead><tr><th>Họ tên</th><th>Email</th><th>Ngày đăng ký</th><th>Đăng nhập gần nhất (GMT+7)</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($users as $u): $locked = $u['trang_thai'] === 'bi_khoa'; ?><tr><td><?= admin_h($u['ho_ten']) ?></td><td><?= admin_h($u['email']) ?></td><td><?= admin_h($u['ngay_tao']) ?></td><td><?= admin_h($u['lan_dang_nhap_cuoi'] ?? 'Chưa ghi nhận') ?></td><td><span class="status <?= $locked ? 'locked' : '' ?>"><?= $locked ? 'Bị khóa' : 'Hoạt động' ?></span></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?= admin_h($_SESSION['planme_admin_csrf']) ?>"><input type="hidden" name="id" value="<?= admin_h($u['id']) ?>"><input type="hidden" name="action" value="<?= $locked ? 'unlock' : 'lock' ?>"><button class="<?= $locked ? 'secondary' : 'danger' ?>" type="submit"><?php if ($locked): ?><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0m-4 7v3"/></svg> Mở khóa<?php else: ?><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></svg> Khóa<?php endif; ?></button></form></td></tr><?php endforeach; ?>
<?php if (!$users): ?><tr><td colspan="6">Không tìm thấy người dùng.</td></tr><?php endif; ?>
</tbody></table></div><div class="pagination"><?php if ($page > 1): ?><a href="?<?= admin_h(http_build_query(['q'=>$q,'page'=>$page-1])) ?>"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6-6 6 6 6"/></svg> Trước</a><?php endif; ?><span>Trang <?= $page ?> / <?= $pages ?></span><?php if ($page < $pages): ?><a href="?<?= admin_h(http_build_query(['q'=>$q,'page'=>$page+1])) ?>">Sau <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></a><?php endif; ?></div></section>
<?php admin_footer(); ?>
