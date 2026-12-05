
<?php
// ==========================================
// PLANME - BAO VE TRANG CONG VIEC
// ==========================================

ini_set('session.use_strict_mode', '1');

session_start();
require_once __DIR__ . '/config/phan-quyen.php';
planme_require_user($pdo);

// Khong cho luu cache trang ca nhan
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Kiem tra nguoi dung dang nhap
$nguoiDung = $_SESSION['planme_user'] ?? null;

$nguoiDungId = is_array($nguoiDung)
    ? filter_var(
        $nguoiDung['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

// Chua dang nhap thi chuyen ve trang dang nhap
if (!$nguoiDungId) {
    header('Location: dang-nhap.php');
    exit;
}

// Cho phep API su dung Session ma khong bi khoa
session_write_close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Quản lý công việc, deadline và tiến độ trên PlanMe.">
    <title>Công việc của tôi | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">
    <script src="js/cong-viec.js" defer></script>

    <style>
        /* Bổ sung riêng cho trang Công việc */

        .tasks-page .task-item {
            align-items: flex-start;
        }

        .tasks-page .task-item-main {
            min-width: 0;
        }

        .tasks-page .task-item-main > div {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .tasks-page .task-item-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 12px;
            margin-left: auto;
        }

        .tasks-page .task-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 7px;
        }

        .tasks-page .task-action {
            border: 1px solid #d4e9e3;
            background: #ffffff;
            color: #294d49;
            padding: 8px 11px;
            border-radius: 8px;
            font-size: 12px;
        }

        .tasks-page .task-action:hover {
            background: #d7f0ea;
            color: #294d49;
        }

        .tasks-page .task-action-delete {
            color: #b84a52;
            border-color: #f2c9cd;
        }

        .tasks-page .task-action-delete:hover {
            background: #fde9eb;
            color: #b84a52;
        }

        .tasks-page .task-item.task-completed {
            background: #f2f8f6;
        }

        .tasks-page .task-completed .task-item-main h3 {
            text-decoration: line-through;
            opacity: 0.75;
        }

        .tasks-page .task-overdue {
            color: #bc5158;
            font-weight: 700;
        }

        .tasks-page .tasks-empty {
            padding: 24px;
            text-align: center;
            color: #64817b;
            background: #f8fcfa;
            border-radius: 12px;
        }

        .tasks-page .tasks-feedback {
            margin: 14px 0 0;
            font-size: 14px;
            font-weight: 600;
        }

        .tasks-page .tasks-feedback:empty {
            display: none;
        }

        .tasks-page .tasks-feedback[data-type="error"] {
            color: #b84a52;
        }

        .tasks-page .tasks-feedback[data-type="success"] {
            color: #358e7c;
        }

        .tasks-page .tasks-form-actions button[type="button"] {
            background: #e5f1ee;
            color: #294d49;
        }

        .tasks-page .tasks-form-actions button[type="button"]:hover {
            background: #d4e9e3;
        }

        @media (max-width: 650px) {
            .tasks-page .task-item-right {
                width: 100%;
                align-items: flex-start;
                margin-left: 0;
            }

            .tasks-page .task-actions {
                justify-content: flex-start;
            }
        }
    </style>
</head>

<body class="dashboard-page tasks-page">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="dashboard-sidebar">

            <a href="index.html" class="site-logo">
                <img src="images/logo-planme.png"
                     alt="PlanMe - Trang chủ">
            </a>

            <p class="dashboard-menu-label">MENU CHÍNH</p>

            <nav aria-label="Điều hướng chính">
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
                        <a href="cong-viec.php"
   class="dashboard-active"
   aria-current="page">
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
                <a href="index.html"><svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H4m6-6-6 6 6 6"/></svg> Về trang chủ</a>
            </div>

        </aside>

        <!-- NỘI DUNG BÊN PHẢI -->
        <div class="dashboard-content">

            <!-- TOPBAR -->
            <header class="dashboard-topbar">
                <div>
                    <strong>PlanMe</strong>
                    <p>Quản lý công việc và deadline cá nhân</p>
                </div>

                <a href="tai-khoan.php" class="dashboard-user">
                    <span class="dashboard-avatar">U</span>
                    <span>Tài khoản của tôi</span>
                </a>
            </header>

            <main class="dashboard-main tasks-main">

                <!-- TIÊU ĐỀ -->
                <section class="tasks-heading">
                    <div>
                        <span class="dashboard-eyebrow">
                            QUẢN LÝ CÔNG VIỆC
                        </span>

                        <h1>Công việc của tôi</h1>

                        <p>
                            Theo dõi danh sách công việc,
                            deadline và tiến độ hoàn thành.
                        </p>
                    </div>

                    <a href="#them-cong-viec"
                       class="home-button">
                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg> Thêm công việc
                    </a>
                </section>

                <!-- THỐNG KÊ -->
                <section class="tasks-stats"
                         aria-label="Tổng quan công việc">

                    <article class="tasks-stat-card">
                        <div class="tasks-stat-icon tasks-icon-all">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h6"/></svg>
                        </div>

                        <p>Tổng số công việc</p>
                        <strong id="tasks-total">00</strong>
                        <small>Tất cả công việc</small>
                    </article>

                    <article class="tasks-stat-card">
                        <div class="tasks-stat-icon tasks-icon-done">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 12 3 3 7-7"/></svg>
                        </div>

                        <p>Đã hoàn thành</p>
                        <strong id="tasks-done">00</strong>
                        <small>Công việc đã xong</small>
                    </article>

                    <article class="tasks-stat-card">
                        <div class="tasks-stat-icon tasks-icon-pending">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12M6 21h12M7 3v4l5 5-5 5v4m10-18v4l-5 5 5 5v4"/></svg>
                        </div>

                        <p>Chưa hoàn thành</p>
                        <strong id="tasks-pending">00</strong>
                        <small>Công việc cần thực hiện</small>
                    </article>

                </section>

                <!-- TÌM KIẾM VÀ LỌC -->
                <section class="tasks-panel tasks-filter-panel">

                    <div class="tasks-panel-heading">
                        <h2>Tìm kiếm và lọc công việc</h2>
                        <p>Tìm công việc theo tên hoặc trạng thái.</p>
                    </div>

                    <form id="tasks-filter-form"
                          class="tasks-filter-form">

                        <div class="tasks-field">
                            <label for="tim-cong-viec">
                                Tìm kiếm
                            </label>

                            <input
                                type="search"
                                id="tim-cong-viec"
                                name="tim-cong-viec"
                                placeholder="Nhập tên công việc..."
                            >
                        </div>

                        <div class="tasks-field">
                            <label for="loc-trang-thai">
                                Trạng thái
                            </label>

                            <select
                                id="loc-trang-thai"
                                name="trang-thai"
                            >
                                <option value="tat-ca">
                                    Tất cả
                                </option>

                                <option value="chua-hoan-thanh">
                                    Chưa hoàn thành
                                </option>

                                <option value="da-hoan-thanh">
                                    Đã hoàn thành
                                </option>
                            </select>
                        </div>

                        <button type="submit">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg> Tìm kiếm
                        </button>

                    </form>
                </section>

                <!-- DANH SÁCH CÔNG VIỆC -->
                <section class="tasks-panel"
                         id="danh-sach-cong-viec">

                    <div class="tasks-panel-heading">
                        <h2>Danh sách công việc</h2>
                        <p>
                            Các công việc và deadline
                            đang được theo dõi.
                        </p>
                    </div>

                    <div
                        id="tasks-list"
                        class="tasks-list"
                        aria-live="polite">
                    </div>

                </section>

                <!-- THÊM / SỬA CÔNG VIỆC -->
                <section class="tasks-panel"
                         id="them-cong-viec">

                    <div class="tasks-panel-heading">
                        <h2 id="task-form-title">
                            Thêm công việc mới
                        </h2>

                        <p id="task-form-description">
                            Nhập thông tin công việc
                            bạn muốn theo dõi.
                        </p>
                    </div>

                    <form id="tasks-add-form"
                          class="tasks-add-form">

                        <input
                            type="hidden"
                            id="editing-task-id"
                        >

                        <div class="tasks-field">
                            <label for="ten-cong-viec">
                                Tên công việc
                            </label>

                            <input
                                type="text"
                                id="ten-cong-viec"
                                name="ten-cong-viec"
                                placeholder="Nhập tên công việc..."
                                minlength="3"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="tasks-field">
                            <label for="deadline">
                                Hạn hoàn thành
                            </label>

                            <input
                                type="date"
                                id="deadline"
                                name="deadline"
                                required
                            >
                        </div>

                        <div class="tasks-field">
                            <label for="mo-ta-cong-viec">
                                Mô tả công việc
                            </label>

                            <textarea
                                id="mo-ta-cong-viec"
                                name="mo-ta-cong-viec"
                                rows="4"
                                placeholder="Nhập mô tả công việc..."
                            ></textarea>
                        </div>

                        <div class="tasks-form-actions">

                            <button
                                id="task-submit-btn"
                                type="submit">
                                + Thêm công việc
                            </button>

                            <button
                                id="task-reset-btn"
                                type="button">
                                Nhập lại
                            </button>

                        </div>

                    </form>

                    <p
                        id="task-form-message"
                        class="tasks-feedback"
                        role="status"
                        aria-live="polite">
                    </p>


                </section>

            </main>

            <footer class="dashboard-footer">
                &copy; 2026 PlanMe.
                Website quản lý lịch cá nhân.
            </footer>

        </div>
    </div>

</body>
</html>
