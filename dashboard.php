
<?php
// ==========================================
// PLANME - DASHBOARD
// BAO VE BANG PHP SESSION
// ==========================================

// Cau hinh bao ve Session
ini_set('session.use_strict_mode', '1');

session_start();
require_once __DIR__ . '/config/phan-quyen.php';
planme_require_user($pdo);

// Khong cho trinh duyet cache trang ca nhan
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// ==========================================
// 1. KIEM TRA DANG NHAP
// ==========================================

$user = $_SESSION['planme_user'] ?? null;

$userId = is_array($user)
    ? filter_var(
        $user['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if (!$userId) {
    header('Location: dang-nhap.php');
    exit;
}

// ==========================================
// 2. THONG TIN NGUOI DUNG
// ==========================================

$hoTen = trim((string) ($user['ho_ten'] ?? ''));
$email = (string) ($user['email'] ?? '');

if ($hoTen === '') {
    $hoTen = 'Bạn';
}

// Ham chong XSS
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Lay chu cai dai dien
if (function_exists('mb_substr')) {
    $avatar = mb_substr($hoTen, 0, 1, 'UTF-8');
} else {
    preg_match('/^./u', $hoTen, $matches);
    $avatar = $matches[0] ?? 'U';
}

if (function_exists('mb_strtoupper')) {
    $avatar = mb_strtoupper($avatar, 'UTF-8');
}

// Giai phong khoa Session truoc khi JS goi API
session_write_close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Tổng quan lịch, công việc và deadline cá nhân trên PlanMe.">

    <title>Tổng quan cá nhân | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">

    <script src="js/dashboard.js" defer></script>

    <style>
        .dashboard-page .dashboard-empty {
            margin: 0;
            padding: 15px;
            border-radius: 10px;
            background: #f4faf8;
            color: #64817b;
            font-size: 14px;
        }

        .dashboard-page .dashboard-task-overdue {
            color: #ba5158;
            font-size: 12px;
        }

        .dashboard-page .schedule-deadline {
            background: #fde9eb;
            border-left: 4px solid #d87880;
        }

        .dashboard-page .dashboard-task-list li label {
            overflow-wrap: anywhere;
            cursor: pointer;
        }

        .dashboard-page .dashboard-deadline-item h3 {
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body class="dashboard-page">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="dashboard-sidebar">

            <a href="index.html" class="site-logo">
                <img
                    src="images/logo-planme.png"
                    alt="PlanMe - Trang chủ">
            </a>

            <p class="dashboard-menu-label">
                MENU CHÍNH
            </p>

            <nav aria-label="Điều hướng chính">
                <ul>

                    <li>
                        <a href="dashboard.php"
                           class="dashboard-active"
                           aria-current="page">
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
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg> Công việc &amp; Deadline
                        </a>
                    </li>

                    <li>
                        <a href="tai-khoan.php">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg> Tài khoản
                        </a>
                    </li>

                </ul>
            </nav>

            <div class="dashboard-sidebar-bottom">
                <a href="index.html">
                    <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6-6 6 6 6"/></svg> Về trang chủ
                </a>
            </div>

        </aside>

        <!-- NOI DUNG CHINH -->
        <div class="dashboard-content">

            <!-- TOPBAR -->
            <header class="dashboard-topbar">

                <div>
                    <strong>PlanMe</strong>

                    <p>
                        Không gian quản lý thời gian của bạn
                    </p>
                </div>

                <a href="tai-khoan.php"
                   class="dashboard-user">

                    <span class="dashboard-avatar">
                        <?= e($avatar) ?>
                    </span>

                    <span>
                        <?= e($hoTen) ?>
                    </span>

                </a>

            </header>

            <main class="dashboard-main">

                <!-- LOI CHAO -->
                <section class="dashboard-welcome">

                    <div>

                        <span class="dashboard-eyebrow">
                            TỔNG QUAN CÁ NHÂN
                        </span>

                        <h1>
                            Xin chào, <?= e($hoTen) ?>!
                        </h1>

                        <p id="dashboard-today-label">
                            Đang cập nhật lịch trình hôm nay...
                        </p>

                    </div>

                    <a href="lich-cua-toi.php#event-form"
                       class="home-button">
                        + Thêm sự kiện
                    </a>

                </section>

                <!-- THONG KE DONG -->
                <section class="dashboard-stats"
                         aria-label="Thống kê nhanh"
                         aria-live="polite">

                    <!-- SU KIEN HOM NAY -->
                    <article class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-calendar">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg>
                        </div>

                        <p>Sự kiện hôm nay</p>

                        <strong id="dash-today-count">
                            00
                        </strong>

                        <small>
                            Lịch trình trong ngày
                        </small>

                    </article>

                    <!-- CONG VIEC CAN LAM -->
                    <article class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-task">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg>
                        </div>

                        <p>Công việc cần làm</p>

                        <strong id="dash-pending-count">
                            00
                        </strong>

                        <small>
                            Công việc chưa hoàn thành
                        </small>

                    </article>

                    <!-- DEADLINE SAP TOI -->
                    <article class="dashboard-stat-card">

                        <div class="dashboard-stat-icon stat-deadline">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg>
                        </div>

                        <p>Deadline sắp tới</p>

                        <strong id="dash-upcoming-count">
                            00
                        </strong>

                        <small>Hạn từ hôm nay đến 7 ngày tới</small>

                        <div class="dashboard-deadline-breakdown">
                            <div>
                                <span>Từ lịch</span>
                                <b id="dash-deadline-event-count">00</b>
                            </div>
                            <div>
                                <span>Từ công việc</span>
                                <b id="dash-deadline-task-count">00</b>
                            </div>
                        </div>

                    </article>

                </section>

                <!-- LICH VA CONG VIEC -->
                <div class="dashboard-columns">

                    <!-- LICH TRINH HOM NAY -->
                    <section class="dashboard-panel">

                        <div class="dashboard-panel-header">

                            <h2>
                                Lịch trình hôm nay
                            </h2>

                            <a href="lich-cua-toi.php">
                                Xem lịch <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                            </a>

                        </div>

                        <div class="dashboard-schedule"
                             id="dash-schedule">

                            <p class="dashboard-empty">
                                Đang tải sự kiện...
                            </p>

                        </div>

                    </section>

                    <!-- CONG VIEC CHUA HOAN THANH -->
                    <section class="dashboard-panel">

                        <div class="dashboard-panel-header">

                            <h2>
                                Việc cần làm
                            </h2>

                            <a href="cong-viec.php">
                                Xem tất cả <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                            </a>

                        </div>

                        <ul class="dashboard-task-list"
                            id="dash-task-list">

                            <li>
                                Đang tải công việc...
                            </li>

                        </ul>

                    </section>

                </div>

                <!-- DEADLINE SAP TOI -->
                <section class="dashboard-panel dashboard-deadlines">

                    <div class="dashboard-panel-header">

                        <h2>
                            Deadline sắp tới
                        </h2>

                        <a href="cong-viec.php">
                            Xem công việc <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
                        </a>

                    </div>

                    <div class="dashboard-deadline-list"
                         id="dash-deadline-list">

                        <p class="dashboard-empty">
                            Đang tải deadline...
                        </p>

                    </div>

                </section>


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
