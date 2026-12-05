
<?php
// ==========================================
// PLANME - ĐĂNG NHẬP PHP + MYSQL
// CÓ CHỨC NĂNG HIỆN / ẨN MẬT KHẨU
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

require_once __DIR__ . '/config/db.php';

// Hiển thị dữ liệu an toàn trong HTML
function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$error = '';
$email = '';
$resetSuccess = !empty($_SESSION['planme_reset_success']);
unset($_SESSION['planme_reset_success']);

require_once __DIR__ . '/config/phan-quyen.php';
$currentUser = planme_current_user($pdo);
$loggedIn = $currentUser !== null;
header('Cache-Control: private, no-store');
if ($loggedIn) {
    header('Location: ' . ($currentUser['vai_tro'] === 'admin' ? 'admin/index.php' : 'dashboard.php'), true, 303);
    exit;
}

// Tạo CSRF token
if (empty($_SESSION['planme_login_csrf'])) {
    $_SESSION['planme_login_csrf'] =
        bin2hex(random_bytes(32));
}

// ==========================================
// 1. XỬ LÝ ĐĂNG NHẬP
// ==========================================

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && !$loggedIn
) {

    $email = strtolower(
        trim((string) ($_POST['email'] ?? ''))
    );

    $password = (string) ($_POST['mat-khau'] ?? '');

    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals(
        (string) $_SESSION['planme_login_csrf'],
        $token
    )) {

        $error =
            'Biểu mẫu không hợp lệ. Vui lòng tải lại trang.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === ''
    ) {

        $error =
            'Vui lòng nhập email và mật khẩu hợp lệ.';

    } else {

        try {

            $sql = '
                SELECT
                    id,
                    ho_ten,
                    email,
                    mat_khau_hash, vai_tro, trang_thai, phien_ban_phien
                FROM nguoi_dung
                WHERE email = :email
                LIMIT 1
            ';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':email' => $email
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $user &&
                password_verify(
                    $password,
                    $user['mat_khau_hash']
                )
            ) {

                if ($user['trang_thai'] !== 'hoat_dong' || !in_array($user['vai_tro'], ['user', 'admin'], true)) {
                    $error = 'Tài khoản đang bị khóa. Vui lòng liên hệ quản trị viên.';
                } else {
                // Ghi nhận thời điểm đăng nhập thành công theo múi giờ Việt Nam.
                $lastLogin = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
                $updateLogin = $pdo->prepare('UPDATE nguoi_dung SET lan_dang_nhap_cuoi = :last_login WHERE id = :id AND trang_thai = :status AND phien_ban_phien = :version');
                $updateLogin->execute([':last_login' => $lastLogin, ':id' => $user['id'], ':status' => 'hoat_dong', ':version' => $user['phien_ban_phien']]);

                // Đổi Session ID khi đăng nhập
                session_regenerate_id(true);

                $_SESSION = [];
                $_SESSION['planme_user'] = [
                    'id' => (int) $user['id'],
                    'ho_ten' => $user['ho_ten'],
                    'email' => $user['email'],
                    'vai_tro' => $user['vai_tro'],
                    'phien_ban_phien' => (int)$user['phien_ban_phien']
                ];

                $_SESSION['planme_logout_csrf'] =
                    bin2hex(random_bytes(32));

                unset($_SESSION['planme_login_csrf']);

                header(
                    'Location: ' . ($user['vai_tro'] === 'admin' ? 'admin/index.php' : 'dashboard.php'),
                    true,
                    303
                );

                exit;
                }
            } else {
                $error = 'Email hoặc mật khẩu không đúng.';
            }

        } catch (PDOException $e) {

            error_log(
                'PlanMe login error: ' .
                $e->getMessage()
            );

            $error =
                'Có lỗi khi đăng nhập. Vui lòng thử lại.';
        }
    }
}

if (
    $loggedIn
    && empty($_SESSION['planme_logout_csrf'])
) {
    $_SESSION['planme_logout_csrf'] =
        bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Đăng nhập PlanMe để quản lý lịch và công việc.">

    <title>Đăng nhập | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        /* THÔNG BÁO ĐĂNG NHẬP */

        .planme-auth-message {
            margin: 18px 0;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.6;
        }

        .planme-auth-error {
            background: #fff0ef;
            border: 1px solid #f0c8c4;
            color: #9b3535;
        }

        .planme-auth-success {
            background: #eaf8f2;
            border: 1px solid #b8decf;
            color: #286c56;
        }

        .planme-auth-links a {
            display: block;
            text-align: center;
            padding: 14px;
            border-radius: 10px;
            color: #287363;
            background: #e4f5ef;
            font-weight: 700;
            text-decoration: none;
        }

        .planme-auth-links a:hover {
            background: #cfeae1;
        }

        /* =====================================
           Ô MẬT KHẨU CÓ BIỂU TƯỢNG CON MẮT
           ===================================== */

        .planme-password-wrap {
            position: relative;
            width: 100%;
        }

        .planme-password-wrap #mat-khau {
            width: 100%;
            padding-right: 54px;
        }

        .planme-eye-button {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);

            display: flex;
            align-items: center;
            justify-content: center;

            width: 36px;
            height: 36px;
            padding: 0;

            border: none;
            border-radius: 8px;
            background: transparent;
            color: #428e7f;

            cursor: pointer;
        }

        .planme-eye-button:hover {
            background: #e4f5ef;
        }

        .planme-eye-button:focus-visible {
            outline: 2px solid #428e7f;
            outline-offset: 2px;
        }

        .planme-eye-button svg {
            width: 20px;
            height: 20px;
        }

        .planme-eye-button svg[hidden] {
            display: none;
        }
    </style>
</head>

<body class="login-page">

    <!-- HEADER -->
    <header>

        <a href="index.html" class="site-logo">
            <img
                src="images/logo-planme.png"
                alt="PlanMe - Trang chủ"
            >
        </a>

        <nav aria-label="Điều hướng chính">
            <ul>

                <li>
                    <a href="index.html">
                        Trang chủ
                    </a>
                </li>

                <li>
                    <a href="gioi-thieu.html">
                        Giới thiệu
                    </a>
                </li>

                <li>
                    <a href="dang-nhap.php"
                       aria-current="page">
                        Đăng nhập
                    </a>
                </li>

                <li>
                    <a href="dang-ky.php"
                       class="nav-register">
                        Đăng ký
                    </a>
                </li>

            </ul>
        </nav>

    </header>

    <!-- NỘI DUNG CHÍNH -->
    <main class="login-main">

        <!-- FORM BÊN TRÁI -->
        <section class="login-container">

            <div class="login-heading">

                <span class="login-eyebrow">
                    CHÀO MỪNG TRỞ LẠI
                </span>

                <h1>
                    <?= $loggedIn
                        ? 'Đăng nhập thành công!'
                        : 'Đăng nhập PlanMe' ?>
                </h1>

                <p>
                    Tiếp tục quản lý lịch trình,
                    công việc và những kế hoạch
                    quan trọng của bạn.
                </p>

            </div>

            <!-- ĐÃ ĐĂNG NHẬP -->
            <?php if ($loggedIn): ?>

                <div class="planme-auth-message planme-auth-success"
                     role="status">

                    Xin chào,

                    <strong>
                        <?= h(
                            $_SESSION['planme_user']['ho_ten']
                        ) ?>
                    </strong>!

                    <p>
                        Bạn đã đăng nhập bằng email

                        <strong>
                            <?= h(
                                $_SESSION['planme_user']['email']
                            ) ?>
                        </strong>.
                    </p>

                </div>

                <div class="planme-auth-links">

                    <a href="dashboard.php">
                        Vào trang Tổng quan <svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                    </a>

                </div>

                <form
                    action="dang-xuat.php"
                    method="post"
                    style="margin-top:16px"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h(
                            $_SESSION['planme_logout_csrf']
                        ) ?>"
                    >

                    <button
                        type="submit"
                        class="login-submit">
                        Đăng xuất
                    </button>

                </form>


            <?php else: ?>

                <!-- THÔNG BÁO ĐĂNG XUẤT -->
                <?php if (
                    isset($_GET['logged_out'])
                    && $_GET['logged_out'] === '1'
                ): ?>

                    <div
                        class="planme-auth-message planme-auth-success"
                        role="status"
                    >
                        Bạn đã đăng xuất thành công.
                    </div>

                <?php endif; ?>

                <!-- THÔNG BÁO LỖI -->
                <?php if ($error !== ''): ?>

                    <div
                        class="planme-auth-message planme-auth-error"
                        role="alert"
                    >
                        <?= h($error) ?>
                    </div>

                <?php endif; ?>

                <!-- FORM ĐĂNG NHẬP -->
                <form
                    action="dang-nhap.php"
                    method="post"
                    class="login-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h(
                            $_SESSION['planme_login_csrf']
                        ) ?>"
                    >

                    <?php if ($resetSuccess): ?>
                        <p role="status" class="planme-auth-message planme-auth-success">Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.</p>
                    <?php endif; ?>

                    <!-- EMAIL -->
                    <div class="login-field">

                        <label for="email">
                            Địa chỉ email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= h($email) ?>"
                            placeholder="example@gmail.com"
                            autocomplete="email"
                            maxlength="191"
                            required
                        >

                    </div>

                    <!-- =================================
                         MẬT KHẨU CÓ NÚT HIỆN / ẨN
                         ================================= -->

                    <div class="login-field">

                        <label for="mat-khau">
                            Mật khẩu
                        </label>

                        <div class="planme-password-wrap">

                            <input
                                type="password"
                                id="mat-khau"
                                name="mat-khau"
                                placeholder="Nhập mật khẩu"
                                autocomplete="current-password"
                                required
                            >

                            <!-- NÚT CON MẮT -->
                            <button
                                type="button"
                                id="toggle-password"
                                class="planme-eye-button"
                                aria-label="Hiện mật khẩu"
                                aria-pressed="false"
                                title="Hiện mật khẩu"
                            >

                                <!-- MẮT MỞ -->
                                <svg
                                    id="eye-open"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"
                                    />
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="3"
                                    />
                                </svg>

                                <!-- MẮT GẠCH CHÉO -->
                                <svg
                                    id="eye-off"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                    hidden
                                >
                                    <path
                                        d="M10.6 5.1A11.7 11.7 0 0 1 12 5c6.4 0 10 7 10 7a15.6 15.6 0 0 1-4 4.8"
                                    />
                                    <path
                                        d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.6 10.6 0 0 0 4.1-.8"
                                    />
                                    <path
                                        d="M9.9 9.9a3 3 0 0 0 4.2 4.2"
                                    />
                                    <path d="m3 3 18 18"/>
                                </svg>

                            </button>

                        </div>

                    </div>

                    <p style="text-align:right;margin:0 0 12px"><a href="quen-mat-khau.php"><svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="5"/><path d="m12 12 9 9m-5-5 3-3m0 6 3-3"/></svg> Quên mật khẩu?</a></p>

                    <!-- NÚT ĐĂNG NHẬP -->
                    <button
                        type="submit"
                        class="login-submit"
                    >
                        Đăng nhập <svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                    </button>

                </form>

                <!-- LIÊN KẾT ĐĂNG KÝ -->
                <div class="login-register">

                    <p>
                        Chưa có tài khoản?

                        <a href="dang-ky.php">
                            Đăng ký ngay
                        </a>
                    </p>

                </div>

                <p class="login-note">
                    Sử dụng tài khoản đã đăng ký
                    trên PlanMe.
                </p>

            <?php endif; ?>

        </section>

        <!-- GIỚI THIỆU BÊN PHẢI -->
        <section class="login-benefits">

            <span class="login-eyebrow">
                LÊN KẾ HOẠCH CÙNG PLANME
            </span>

            <h2>
                Quản lý thời gian
                theo cách của bạn.
            </h2>

            <p>
                Sắp xếp lịch trình và theo dõi
                những công việc quan trọng
                trong cùng một không gian.
            </p>

            <div class="login-benefit-item">

                <span><svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg></span>

                <div>
                    <h3>Lịch trình rõ ràng</h3>

                    <p>
                        Theo dõi kế hoạch theo ngày,
                        tuần và tháng.
                    </p>
                </div>

            </div>

            <div class="login-benefit-item">

                <span><svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg></span>

                <div>
                    <h3>Quản lý công việc</h3>

                    <p>
                        Nắm bắt tiến độ và deadline
                        cần hoàn thành.
                    </p>
                </div>

            </div>

            <div class="login-benefit-item">

                <span><svg class="pm-icon" width="18" height="18" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c3-6 7-10 12-13M5 16C1 8 9 3 21 3c0 12-5 20-13 15"/></svg></span>

                <div>
                    <h3>Đơn giản và dễ sử dụng</h3>

                    <p>
                        Tập trung vào những điều
                        quan trọng mỗi ngày.
                    </p>
                </div>

            </div>

        </section>

    </main>

    <!-- FOOTER -->
    <footer>

        <p>
            &copy; 2026 PlanMe.
            Website quản lý lịch cá nhân.
        </p>

        <p>
            <a href="index.html">Trang chủ</a> |
            <a href="gioi-thieu.html">Giới thiệu</a>
        </p>

    </footer>

    <!-- ==========================================
         JAVASCRIPT HIỆN / ẨN MẬT KHẨU
         ========================================== -->

    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function () {

                const passwordInput =
                    document.getElementById("mat-khau");

                const toggleButton =
                    document.getElementById("toggle-password");

                const eyeOpen =
                    document.getElementById("eye-open");

                const eyeOff =
                    document.getElementById("eye-off");

                if (
                    !passwordInput ||
                    !toggleButton ||
                    !eyeOpen ||
                    !eyeOff
                ) {
                    return;
                }

                toggleButton.addEventListener(
                    "click",
                    function () {

                        const isVisible =
                            passwordInput.type === "password";

                        // Thay đổi kiểu ô nhập
                        passwordInput.type = isVisible
                            ? "text"
                            : "password";

                        // Đổi biểu tượng con mắt
                        eyeOpen.hidden = isVisible;
                        eyeOff.hidden = !isVisible;

                        // Cập nhật mô tả nút
                        toggleButton.setAttribute(
                            "aria-pressed",
                            String(isVisible)
                        );

                        toggleButton.setAttribute(
                            "aria-label",
                            isVisible
                                ? "Ẩn mật khẩu"
                                : "Hiện mật khẩu"
                        );

                        toggleButton.title = isVisible
                            ? "Ẩn mật khẩu"
                            : "Hiện mật khẩu";
                    }
                );
            }
        );
    </script>

</body>
</html>
