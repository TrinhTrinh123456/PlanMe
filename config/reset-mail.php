<?php
// Chỉ bật khi đã xác nhận dịch vụ gửi thư hoạt động.
return [
    'enabled' => getenv('PLANME_RESET_ENABLED') === '1',
    'base_url' => getenv('PLANME_RESET_BASE_URL') ?: 'http://127.0.0.1:8000',
    'from' => getenv('PLANME_RESET_FROM') ?: 'planme@example.test',
];
