
<?php
// ==========================================
// PLANME - ĐĂNG KÝ TÀI KHOẢN
// PHP + MYSQL + PDO
// CÓ NÚT HIỆN / ẨN MẬT KHẨU
// ==========================================

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

require_once __DIR__ . '/config/db.php';

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Tạo CSRF token
if (empty($_SESSION['planme_csrf'])) {
    $_SESSION['planme_csrf'] = bin2hex(random_bytes(32));
}

$hoTen = '';
$email = '';
$errors = [];
$success = false;

// ==========================================
// 1. XỬ LÝ ĐĂNG KÝ
// ==========================================

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    $hoTen = trim((string) ($_POST['ho-ten'] ?? ''));

    $email = strtolower(
        trim((string) ($_POST['email'] ?? ''))
    );

    $matKhau = (string) ($_POST['mat-khau'] ?? '');

    $xacNhan = (string) (
        $_POST['xac-nhan-mat-khau'] ?? ''
    );

    $token = (string) ($_POST['csrf_token'] ?? '');

    // Kiểm tra CSRF
    if (!hash_equals(
        (string) $_SESSION['planme_csrf'],
        $token
    )) {
        $errors[] =
            'Biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    }

    // Kiểm tra họ tên
    $doDaiTen = function_exists('mb_strlen')
        ? mb_strlen($hoTen, 'UTF-8')
        : strlen($hoTen);

    if ($doDaiTen < 2 || $doDaiTen > 100) {
        $errors[] =
            'Họ tên phải có từ 2 đến 100 ký tự.';
    }

    // Kiểm tra email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 191
    ) {
        $errors[] = 'Địa chỉ email không hợp lệ.';
    }

    // Kiểm tra mật khẩu
    if (
        strlen($matKhau) < 8 ||
        strlen($matKhau) > 72
    ) {
        $errors[] =
            'Mật khẩu phải có ít nhất 8 ký tự và không quá 72 byte.';
    }

    // Kiểm tra xác nhận mật khẩu
    if ($matKhau !== $xacNhan) {
        $errors[] =
            'Mật khẩu xác nhận không khớp.';
    }

    // ======================================
    // 2. LƯU VÀO MYSQL
    // ======================================

    if (empty($errors)) {

        try {

            $sql = '
                INSERT INTO nguoi_dung
                    (ho_ten, email, mat_khau_hash, vai_tro)
                VALUES
                    (:ho_ten, :email, :mat_khau_hash, \'user\')
            ';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':ho_ten' => $hoTen,
                ':email' => $email,
                ':mat_khau_hash' => password_hash(
                    $matKhau,
                    PASSWORD_DEFAULT
                )
            ]);

            $success = true;

            $hoTen = '';
            $email = '';

            // Đổi CSRF token sau khi thành công
            $_SESSION['planme_csrf'] =
                bin2hex(random_bytes(32));

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {

                $errors[] =
                    'Email này đã được đăng ký. Vui lòng sử dụng email khác.';

            } else {

                error_log(
                    'PlanMe registration error: ' .
                    $e->getMessage()
                );

                $errors[] =
                    'Không thể tạo tài khoản lúc này. Vui lòng thử lại.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Đăng ký tài khoản PlanMe để quản lý lịch và công việc.">

    <title>Đăng ký tài khoản | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        /* THÔNG BÁO */

        .register-feedback {
            padding: 14px 16px;
            margin: 16px 0;
            border-radius: 10px;
            font-size: 14px;
            line-height: 1.6;
        }

        .register-feedback-error {
            background: #fff1f0;
            border: 1px solid #f0c4c4;
            color: #9a3030;
        }

        .register-feedback-success {
            background: #e9f8f2;
            border: 1px solid #acd9c8;
            color: #276a54;
        }

        .register-feedback ul {
            margin: 0;
            padding-left: 20px;
        }

        /* Ô mật khẩu có con mắt */

        .register-page .planme-password-wrap {
            position: relative;
            width: 100%;
        }

        .register-page .planme-password-wrap input {
            width: 100%;
            box-sizing: border-box;
            padding-right: 54px;
        }

        .register-page .planme-eye-button {
            position: absolute;
            right: 10px;
            top: 50%;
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

        .register-page .planme-eye-button:hover {
            background: #e4f5ef;
        }

        .register-page .planme-eye-button:focus-visible {
            outline: 2px solid #428e7f;
            outline-offset: 2px;
        }

        .register-page .planme-eye-button svg {
            width: 20px;
            height: 20px;
        }

        .register-page .planme-eye-button svg[hidden] {
            display: none;
        }
    </style>
</head>

<body class="register-page">

    <!-- HEADER -->
    <header>

        <a href="index.html" class="site-logo">
            <img src="images/logo-planme.png"
                 alt="PlanMe - Trang chủ">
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
                    <a href="dang-nhap.php">
                        Đăng nhập
                    </a>
                </li>

                <li>
                    <a href="dang-ky.php"
                       class="nav-register"
                       aria-current="page">
                        Đăng ký
                    </a>
                </li>

            </ul>
        </nav>

    </header>

    <!-- NỘI DUNG CHÍNH -->
    <main class="register-main">

        <!-- FORM BÊN TRÁI -->
        <section class="register-container">

            <div class="register-heading">

                <span class="register-eyebrow">
                    BẮT ĐẦU CÙNG PLANME
                </span>

                <h1>Tạo tài khoản PlanMe</h1>

                <p>
                    Đăng ký để bắt đầu sắp xếp
                    lịch trình và quản lý công việc
                    của bạn một cách dễ dàng.
                </p>

            </div>

            <!-- THÔNG BÁO THÀNH CÔNG -->
            <?php if ($success): ?>

                <div
                    class="register-feedback register-feedback-success"
                    role="status"
                >
                    Tạo tài khoản thành công!

                    <p>
                        <a href="dang-nhap.php">
                            Đăng nhập ngay <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                        </a>
                    </p>
                </div>

            <?php endif; ?>

            <!-- THÔNG BÁO LỖI -->
            <?php if (!empty($errors)): ?>

                <div
                    class="register-feedback register-feedback-error"
                    role="alert"
                >
                    <ul>

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= h($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>
                </div>

            <?php endif; ?>

            <!-- FORM ĐĂNG KÝ -->
            <form action="dang-ky.php"
                  method="post"
                  class="register-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['planme_csrf']) ?>"
                >

                <!-- HỌ TÊN -->
                <div class="register-field">

                    <label for="ho-ten">
                        Họ và tên
                    </label>

                    <input
                        type="text"
                        id="ho-ten"
                        name="ho-ten"
                        value="<?= h($hoTen) ?>"
                        placeholder="Nhập họ và tên"
                        minlength="2"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >

                </div>

                <!-- EMAIL -->
                <div class="register-field">

                    <label for="email">
                        Địa chỉ email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= h($email) ?>"
                        placeholder="example@gmail.com"
                        maxlength="191"
                        autocomplete="email"
                        required
                    >

                </div>

                <!-- MẬT KHẨU -->
                <div class="register-field">

                    <label for="mat-khau">
                        Mật khẩu
                    </label>

                    <div class="planme-password-wrap">

                        <input
                            type="password"
                            id="mat-khau"
                            name="mat-khau"
                            placeholder="Tối thiểu 8 ký tự"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="planme-eye-button"
                            data-password-target="mat-khau"
                            aria-label="Hiện mật khẩu"
                            aria-pressed="false"
                            title="Hiện mật khẩu"
                        >

                            <!-- MẮT MỞ -->
                            <svg
                                class="eye-open"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <!-- MẮT GẠCH -->
                            <svg
                                class="eye-off"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                                hidden
                            >
                                <path d="M10.6 5.1A11.7 11.7 0 0 1 12 5c6.4 0 10 7 10 7a15.6 15.6 0 0 1-4 4.8"/>
                                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.6 10.6 0 0 0 4.1-.8"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                                <path d="m3 3 18 18"/>
                            </svg>

                        </button>

                    </div>

                </div>

                <!-- XÁC NHẬN MẬT KHẨU -->
                <div class="register-field">

                    <label for="xac-nhan-mat-khau">
                        Xác nhận mật khẩu
                    </label>

                    <div class="planme-password-wrap">

                        <input
                            type="password"
                            id="xac-nhan-mat-khau"
                            name="xac-nhan-mat-khau"
                            placeholder="Nhập lại mật khẩu"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="planme-eye-button"
                            data-password-target="xac-nhan-mat-khau"
                            aria-label="Hiện mật khẩu xác nhận"
                            aria-pressed="false"
                            title="Hiện mật khẩu xác nhận"
                        >

                            <!-- MẮT MỞ -->
                            <svg
                                class="eye-open"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>

                            <!-- MẮT GẠCH -->
                            <svg
                                class="eye-off"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                                hidden
                            >
                                <path d="M10.6 5.1A11.7 11.7 0 0 1 12 5c6.4 0 10 7 10 7a15.6 15.6 0 0 1-4 4.8"/>
                                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.6 10.6 0 0 0 4.1-.8"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                                <path d="m3 3 18 18"/>
                            </svg>

                        </button>

                    </div>

                </div>

                <!-- NÚT ĐIỀU KHIỂN -->
                <div class="register-actions">

                    <button
                        type="submit"
                        class="register-submit">
                        Tạo tài khoản <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                    </button>

                    <button
                        type="reset"
                        class="register-reset">
                        Nhập lại
                    </button>

                </div>

            </form>

            <div class="register-login">

                <p>
                    Đã có tài khoản?

                    <a href="dang-nhap.php">
                        Đăng nhập ngay
                    </a>
                </p>

            </div>


        </section>

        <!-- GIỚI THIỆU BÊN PHẢI -->
        <section class="register-benefits">

            <span class="register-eyebrow">
                PLANME ĐỒNG HÀNH CÙNG BẠN
            </span>

            <h2>
                Bắt đầu một ngày
                có kế hoạch hơn.
            </h2>

            <p>
                Một không gian đơn giản giúp bạn
                theo dõi lịch trình, công việc
                và những deadline quan trọng.
            </p>

            <div class="register-benefit-item">
                <span><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg></span>

                <div>
                    <h3>Lịch cá nhân trực quan</h3>

                    <p>
                        Xem lịch theo ngày,
                        tuần và tháng.
                    </p>
                </div>
            </div>

            <div class="register-benefit-item">
                <span><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg></span>

                <div>
                    <h3>Quản lý công việc</h3>

                    <p>
                        Theo dõi công việc
                        và trạng thái hoàn thành.
                    </p>
                </div>
            </div>

            <div class="register-benefit-item">
                <span><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg></span>

                <div>
                    <h3>Theo dõi deadline</h3>

                    <p>
                        Nắm bắt những thời hạn
                        quan trọng của bạn.
                    </p>
                </div>
            </div>

            <div class="register-benefit-quote">
                "Mỗi ngày đều có kế hoạch riêng."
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

    <!-- HIỆN / ẨN MẬT KHẨU -->
    <script>
        document.addEventListener(
            "DOMContentLoaded",
            function () {

                const buttons = document.querySelectorAll(
                    ".planme-eye-button[data-password-target]"
                );

                buttons.forEach(function (button) {

                    const inputId =
                        button.dataset.passwordTarget;

                    const input =
                        document.getElementById(inputId);

                    const eyeOpen =
                        button.querySelector(".eye-open");

                    const eyeOff =
                        button.querySelector(".eye-off");

                    if (!input || !eyeOpen || !eyeOff) {
                        return;
                    }

                    button.addEventListener(
                        "click",
                        function () {

                            const show =
                                input.type === "password";

                            input.type = show
                                ? "text"
                                : "password";

                            eyeOpen.hidden = show;
                            eyeOff.hidden = !show;

                            const label = show
                                ? "Ẩn mật khẩu"
                                : "Hiện mật khẩu";

                            button.setAttribute(
                                "aria-pressed",
                                String(show)
                            );

                            button.setAttribute(
                                "aria-label",
                                label
                            );

                            button.title = label;
                        }
                    );
                });
            }
        );
    </script>

</body>
</html>
