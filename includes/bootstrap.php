<?php
// include ไฟล์นี้ที่หัวทุกหน้า
declare(strict_types=1);

require_once __DIR__ . '/config.php';

date_default_timezone_set('Asia/Bangkok');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ให้ mysqli throw exception ไม่งั้น rollback ไม่ทำงาน
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('<div style="font-family:sans-serif;padding:40px;max-width:560px;margin:auto">'
        . '<h2>เชื่อมต่อฐานข้อมูลไม่สำเร็จ</h2>'
        . '<p>ตรวจสอบว่าเปิด MySQL แล้ว และนำเข้าไฟล์ <code>database/dormitory_db.sql</code> เรียบร้อย '
        . 'จากนั้นตรวจค่าใน <code>includes/config.php</code></p></div>');
}

function db(): mysqli
{
    global $conn;
    return $conn;
}

function q(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $params = array_values($params);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    $res = q($sql, $params)->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function db_one(string $sql, array $params = []): ?array
{
    $res = q($sql, $params)->get_result();
    return $res ? ($res->fetch_assoc() ?: null) : null;
}

function db_val(string $sql, array $params = [])
{
    $row = db_one($sql, $params);
    return $row ? array_values($row)[0] : null;
}

function db_exec(string $sql, array $params = []): int
{
    return q($sql, $params)->affected_rows;
}

// next_id('bill','bill_id','BIL') => BIL015
function next_id(string $table, string $column, string $prefix, int $pad = 3): string
{
    $start = strlen($prefix) + 1;
    $max = db_val(
        "SELECT MAX(CAST(SUBSTRING($column, $start) AS UNSIGNED)) FROM $table WHERE $column LIKE ?",
        [$prefix . '%']
    );
    return $prefix . str_pad((string)((int)$max + 1), $pad, '0', STR_PAD_LEFT);
}

function transaction(callable $fn)
{
    db()->begin_transaction();
    try {
        $result = $fn();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

// csrf
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(403);
        exit('หน้าเว็บหมดอายุ กรุณากลับไปรีเฟรชหน้าแล้วลองใหม่อีกครั้ง');
    }
}

function is_logged_in(): bool
{
    return isset($_SESSION['role']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if ($_SESSION['role'] !== $role) {
        flash('warning', 'คุณไม่มีสิทธิ์เข้าถึงหน้านั้น');
        redirect('index.php');
    }
}

function tenant_id(): string
{
    return (string)($_SESSION['tenant_id'] ?? '');
}

function active_contract(string $tenantId): ?array
{
    return db_one(
        "SELECT c.*, r.room_type, r.monthly_rent, r.floor
         FROM contract c JOIN room r ON r.room_id = c.room_id
         WHERE c.tenant_id = ? AND c.contract_status = 'active'
         ORDER BY c.start_date DESC LIMIT 1",
        [$tenantId]
    );
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function money($amount, bool $symbol = true): string
{
    return ($symbol ? '฿' : '') . number_format((float)$amount, 2);
}

const THAI_MONTHS = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
const THAI_MONTHS_SHORT = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
    'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

function thai_date(?string $date, bool $withTime = false): string
{
    if (empty($date) || str_starts_with($date, '0000')) {
        return '-';
    }
    $ts = strtotime($date);
    $out = date('j', $ts) . ' ' . THAI_MONTHS_SHORT[(int)date('n', $ts)] . ' ' . ((int)date('Y', $ts) + 543);
    if ($withTime) {
        $out .= ' ' . date('H:i', $ts) . ' น.';
    }
    return $out;
}

function thai_month(?string $ym, bool $short = false): string
{
    if (empty($ym)) {
        return '-';
    }
    [$y, $m] = array_map('intval', explode('-', $ym));
    return ($short ? THAI_MONTHS_SHORT[$m] : THAI_MONTHS[$m]) . ' ' . ($y + 543);
}

function days_until(string $date): int
{
    $today = new DateTime('today');
    $target = new DateTime($date);
    return (int)$today->diff($target)->format('%r%a');
}

function badge(string $text, string $tone): string
{
    return '<span class="chip chip-' . e($tone) . '">' . e($text) . '</span>';
}

function room_status_badge(string $status): string
{
    $map = ['ว่าง' => 'success', 'ไม่ว่าง' => 'info', 'จอง' => 'warning', 'ปิดปรับปรุง' => 'muted'];
    return badge($status, $map[$status] ?? 'muted');
}

function repair_badge(?string $status): string
{
    $map = ['รอดำเนินการ' => 'muted', 'รอคิวช่าง' => 'warning', 'กำลังดำเนินการ' => 'info',
        'เสร็จสิ้น' => 'success', 'ยกเลิก' => 'danger'];
    return badge($status ?? '-', $map[$status] ?? 'muted');
}

function payment_badge(?string $status): string
{
    $map = ['pending' => ['รอตรวจสอบ', 'warning'], 'verified' => ['อนุมัติแล้ว', 'success'],
        'rejected' => ['ไม่ผ่าน', 'danger']];
    [$t, $c] = $map[$status] ?? ['-', 'muted'];
    return badge($t, $c);
}

function bill_badge(array $bill, ?string $payStatus = null): string
{
    if ($bill['bill_status'] === 'paid') {
        return badge('ชำระแล้ว', 'success');
    }
    if ($payStatus === 'pending') {
        return badge('รอตรวจสอบสลิป', 'warning');
    }
    if (!empty($bill['due_date']) && $bill['due_date'] < date('Y-m-d')) {
        return badge('เกินกำหนด', 'danger');
    }
    return badge('รอชำระ', 'accent');
}

function settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db_all('SELECT setting_key, setting_value FROM setting') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache;
}

function setting(string $key, $default = '')
{
    return settings()[$key] ?? $default;
}

// คืนชื่อไฟล์ หรือ null ถ้าไม่ได้แนบ
function handle_image_upload(string $field, string $prefix, bool $required = false): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new RuntimeException('กรุณาแนบไฟล์รูปภาพ');
        }
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('อัปโหลดไฟล์ไม่สำเร็จ (รหัส ' . $file['error'] . ')');
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('ไฟล์มีขนาดใหญ่เกิน 5 MB');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('รองรับเฉพาะไฟล์ JPG, PNG หรือ WEBP');
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('ไม่สามารถบันทึกไฟล์ได้');
    }
    return $name;
}

function apply_late_penalties(): void
{
    $perDay = (float)setting('penalty_per_day', '0');
    $cap = (float)setting('penalty_cap', '0');
    if ($cap <= 0) {
        $cap = 999999;
    }
    db_exec(
        "UPDATE bill b
         SET b.penalty_total = LEAST(GREATEST(DATEDIFF(CURDATE(), b.due_date), 0) * ?, ?),
             b.net_total = b.room_rent + b.electric_total + b.water_total
                           + LEAST(GREATEST(DATEDIFF(CURDATE(), b.due_date), 0) * ?, ?)
         WHERE b.bill_status = 'pending'
           AND b.due_date < CURDATE()
           AND NOT EXISTS (SELECT 1 FROM payment p WHERE p.bill_id = b.bill_id AND p.verify_status = 'pending')",
        [$perDay, $cap, $perDay, $cap]
    );
}

if (is_logged_in()) {
    apply_late_penalties();
}
