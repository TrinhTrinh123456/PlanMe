
<?php
// ==========================================
// PLANME - API CONG VIEC & DEADLINE
// PHP + MYSQL + PDO + SESSION
// ==========================================

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// ==========================================
// 1. HAM TRA KET QUA JSON
// ==========================================

function respond($status, $data)
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// 2. KIEM TRA DANG NHAP
// ==========================================

$userId = filter_var(
    $_SESSION['planme_user']['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$userId) {
    respond(401, [
        'ok' => false,
        'message' => 'Bạn cần đăng nhập trước.'
    ]);
}

// ==========================================
// 3. KET NOI DATABASE
// ==========================================

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/phan-quyen.php';
$authorizedUser = planme_current_user($pdo);
if (!$authorizedUser) { respond(401, ['ok' => false, 'message' => 'Phiên đăng nhập không hợp lệ hoặc tài khoản đã bị khóa.']); }
if ($authorizedUser['vai_tro'] !== 'user') { respond(403, ['ok' => false, 'message' => 'Không có quyền sử dụng API cá nhân.']); }

if (empty($_SESSION['planme_tasks_csrf'])) {
    $_SESSION['planme_tasks_csrf'] =
        bin2hex(random_bytes(32));
}

$csrf = $_SESSION['planme_tasks_csrf'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {

    // ======================================
    // 4. LAY DANH SACH CONG VIEC
    // ======================================

    if ($method === 'GET') {

        $stmt = $pdo->prepare(
            "SELECT
                id,
                ten_cong_viec AS name,
                mo_ta AS description,
                DATE_FORMAT(
                    han_hoan_thanh,
                    '%Y-%m-%d'
                ) AS dueDate,
                da_hoan_thanh AS completed
             FROM cong_viec
             WHERE nguoi_dung_id = :uid
             ORDER BY han_hoan_thanh ASC, id DESC"
        );

        $stmt->execute([
            ':uid' => $userId
        ]);

        $tasks = $stmt->fetchAll();

        foreach ($tasks as &$task) {
            $task['id'] = (string) $task['id'];
            $task['description'] =
                $task['description'] ?? '';
            $task['completed'] =
                (bool) $task['completed'];
        }

        unset($task);

        respond(200, [
            'ok' => true,
            'tasks' => $tasks,
            'csrf_token' => $csrf
        ]);
    }

    // ======================================
    // 5. CHI CHO PHEP POST DE THAY DOI
    // ======================================

    if ($method !== 'POST') {

        header('Allow: GET, POST');

        respond(405, [
            'ok' => false,
            'message' => 'Phương thức không hỗ trợ.'
        ]);
    }

    $data = json_decode(
        file_get_contents('php://input') ?: '',
        true
    );

    if (!is_array($data)) {
        respond(400, [
            'ok' => false,
            'message' => 'Dữ liệu không hợp lệ.'
        ]);
    }

    // ======================================
    // 6. KIEM TRA CSRF TOKEN
    // ======================================

    $token = $data['csrf_token'] ?? null;

    if (
        !is_string($token) ||
        !hash_equals($csrf, $token)
    ) {
        respond(403, [
            'ok' => false,
            'message' => 'Phiên thao tác không hợp lệ.'
        ]);
    }

    $action = $data['action'] ?? '';

    if (!in_array(
        $action,
        ['create', 'update', 'delete', 'toggle'],
        true
    )) {
        respond(400, [
            'ok' => false,
            'message' => 'Thao tác không hợp lệ.'
        ]);
    }

    // ======================================
    // 7. KIEM TRA QUYEN DOI VOI CONG VIEC
    // ======================================

    $taskId = null;

    if ($action !== 'create') {

        $taskId = filter_var(
            $data['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$taskId) {
            respond(422, [
                'ok' => false,
                'message' => 'Mã công việc không hợp lệ.'
            ]);
        }

        $check = $pdo->prepare(
            'SELECT id
             FROM cong_viec
             WHERE id = :id
               AND nguoi_dung_id = :uid
             LIMIT 1'
        );

        $check->execute([
            ':id' => $taskId,
            ':uid' => $userId
        ]);

        if (!$check->fetch()) {
            respond(404, [
                'ok' => false,
                'message' =>
                    'Không tìm thấy công việc của bạn.'
            ]);
        }
    }

    // ======================================
    // 8. XOA CONG VIEC
    // ======================================

    if ($action === 'delete') {

        $stmt = $pdo->prepare(
            'DELETE FROM cong_viec
             WHERE id = :id
               AND nguoi_dung_id = :uid'
        );

        $stmt->execute([
            ':id' => $taskId,
            ':uid' => $userId
        ]);

        respond(200, [
            'ok' => true,
            'message' => 'Đã xóa công việc.'
        ]);
    }

    // ======================================
    // 9. DANH DAU HOAN THANH
    // ======================================

    if ($action === 'toggle') {

        $completed = $data['completed'] ?? null;

        if (
            !is_bool($completed) &&
            $completed !== 0 &&
            $completed !== 1
        ) {
            respond(422, [
                'ok' => false,
                'message' =>
                    'Trạng thái hoàn thành không hợp lệ.'
            ]);
        }

        $completed = (bool) $completed;

        $stmt = $pdo->prepare(
            'UPDATE cong_viec
             SET da_hoan_thanh = :completed
             WHERE id = :id
               AND nguoi_dung_id = :uid'
        );

        $stmt->execute([
            ':completed' => (int) $completed,
            ':id' => $taskId,
            ':uid' => $userId
        ]);

        respond(200, [
            'ok' => true,
            'message' => 'Đã cập nhật trạng thái.',
            'completed' => $completed
        ]);
    }

    // ======================================
    // 10. KIEM TRA DU LIEU THEM / SUA
    // ======================================

    $name = $data['name'] ?? null;
    $description = $data['description'] ?? '';
    $dueDate = $data['dueDate'] ?? null;

    if (
        !is_string($name) ||
        !is_string($description) ||
        !is_string($dueDate)
    ) {
        respond(422, [
            'ok' => false,
            'message' =>
                'Vui lòng nhập đầy đủ thông tin công việc.'
        ]);
    }

    $name = trim($name);
    $description = trim($description);

    $nameLength = function_exists('mb_strlen')
        ? mb_strlen($name, 'UTF-8')
        : strlen($name);

    $dateObj = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dueDate
    );

    $validDate =
        $dateObj !== false &&
        $dateObj->format('Y-m-d') === $dueDate;

    if (
        $nameLength < 3 ||
        $nameLength > 100 ||
        !$validDate ||
        strlen($description) > 5000
    ) {
        respond(422, [
            'ok' => false,
            'message' =>
                'Kiểm tra lại tên, hạn hoàn thành và mô tả.'
        ]);
    }

    // ======================================
    // 11. THEM CONG VIEC
    // ======================================

    if ($action === 'create') {

        $stmt = $pdo->prepare(
            'INSERT INTO cong_viec
                (
                    nguoi_dung_id,
                    ten_cong_viec,
                    mo_ta,
                    han_hoan_thanh,
                    da_hoan_thanh
                )
             VALUES
                (
                    :uid,
                    :name,
                    :description,
                    :dueDate,
                    0
                )'
        );

        $stmt->execute([
            ':uid' => $userId,
            ':name' => $name,
            ':description' => $description,
            ':dueDate' => $dueDate
        ]);

        $taskId = (int) $pdo->lastInsertId();

        $message = 'Đã thêm công việc.';

    } else {

        // ==================================
        // 12. CAP NHAT CONG VIEC
        // ==================================

        $stmt = $pdo->prepare(
            'UPDATE cong_viec
             SET
                ten_cong_viec = :name,
                mo_ta = :description,
                han_hoan_thanh = :dueDate
             WHERE id = :id
               AND nguoi_dung_id = :uid'
        );

        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':dueDate' => $dueDate,
            ':id' => $taskId,
            ':uid' => $userId
        ]);

        $message = 'Đã cập nhật công việc.';
    }

    // ======================================
    // 13. TRA KET QUA
    // ======================================

    respond(200, [
        'ok' => true,
        'message' => $message,
        'task' => [
            'id' => (string) $taskId,
            'name' => $name,
            'description' => $description,
            'dueDate' => $dueDate
        ]
    ]);

} catch (PDOException $ex) {

    error_log(
        'PlanMe tasks API: ' .
        $ex->getMessage()
    );

    respond(500, [
        'ok' => false,
        'message' =>
            'Có lỗi cơ sở dữ liệu. Vui lòng thử lại.'
    ]);
}
