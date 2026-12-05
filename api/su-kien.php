
<?php
// ===========================================
// PLANME - API QUẢN LÝ SỰ KIỆN
// PHP + MYSQL + PDO + SESSION
// ===========================================

// Cấu hình PHP Session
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

// Trả dữ liệu dưới dạng JSON
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

// Hàm trả kết quả cho JavaScript
function respond(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ===========================================
// 1. KIỂM TRA TÀI KHOẢN ĐĂNG NHẬP
// ===========================================

$userId = filter_var(
    $_SESSION['planme_user']['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false || $userId === null) {
    respond(401, [
        'ok' => false,
        'message' => 'Bạn cần đăng nhập trước.'
    ]);
}

// Kết nối MySQL
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/phan-quyen.php';
$authorizedUser = planme_current_user($pdo);
if (!$authorizedUser) { respond(401, ['ok' => false, 'message' => 'Phiên đăng nhập không hợp lệ hoặc tài khoản đã bị khóa.']); }
if ($authorizedUser['vai_tro'] !== 'user') { respond(403, ['ok' => false, 'message' => 'Không có quyền sử dụng API cá nhân.']); }

// Token bảo vệ thao tác tạo, sửa, xóa
if (empty($_SESSION['planme_events_csrf'])) {
    $_SESSION['planme_events_csrf'] =
        bin2hex(random_bytes(32));
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {

    // =======================================
    // 2. LẤY SỰ KIỆN CỦA NGƯỜI ĐĂNG NHẬP
    // =======================================

    if ($method === 'GET') {

        $sql = "
            SELECT
                id,
                ten_su_kien AS name,
                DATE_FORMAT(ngay, '%Y-%m-%d') AS date,
                TIME_FORMAT(gio_bat_dau, '%H:%i') AS start,
                TIME_FORMAT(gio_ket_thuc, '%H:%i') AS end,
                ca_ngay AS allDay,
                mau_sac AS color,
                loai AS category,
                mo_ta AS description

            FROM su_kien

            WHERE nguoi_dung_id = :uid

            ORDER BY ngay, ca_ngay DESC, gio_bat_dau, id
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':uid' => $userId
        ]);

        $events = $stmt->fetchAll();

        foreach ($events as &$event) {
            $event['id'] = (string) $event['id'];
            $event['allDay'] = (bool) $event['allDay'];
            $event['description'] =
                $event['description'] ?? '';
        }

        unset($event);

        respond(200, [
            'ok' => true,
            'events' => $events,
            'csrf_token' =>
                $_SESSION['planme_events_csrf']
        ]);
    }

    // Chỉ cho phép GET và POST
    if ($method !== 'POST') {

        header('Allow: GET, POST');

        respond(405, [
            'ok' => false,
            'message' => 'Phương thức không hỗ trợ.'
        ]);
    }

    // =======================================
    // 3. NHẬN DỮ LIỆU TỪ JAVASCRIPT
    // =======================================

    $payload = json_decode(
        file_get_contents('php://input') ?: '',
        true
    );

    if (!is_array($payload)) {
        respond(400, [
            'ok' => false,
            'message' => 'Dữ liệu JSON không hợp lệ.'
        ]);
    }

    // Kiểm tra CSRF
    $token = $payload['csrf_token'] ?? null;

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['planme_events_csrf'],
            $token
        )
    ) {
        respond(403, [
            'ok' => false,
            'message' => 'Phiên thao tác không hợp lệ.'
        ]);
    }

    $action = $payload['action'] ?? null;

    if (
        !in_array(
            $action,
            ['create', 'update', 'delete'],
            true
        )
    ) {
        respond(400, [
            'ok' => false,
            'message' => 'Thao tác không hợp lệ.'
        ]);
    }

    // =======================================
    // 4. KIỂM TRA QUYỀN SỬA / XÓA
    // =======================================

    $eventId = null;

    if ($action !== 'create') {

        $eventId = filter_var(
            $payload['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($eventId === false || $eventId === null) {
            respond(422, [
                'ok' => false,
                'message' => 'Mã sự kiện không hợp lệ.'
            ]);
        }

        // Bắt buộc sự kiện thuộc người đang đăng nhập
        $check = $pdo->prepare(
            'SELECT id
             FROM su_kien
             WHERE id = :id
               AND nguoi_dung_id = :uid
             LIMIT 1'
        );

        $check->execute([
            ':id' => $eventId,
            ':uid' => $userId
        ]);

        if (!$check->fetch()) {
            respond(404, [
                'ok' => false,
                'message' =>
                    'Không tìm thấy sự kiện của bạn.'
            ]);
        }
    }

    // =======================================
    // 5. XÓA SỰ KIỆN
    // =======================================

    if ($action === 'delete') {

        $stmt = $pdo->prepare(
            'DELETE FROM su_kien
             WHERE id = :id
               AND nguoi_dung_id = :uid'
        );

        $stmt->execute([
            ':id' => $eventId,
            ':uid' => $userId
        ]);

        respond(200, [
            'ok' => true,
            'message' => 'Đã xóa sự kiện.'
        ]);
    }

    // =======================================
    // 6. KIỂM TRA DỮ LIỆU THÊM / SỬA
    // =======================================

    $name = $payload['name'] ?? null;
    $date = $payload['date'] ?? null;
    $start = $payload['start'] ?? null;
    $end = $payload['end'] ?? null;
    $category = $payload['category'] ?? null;
    $description = $payload['description'] ?? '';
    $allDay = $payload['allDay'] ?? false;
    $color = $payload['color'] ?? null;
    if ($color === '') $color = null;

    if (!is_bool($allDay) || ($color !== null &&
        (!is_string($color) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $color)))) {
        respond(422, ['ok' => false, 'message' => 'Kiểm tra lại lựa chọn cả ngày và màu sắc.']);
    }
    if ($color !== null) $color = strtoupper($color);
    if ($allDay) { $start = null; $end = null; }

    if (
        !is_string($name) ||
        !is_string($date) ||
        (!$allDay && (!is_string($start) || !is_string($end))) ||
        !is_string($category) ||
        !is_string($description)
    ) {
        respond(422, [
            'ok' => false,
            'message' =>
                'Thiếu thông tin sự kiện hợp lệ.'
        ]);
    }

    $name = trim($name);
    $description = trim($description);

    // Ngày hợp lệ theo YYYY-MM-DD
    $parsedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    $dateValid =
        $parsedDate !== false &&
        $parsedDate->format('Y-m-d') === $date;

    // Thời gian hợp lệ theo HH:MM
    $timePattern =
        '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/';

    $nameLength = function_exists('mb_strlen')
        ? mb_strlen($name, 'UTF-8')
        : strlen($name);

    if (
        $name === '' ||
        $nameLength > 100 ||
        !$dateValid ||
        (!$allDay && (!preg_match($timePattern, $start) ||
            !preg_match($timePattern, $end) || $end <= $start)) ||
        !in_array(
            $category,
            ['study', 'work', 'personal', 'deadline'],
            true
        ) ||
        strlen($description) > 5000
    ) {
        respond(422, [
            'ok' => false,
            'message' =>
                'Kiểm tra lại tên, ngày, giờ, loại và mô tả sự kiện.'
        ]);
    }

    $params = [
        ':name' => $name,
        ':date' => $date,
        ':start' => $start,
        ':end' => $end,
        ':all_day' => (int) $allDay,
        ':color' => $color,
        ':category' => $category,
        ':description' => $description,
        ':uid' => $userId
    ];

    // =======================================
    // 7. THÊM SỰ KIỆN MỚI
    // =======================================

    if ($action === 'create') {

        $sql = "
            INSERT INTO su_kien
                (
                    nguoi_dung_id,
                    ten_su_kien,
                    ngay,
                    gio_bat_dau,
                    gio_ket_thuc,
                    ca_ngay,
                    mau_sac,
                    loai,
                    mo_ta
                )

            VALUES
                (
                    :uid,
                    :name,
                    :date,
                    :start,
                    :end,
                    :all_day,
                    :color,
                    :category,
                    :description
                )
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);

        $eventId = (int) $pdo->lastInsertId();

    } else {

        // ===================================
        // 8. CẬP NHẬT SỰ KIỆN
        // ===================================

        $sql = "
            UPDATE su_kien

            SET
                ten_su_kien = :name,
                ngay = :date,
                gio_bat_dau = :start,
                gio_ket_thuc = :end,
                ca_ngay = :all_day,
                mau_sac = :color,
                loai = :category,
                mo_ta = :description

            WHERE id = :id
              AND nguoi_dung_id = :uid
        ";

        $params[':id'] = $eventId;

        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);
    }

    // =======================================
    // 9. TRẢ KẾT QUẢ CHO JAVASCRIPT
    // =======================================

    respond(200, [
        'ok' => true,

        'message' => $action === 'create'
            ? 'Đã thêm sự kiện.'
            : 'Đã cập nhật sự kiện.',

        'event' => [
            'id' => (string) $eventId,
            'name' => $name,
            'date' => $date,
            'start' => $start,
            'end' => $end,
            'allDay' => $allDay,
            'color' => $color,
            'category' => $category,
            'description' => $description
        ]
    ]);

} catch (PDOException $e) {

    error_log(
        'PlanMe events API error: ' .
        $e->getMessage()
    );

    respond(500, [
        'ok' => false,
        'message' =>
            'Lỗi cơ sở dữ liệu. Vui lòng thử lại.'
    ]);
}
