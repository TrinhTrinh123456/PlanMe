
<?php
// ==========================================
// PLANME - LICH CUA TOI
// BAO VE BANG PHP SESSION
// ==========================================

ini_set('session.use_strict_mode', '1');
session_start();
require_once __DIR__ . '/config/phan-quyen.php';
planme_require_user($pdo);

// Khong luu cache noi dung ca nhan
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// ==========================================
// 1. KIEM TRA DANG NHAP
// ==========================================

$nguoiDung = $_SESSION['planme_user'] ?? null;

$nguoiDungId = is_array($nguoiDung)
    ? filter_var(
        $nguoiDung['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    )
    : false;

if (!$nguoiDungId) {
    header('Location: dang-nhap.php');
    exit;
}

// Giai phong khoa Session de JavaScript goi API
session_write_close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Quản lý lịch cá nhân theo ngày, tuần và tháng trên PlanMe.">

    <title>Lịch của tôi | PlanMe</title>

    <link rel="stylesheet" href="css/style.css">

    <script src="js/main.js" defer></script>
</head>

<body class="calendar-page">

    <!-- ==========================================
         SIDEBAR
         ========================================== -->

    <aside class="calendar-sidebar">

        <!-- LOGO -->
        <a href="index.html"
           class="calendar-logo"
           aria-label="Về trang chủ PlanMe">

            <img src="images/logo-planme.png"
                 alt="Logo PlanMe"
                 class="calendar-logo-img">

        </a>

        <!-- THEM SU KIEN -->
        <button type="button"
                class="add-event-btn"
                id="open-event-form">
            + Thêm sự kiện
        </button>

        <!-- LICH THANG NHO -->
        <section class="mini-calendar">

            <h2 id="mini-calendar-title">
                Lịch tháng
            </h2>

            <table>
                <thead>
                    <tr>
                        <th scope="col">T2</th>
                        <th scope="col">T3</th>
                        <th scope="col">T4</th>
                        <th scope="col">T5</th>
                        <th scope="col">T6</th>
                        <th scope="col">T7</th>
                        <th scope="col">CN</th>
                    </tr>
                </thead>

                <tbody id="mini-calendar-body">
                </tbody>
            </table>

        </section>

        <!-- MENU QUAN LY -->
        <nav class="sidebar-nav"
             aria-label="Điều hướng chính">

            <h2>Quản lý của tôi</h2>

            <ul>

                <li>
                    <a href="dashboard.php">
                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10 12 3l9 7v10H3z M9 20v-7h6v7"/></svg> Tổng quan
                    </a>
                </li>

                <li>
                    <a href="lich-cua-toi.php"
                       aria-current="page">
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

        <!-- LOAI LICH -->
        <section class="calendar-categories">

            <h2>Loại lịch</h2>

            <ul>
                <li>Học tập</li>
                <li>Công việc</li>
                <li>Cá nhân</li>
                <li>Deadline</li>
            </ul>

        </section>

    </aside>

    <!-- ==========================================
         NOI DUNG CHINH
         ========================================== -->

    <div class="calendar-content">

        <!-- TOPBAR -->
        <header class="calendar-topbar">

            <div class="calendar-heading">

                <h1>Lịch của tôi</h1>

                <p id="calendar-heading-month"></p>

            </div>

            <nav aria-label="Điều hướng tài khoản">

                <a href="index.html">
                    Trang chủ
                </a>

                <a href="gioi-thieu.html">
                    Giới thiệu
                </a>

                <a href="tai-khoan.php">
                    Tài khoản
                </a>

            </nav>

        </header>

        <main class="calendar-main">

            <!-- ==================================
                 THANH DIEU KHIEN LICH
                 ================================== -->

            <section class="calendar-toolbar"
                     aria-label="Điều khiển lịch">

                <!-- CHUYEN NGAY / TUAN / THANG -->
                <div class="calendar-navigation">

                    <button type="button"
                            id="previous-week"
                            aria-label="Khoảng thời gian trước">
                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 6-6 6 6 6"/></svg>
                    </button>

                    <h2 id="calendar-period">
                        Đang tải lịch...
                    </h2>

                    <button type="button"
                            id="next-week"
                            aria-label="Khoảng thời gian sau">
                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                    </button>

                    <button type="button"
                            id="today-button">
                        Hôm nay
                    </button>

                </div>

                <!-- CHE DO XEM -->
                <div class="calendar-view-switch"
                     aria-label="Chế độ xem lịch">

                    <button type="button"
                            data-view="day"
                            aria-pressed="false">
                        Ngày
                    </button>

                    <button type="button"
                            class="active"
                            data-view="week"
                            aria-pressed="true">
                        Tuần
                    </button>

                    <button type="button"
                            data-view="month"
                            aria-pressed="false">
                        Tháng
                    </button>

                </div>

            </section>

            <!-- ==================================
                 TIM KIEM SU KIEN
                 ================================== -->

            <section class="calendar-search">

                <h2>Tìm kiếm sự kiện</h2>

                <form id="search-event-form">

                    <label for="search-event">
                        Tên sự kiện
                    </label>

                    <input type="search"
                           id="search-event"
                           name="tu-khoa"
                           placeholder="Nhập tên sự kiện...">

                    <button type="submit">
                        Tìm kiếm
                    </button>

                </form>

            </section>

            <!-- ==================================
                 LICH NGAY / TUAN / THANG
                 ================================== -->

            <section class="weekly-calendar"
                     id="calendar-display"
                     aria-live="polite">

                <h2>Lịch tuần</h2>

                <div class="calendar-grid-wrapper">
                    <p>Đang tải lịch...</p>
                </div>

            </section>

            <!-- ==================================
                 FORM THEM / SUA / XOA SU KIEN
                 ================================== -->

            <section class="event-form-section"
                     id="event-form">

                <h2 id="event-form-title">
                    Thêm sự kiện mới
                </h2>

                <form id="add-event-form">

                    <!-- ID SU KIEN DANG CHINH SUA -->
                    <input type="hidden"
                           id="editing-event-id"
                           value="">

                    <!-- THONG BAO -->
                    <p id="event-form-message"
                       role="status"
                       aria-live="polite">
                    </p>

                    <fieldset>

                        <legend>
                            Thông tin sự kiện
                        </legend>

                        <!-- TEN SU KIEN -->
                        <p>
                            <label for="event-name">
                                Tên sự kiện
                            </label>

                            <input type="text"
                                   id="event-name"
                                   name="ten-su-kien"
                                   minlength="3"
                                   maxlength="100"
                                   placeholder="Ví dụ: Học lập trình Web"
                                   required>
                        </p>

                        <!-- NGAY DIEN RA -->
                        <p>
                            <label for="event-date">
                                Ngày diễn ra
                            </label>

                            <input type="date"
                                   id="event-date"
                                   name="ngay-su-kien"
                                   required>
                        </p>

                        <p>
                            <label class="planme-all-day-toggle" for="event-all-day">
                                <input type="checkbox" id="event-all-day" name="ca-ngay">
                                Sự kiện cả ngày (không cần nhập giờ)
                            </label>
                        </p>

                        <!-- ==================================
                             GIO BAT DAU (24H)
                             ================================== -->

                        <div class="planme-time-field">

                            <label for="event-start-hour">
                                Giờ bắt đầu (24h)
                            </label>

                            <div class="planme-time-picker">

                                <select id="event-start-hour"
                                        aria-label="Chọn giờ bắt đầu"
                                        required>

                                    <option value="">
                                        Chọn giờ
                                    </option>

                                </select>

                                <span class="time-separator"
                                      aria-hidden="true">
                                    :
                                </span>

                                <select id="event-start-minute"
                                        aria-label="Chọn phút bắt đầu"
                                        required>

                                    <option value="">
                                        Chọn phút
                                    </option>

                                </select>

                            </div>

                            <input type="hidden"
                                   id="event-start"
                                   name="gio-bat-dau"
                                   value="">

                            <small>
                                Chọn giờ từ 00 đến 23,
                                phút từ 00 đến 59.
                            </small>

                        </div>

                        <!-- ==================================
                             GIO KET THUC (24H)
                             ================================== -->

                        <div class="planme-time-field">

                            <label for="event-end-hour">
                                Giờ kết thúc (24h)
                            </label>

                            <div class="planme-time-picker">

                                <select id="event-end-hour"
                                        aria-label="Chọn giờ kết thúc"
                                        required>

                                    <option value="">
                                        Chọn giờ
                                    </option>

                                </select>

                                <span class="time-separator"
                                      aria-hidden="true">
                                    :
                                </span>

                                <select id="event-end-minute"
                                        aria-label="Chọn phút kết thúc"
                                        required>

                                    <option value="">
                                        Chọn phút
                                    </option>

                                </select>

                            </div>

                            <input type="hidden"
                                   id="event-end"
                                   name="gio-ket-thuc"
                                   value="">

                            <small>
                                Giờ kết thúc phải sau giờ bắt đầu.
                            </small>

                        </div>

                        <!-- LOAI SU KIEN -->
                        <p>
                            <label for="event-category">
                                Loại sự kiện
                            </label>

                            <select id="event-category"
                                    name="loai-su-kien">

                                <option value="hoc-tap">
                                    Học tập
                                </option>

                                <option value="cong-viec">
                                    Công việc
                                </option>

                                <option value="ca-nhan">
                                    Cá nhân
                                </option>

                                <option value="deadline">
                                    Deadline
                                </option>

                            </select>

                        </p>

                        <p>
                            <label for="event-color">Màu sắc sự kiện</label>
                            <select id="event-color" name="mau-sac">
                                <option value="">Mặc định theo loại sự kiện</option>
                                <option value="#65B9A8">Xanh mint</option>
                                <option value="#7DA7E8">Xanh dương</option>
                                <option value="#B49ADD">Tím</option>
                                <option value="#E99EB4">Hồng</option>
                                <option value="#ECAF77">Cam</option>
                                <option value="#E4C36D">Vàng</option>
                                <option value="#DD8585">Đỏ</option>
                                <option value="#A8B5BD">Xám</option>
                            </select>
                            <span id="event-color-preview" class="planme-color-preview" aria-hidden="true"></span>
                        </p>

                        <!-- MO TA SU KIEN -->
                        <p>
                            <label for="event-description">
                                Mô tả
                            </label>

                            <textarea id="event-description"
                                      name="mo-ta"
                                      rows="4"
                                      placeholder="Nhập nội dung chi tiết của sự kiện..."></textarea>
                        </p>

                        <!-- NUT LUU -->
                        <button type="submit"
                                id="save-event-button">
                            Lưu sự kiện
                        </button>

                        <!-- HUY CHINH SUA -->
                        <button type="button"
                                id="cancel-edit-button"
                                hidden>
                            Hủy chỉnh sửa
                        </button>

                        <!-- XOA SU KIEN -->
                        <button type="button"
                                id="delete-event-button"
                                hidden>
                            Xóa sự kiện
                        </button>

                        <!-- NHAP LAI -->
                        <button type="reset"
                                id="reset-event-button">
                            Nhập lại
                        </button>

                    </fieldset>

                </form>

            </section>

        </main>

        <!-- FOOTER -->
        <footer class="calendar-footer">

            <p>
                &copy; 2026 PlanMe.
                Quản lý lịch cá nhân.
            </p>

        </footer>

    </div>

</body>
</html>
