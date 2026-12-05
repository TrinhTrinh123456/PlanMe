
<?php
// ==========================================
// PLANME - TRANG TAI KHOAN
// PHP + MYSQL + SESSION
// ==========================================

session_start();
require_once __DIR__ . '/config/phan-quyen.php';
planme_require_user($pdo);

// ==========================================
// 1. KIEM TRA DANG NHAP
// ==========================================

if (empty($_SESSION['planme_user']['id'])) {
    header('Location: dang-nhap.php');
    exit;
}

$userId = filter_var(
    $_SESSION['planme_user']['id'],
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false) {
    header('Location: dang-nhap.php');
    exit;
}

// Ket noi database
require_once __DIR__ . '/config/db.php';

// Chong XSS khi hien thi HTML
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function lengthOf(string $text): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($text, 'UTF-8')
        : strlen($text);
}

// Tao token bao ve form
if (empty($_SESSION['planme_profile_csrf'])) {
    $_SESSION['planme_profile_csrf'] =
        bin2hex(random_bytes(32));
}

$csrf = $_SESSION['planme_profile_csrf'];

$error = '';

$success = isset($_GET['updated'])
    && $_GET['updated'] === '1';

// ==========================================
// 2. LAY THONG TIN TAI KHOAN TU MYSQL
// ==========================================

try {
    $stmt = $pdo->prepare(
        'SELECT id, ho_ten, email
         FROM nguoi_dung
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        ':id' => $userId
    ]);

    $account = $stmt->fetch();

} catch (PDOException $ex) {

    error_log(
        'PlanMe tai-khoan read: ' .
        $ex->getMessage()
    );

    http_response_code(500);

    exit('Không thể tải thông tin tài khoản.');
}

// Tai khoan da bi xoa khoi database
if (!$account) {
    unset($_SESSION['planme_user']);

    header('Location: dang-nhap.php');
    exit;
}

$formName = $account['ho_ten'];
$formEmail = $account['email'];

// ==========================================
// 3. XU LY FORM POST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    // Kiem tra CSRF
    if (
        !is_string($token) ||
        !hash_equals($csrf, $token)
    ) {

        $error =
            'Phiên thao tác không hợp lệ. ' .
            'Hãy tải lại trang và thử lại.';

    } elseif ($action === 'logout') {

        // ==================================
        // 4. DANG XUAT
        // ==================================

        $_SESSION = [];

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
                    'samesite' =>
                        $params['samesite'] ?? 'Lax'
                ]
            );
        }

        session_destroy();

        header(
            'Location: dang-nhap.php?logged_out=1'
        );

        exit;

    } elseif ($action === 'update') {

        // ==================================
        // 5. CAP NHAT HO SO
        // ==================================

        $formName = is_string(
            $_POST['ho_ten'] ?? null
        )
            ? trim($_POST['ho_ten'])
            : '';

        $formEmail = is_string(
            $_POST['email'] ?? null
        )
            ? trim($_POST['email'])
            : '';

        // Kiem tra ho ten
        if (
            lengthOf($formName) < 2 ||
            lengthOf($formName) > 100
        ) {

            $error =
                'Họ và tên phải từ 2 đến 100 ký tự.';

        } elseif (
            strlen($formEmail) > 191 ||
            !filter_var(
                $formEmail,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $error = 'Địa chỉ email không hợp lệ.';

        } else {

            try {

                // Kiem tra email da ton tai chua
                $check = $pdo->prepare(
                    'SELECT id
                     FROM nguoi_dung
                     WHERE email = :email
                       AND id <> :id
                     LIMIT 1'
                );

                $check->execute([
                    ':email' => $formEmail,
                    ':id' => $userId
                ]);

                if ($check->fetch()) {

                    $error =
                        'Email này đã được tài khoản ' .
                        'khác sử dụng.';

                } else {

                    // Đổi email và thu hồi các liên kết đặt lại mật khẩu trong cùng giao dịch.
                    $pdo->beginTransaction();
                    $current = $pdo->prepare('SELECT email FROM nguoi_dung WHERE id = :id FOR UPDATE');
                    $current->execute([':id' => $userId]);
                    $previousEmail = $current->fetchColumn();
                    if ($previousEmail === false) throw new RuntimeException('Account missing');
                    // Luu vao MySQL
                    $update = $pdo->prepare(
                        'UPDATE nguoi_dung
                         SET
                             ho_ten = :name,
                             email = :email
                         WHERE id = :id'
                    );

                    $update->execute([
                        ':name' => $formName,
                        ':email' => $formEmail,
                        ':id' => $userId
                    ]);

                    if ($previousEmail !== $formEmail) {
                        $revoke = $pdo->prepare('UPDATE dat_lai_mat_khau SET da_su_dung = 1 WHERE nguoi_dung_id = :id AND da_su_dung = 0');
                        $revoke->execute([':id' => $userId]);
                    }
                    $pdo->commit();

                    // Dong bo PHP Session
                    $_SESSION['planme_user']['ho_ten'] =
                        $formName;

                    $_SESSION['planme_user']['email'] =
                        $formEmail;

                    header(
                        'Location: tai-khoan.php?updated=1'
                    );

                    exit;
                }

            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();

                error_log(
                    'PlanMe tai-khoan update: ' .
                    $ex->getMessage()
                );

                $error = $ex->getCode() === '23000'
                    ? 'Email này đã được tài khoản khác sử dụng.'
                    : 'Không thể cập nhật tài khoản lúc này.';
            }
        }

    } else {

        $error = 'Thao tác không hợp lệ.';
    }
}

// ==========================================
// 6. CHU CAI DAI DIEN
// ==========================================

$matches = [];

preg_match(
    '/^./u',
    $account['ho_ten'],
    $matches
);

$avatar = $matches[0] ?? 'U';

if (function_exists('mb_strtoupper')) {
    $avatar = mb_strtoupper(
        $avatar,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Xem và cập nhật thông tin tài khoản cá nhân trên PlanMe.">

    <title>Tài khoản của tôi | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="dashboard-page account-page">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="dashboard-sidebar">

            <a href="index.html" class="site-logo">
                <img src="images/logo-planme.png"
                     alt="PlanMe - Trang chủ">
            </a>

            <p class="dashboard-menu-label">
                MENU CHÍNH
            </p>

            <nav class="dashboard-nav"
                 aria-label="Điều hướng chính">

                <ul>
                    <li>
                        <a href="dashboard.php">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10 12 3l9 7v10H3z M9 20v-7h6v7"/></svg> Tổng quan
                        </a>
                    </li>

                    <li>
                        <a href="lich-cua-toi.php">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg> Lịch của tôi
                        </a>
                    </li>

                    <li>
                        <a href="cong-viec.php">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg> Công việc
                        </a>
                    </li>

                    <li>
                        <a href="tai-khoan.php"
                           class="active"
                           aria-current="page">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg> Tài khoản
                        </a>
                    </li>
                </ul>

            </nav>

        </aside>

        <!-- NOI DUNG BEN PHAI -->
        <div class="dashboard-content">

            <!-- TOPBAR -->
            <header class="dashboard-topbar">

                <div>
                    <h2>PlanMe</h2>

                    <p>
                        Quản lý thông tin tài khoản cá nhân
                    </p>
                </div>

                <a href="tai-khoan.php"
                   class="account-top-link">

                    <span class="account-top-avatar">
                        <?= e($avatar) ?>
                    </span>

                    Tài khoản của tôi

                </a>

            </header>

            <main class="dashboard-main account-main">

                <!-- LOI CHAO -->
                <section class="account-hero">

                    <span class="account-eyebrow">
                        HỒ SƠ CÁ NHÂN
                    </span>

                    <h1>Tài khoản của tôi</h1>

                    <p>
                        Xem và cập nhật thông tin
                        tài khoản để quản lý
                        PlanMe thuận tiện hơn.
                    </p>

                </section>

                <!-- THONG BAO -->
                <?php if ($success): ?>

                    <p role="status"
                       style="
                           padding: 12px 16px;
                           background: #e7f6f1;
                           color: #276a54;
                           border-radius: 12px;
                       ">

                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg> Đã cập nhật thông tin
                        tài khoản thành công!

                    </p>

                <?php endif; ?>

                <?php if ($error !== ''): ?>

                    <p role="alert"
                       style="
                           padding: 12px 16px;
                           background: #fff0ef;
                           color: #9b3535;
                           border-radius: 12px;
                       ">

                        <?= e($error) ?>

                    </p>

                <?php endif; ?>

                <!-- HO SO CA NHAN -->
                <section class="account-profile-card">

                    <div class="account-profile-header">

                        <div class="account-avatar">
                            <?= e($avatar) ?>
                        </div>

                        <div>
                            <h2>
                                <?= e($account['ho_ten']) ?>
                            </h2>

                            <p>Tài khoản PlanMe</p>
                        </div>

                        <span class="account-status">
                            Hồ sơ cá nhân
                        </span>

                    </div>

                    <div class="account-info-grid">

                        <div class="account-info-item">

                            <span class="account-info-icon">
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                            </span>

                            <div>
                                <small>Họ và tên</small>

                                <strong>
                                    <?= e($account['ho_ten']) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="account-info-item">

                            <span class="account-info-icon">
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></svg>
                            </span>

                            <div>
                                <small>Địa chỉ email</small>

                                <strong>
                                    <?= e($account['email']) ?>
                                </strong>
                            </div>

                        </div>

                    </div>

                </section>

                <!-- CHINH SUA THONG TIN -->
                <section class="account-edit-card">

                    <div class="account-section-heading">

                        <div>

                            <span class="account-eyebrow">
                                CẬP NHẬT HỒ SƠ
                            </span>

                            <h2>Chỉnh sửa thông tin</h2>

                            <p>
                                Thay đổi họ tên và
                                địa chỉ email của bạn.
                            </p>

                        </div>

                    </div>

                    <form
                        action="tai-khoan.php"
                        method="post"
                        class="account-form">

                        <input
                            type="hidden"
                            name="action"
                            value="update">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrf) ?>">

                        <div class="account-form-grid">

                            <div class="account-field">

                                <label for="ho-ten">
                                    Họ và tên
                                </label>

                                <input
                                    type="text"
                                    id="ho-ten"
                                    name="ho_ten"
                                    value="<?= e($formName) ?>"
                                    minlength="2"
                                    maxlength="100"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                            <div class="account-field">

                                <label for="email">
                                    Địa chỉ email
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= e($formEmail) ?>"
                                    maxlength="191"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                        </div>

                        <div class="account-form-actions">

                            <button type="submit">
                                Lưu thay đổi
                            </button>

                            <button type="reset">
                                Nhập lại
                            </button>

                        </div>

                    </form>

                </section>

                <!-- CAC THAO TAC KHAC -->
                <div class="account-bottom-grid">

                    <section class="account-action-card">

                        <span class="account-eyebrow">
                            TIẾP TỤC SỬ DỤNG
                        </span>

                        <h2>Khám phá PlanMe</h2>

                        <p>
                            Tiếp tục theo dõi lịch trình
                            và công việc của bạn.
                        </p>

                        <div class="account-quick-links">

                            <a href="lich-cua-toi.php">
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg> Xem lịch của tôi <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                            </a>

                            <a href="cong-viec.php">
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg> Quản lý công việc <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                            </a>

                        </div>

                    </section>

                    <!-- DANG XUAT -->
                    <section class="account-logout-card">

                        <span class="account-eyebrow">
                            BẢO MẬT TÀI KHOẢN
                        </span>

                        <h2>Đăng xuất</h2>

                        <p>
                            Đăng xuất khi hoàn thành
                            công việc để bảo vệ
                            tài khoản cá nhân.
                        </p>

                        <form
                            action="tai-khoan.php"
                            method="post">

                            <input
                                type="hidden"
                                name="action"
                                value="logout">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($csrf) ?>">

                            <button
                                type="submit"
                                class="account-logout-btn">

                                Đăng xuất

                            </button>

                        </form>

                        <small>
                            Bạn sẽ được đưa về
                            trang đăng nhập.
                        </small>

                    </section>

                </div>

            </main>

            <!-- FOOTER -->
            <footer class="dashboard-footer">

                &copy; 2026 PlanMe.
                Website quản lý lịch cá nhân.

            </footer>

        </div>

    </div>

</body>
</html>
