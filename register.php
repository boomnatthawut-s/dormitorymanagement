<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    $username = $in['username'] ?? '';
    $password = (string)($_POST['password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) {
        $errors['username'] = 'ใช้ตัวอักษรภาษาอังกฤษ ตัวเลข _ หรือ . ความยาว 4-30 ตัว';
    } elseif (db_val('SELECT COUNT(*) FROM tenant WHERE tenant_username = ?', [$username])
        || db_val('SELECT COUNT(*) FROM admin WHERE admin_username = ?', [$username])) {
        $errors['username'] = 'ชื่อผู้ใช้นี้ถูกใช้แล้ว';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== ($_POST['password_confirm'] ?? '')) {
        $errors['password_confirm'] = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
    }
    foreach (['tenant_fname' => 'ชื่อ', 'tenant_lname' => 'นามสกุล'] as $k => $label) {
        if (($in[$k] ?? '') === '') {
            $errors[$k] = 'กรุณากรอก' . $label;
        }
    }
    if (!preg_match('/^0\d{9}$/', $in['tenant_phone'] ?? '')) {
        $errors['tenant_phone'] = 'เบอร์โทรศัพท์ 10 หลัก ขึ้นต้นด้วย 0';
    }
    $room = db_one('SELECT * FROM room WHERE room_id = ?', [$in['room_id'] ?? '']);
    if (!$room || $room['room_status'] !== 'ว่าง') {
        $errors['room_id'] = 'กรุณาเลือกห้องที่ว่างอยู่';
    }
    $start = $in['start_date'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || $start < date('Y-m-d')) {
        $errors['start_date'] = 'เลือกวันที่เข้าพักตั้งแต่วันนี้เป็นต้นไป';
    }
    if (($in['parent_fname'] ?? '') !== '' && !preg_match('/^0\d{9}$/', $in['parent_phone'] ?? '')) {
        $errors['parent_phone'] = 'กรุณากรอกเบอร์ผู้ปกครอง 10 หลัก';
    }

    if (!$errors) {
        try {
            $tenantId = transaction(function () use ($in, $username, $password, $start) {
                // FOR UPDATE กันจองห้องเดียวกันพร้อมกัน
                $status = db_val('SELECT room_status FROM room WHERE room_id = ? FOR UPDATE', [$in['room_id']]);
                if ($status !== 'ว่าง') {
                    throw new RuntimeException('ห้องนี้เพิ่งถูกจองไปแล้ว กรุณาเลือกห้องอื่น');
                }
                $tid = next_id('tenant', 'tenant_id', 'T', 3);
                db_exec(
                    "INSERT INTO tenant (tenant_id, tenant_username, tenant_password, tenant_fname, tenant_lname, tenant_phone, tenant_lineid, tenant_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')",
                    [$tid, $username, password_hash($password, PASSWORD_DEFAULT), $in['tenant_fname'], $in['tenant_lname'],
                        $in['tenant_phone'], $in['tenant_lineid'] ?: null]
                );
                $end = date('Y-m-d', strtotime($start . ' +1 year -1 day'));
                db_exec(
                    "INSERT INTO contract (contract_id, start_date, end_date, deposit_total, contract_status, room_id, tenant_id)
                     VALUES (?, ?, ?, ?, 'pending', ?, ?)",
                    [next_id('contract', 'contract_id', 'CNT', 3), $start, $end, setting('deposit_default', '5000'), $in['room_id'], $tid]
                );
                db_exec("UPDATE room SET room_status = 'จอง' WHERE room_id = ?", [$in['room_id']]);
                if (($in['parent_fname'] ?? '') !== '') {
                    db_exec(
                        'INSERT INTO parent (parent_id, tenant_id, parent_fname, parent_lname, relation_tenant, parent_phone, parent_address)
                         VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [next_id('parent', 'parent_id', 'P', 3), $tid, $in['parent_fname'], $in['parent_lname'] ?? '',
                            $in['relation_tenant'] ?? '', $in['parent_phone'], $in['parent_address'] ?? '']
                    );
                }
                return $tid;
            });
            flash('success', "ส่งคำขอเข้าพักเรียบร้อย (รหัสผู้เช่า $tenantId) ผู้ดูแลจะตรวจสอบและอนุมัติ จากนั้นจึงเข้าสู่ระบบได้");
            redirect('login.php');
        } catch (RuntimeException $e) {
            $errors['room_id'] = $e->getMessage();
        }
    }
}

$rooms = db_all("SELECT r.*, (SELECT GROUP_CONCAT(asset_name SEPARATOR ' · ') FROM room_asset a WHERE a.room_id = r.room_id) AS assets
                 FROM room r WHERE room_status = 'ว่าง' ORDER BY floor, room_id");
$selectedRoom = $_POST['room_id'] ?? ($_GET['room'] ?? '');

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}
function invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>สมัครเข้าพัก · <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=<?= filemtime(__DIR__ . '/assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .room-option input { position: absolute; opacity: 0; }
        .room-option .room-tile { cursor: pointer; height: 100%; }
        .room-option input:checked + .room-tile { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(15,118,110,.18); background: var(--primary-soft); }
        .room-option input:focus-visible + .room-tile { outline: 2px solid var(--primary); outline-offset: 2px; }
    </style>
</head>
<body style="background:var(--bg)">
<div class="container py-4 py-md-5" style="max-width: 880px">
    <a href="login.php" class="brand mb-4" style="color:var(--ink)">
        <span class="brand-mark"><i class="bi bi-buildings"></i></span>
        <span><span class="brand-name"><?= e(APP_NAME) ?></span><span class="brand-sub text-muted">ระบบบริหารจัดการหอพัก</span></span>
    </a>

    <div class="panel">
        <div class="panel-body p-4 p-md-5">
            <h1 style="font-size:28px" class="mb-1">สมัครเข้าพัก</h1>
            <p class="text-muted">เจ้าหน้าที่จะโทรยืนยันและอนุมัติก่อน จึงจะเข้าระบบได้</p>

            <?php if ($errors): ?>
                <div class="alert alert-soft-danger"><i class="bi bi-exclamation-circle me-1"></i>กรุณาตรวจสอบข้อมูลที่ไฮไลต์ไว้ (<?= count($errors) ?> รายการ)</div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <div class="form-section"><i class="bi bi-door-open"></i> 1. เลือกห้องพัก</div>
                <?php if (!$rooms): ?>
                    <div class="empty panel"><i class="bi bi-door-closed"></i><div class="title">ขณะนี้ห้องเต็มทุกห้อง</div>กรุณาติดต่อสำนักงาน โทร <?= e(setting('dorm_phone')) ?></div>
                <?php else: ?>
                    <div class="room-grid" role="radiogroup" aria-label="ห้องที่ว่าง">
                        <?php foreach ($rooms as $r): ?>
                            <label class="room-option position-relative">
                                <input type="radio" name="room_id" value="<?= e($r['room_id']) ?>" <?= $selectedRoom === $r['room_id'] ? 'checked' : '' ?> required>
                                <span class="room-tile" data-status="ว่าง">
                                    <span class="no d-block"><?= e($r['room_id']) ?></span>
                                    <span class="type d-block">ชั้น <?= (int)$r['floor'] ?> · <?= e($r['room_type']) ?></span>
                                    <span class="d-block fw-semibold mt-2 num"><?= money($r['monthly_rent']) ?><span class="text-muted fw-normal small"> /เดือน</span></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= field_error($errors, 'room_id') ?>
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label" for="start_date">วันที่ต้องการเข้าพัก</label>
                            <input type="date" id="start_date" name="start_date" class="form-control<?= invalid($errors, 'start_date') ?>" min="<?= date('Y-m-d') ?>" value="<?= old('start_date', date('Y-m-d', strtotime('+3 day'))) ?>" required>
                            <?= field_error($errors, 'start_date') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">เงินประกันแรกเข้า</label>
                            <input type="text" class="form-control" value="<?= money(setting('deposit_default', 5000)) ?> (ชำระวันทำสัญญา)" disabled>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-section"><i class="bi bi-person"></i> 2. ข้อมูลผู้เช่า</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="tenant_fname">ชื่อ</label>
                        <input id="tenant_fname" name="tenant_fname" class="form-control<?= invalid($errors, 'tenant_fname') ?>" value="<?= old('tenant_fname') ?>" required>
                        <?= field_error($errors, 'tenant_fname') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant_lname">นามสกุล</label>
                        <input id="tenant_lname" name="tenant_lname" class="form-control<?= invalid($errors, 'tenant_lname') ?>" value="<?= old('tenant_lname') ?>" required>
                        <?= field_error($errors, 'tenant_lname') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant_phone">เบอร์โทรศัพท์</label>
                        <input id="tenant_phone" name="tenant_phone" inputmode="numeric" maxlength="10" placeholder="0812345678" class="form-control<?= invalid($errors, 'tenant_phone') ?>" value="<?= old('tenant_phone') ?>" required>
                        <?= field_error($errors, 'tenant_phone') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant_lineid">LINE ID <span class="text-muted fw-normal">(ไม่บังคับ)</span></label>
                        <input id="tenant_lineid" name="tenant_lineid" class="form-control" value="<?= old('tenant_lineid') ?>">
                    </div>
                </div>

                <div class="form-section"><i class="bi bi-key"></i> 3. บัญชีสำหรับเข้าสู่ระบบ</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="username">ชื่อผู้ใช้</label>
                        <input id="username" name="username" autocomplete="username" class="form-control<?= invalid($errors, 'username') ?>" value="<?= old('username') ?>" required>
                        <?= field_error($errors, 'username') ?: '<div class="form-text">ภาษาอังกฤษหรือตัวเลข 4-30 ตัว</div>' ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="password">รหัสผ่าน</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" class="form-control<?= invalid($errors, 'password') ?>" required>
                        <?= field_error($errors, 'password') ?: '<div class="form-text">อย่างน้อย 6 ตัวอักษร</div>' ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="password_confirm">ยืนยันรหัสผ่าน</label>
                        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" class="form-control<?= invalid($errors, 'password_confirm') ?>" required>
                        <?= field_error($errors, 'password_confirm') ?>
                    </div>
                </div>

                <div class="form-section"><i class="bi bi-telephone"></i> 4. ผู้ปกครอง / ผู้ติดต่อฉุกเฉิน</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="parent_fname">ชื่อ</label>
                        <input id="parent_fname" name="parent_fname" class="form-control" value="<?= old('parent_fname') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="parent_lname">นามสกุล</label>
                        <input id="parent_lname" name="parent_lname" class="form-control" value="<?= old('parent_lname') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="relation_tenant">ความสัมพันธ์</label>
                        <input id="relation_tenant" name="relation_tenant" list="relations" class="form-control" value="<?= old('relation_tenant') ?>">
                        <datalist id="relations"><option value="บิดา"><option value="มารดา"><option value="พี่"><option value="ญาติ"><option value="ผู้ปกครอง"></datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="parent_phone">เบอร์โทรศัพท์</label>
                        <input id="parent_phone" name="parent_phone" inputmode="numeric" maxlength="10" class="form-control<?= invalid($errors, 'parent_phone') ?>" value="<?= old('parent_phone') ?>">
                        <?= field_error($errors, 'parent_phone') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="parent_address">ที่อยู่</label>
                        <textarea id="parent_address" name="parent_address" rows="2" class="form-control" placeholder="บ้านเลขที่ ถนน ตำบล อำเภอ จังหวัด รหัสไปรษณีย์"><?= old('parent_address') ?></textarea>
                    </div>
                </div>

                <div class="d-flex flex-column flex-md-row gap-2 justify-content-between align-items-md-center mt-4 pt-3 border-top">
                    <a href="login.php" class="text-muted"><i class="bi bi-arrow-left me-1"></i>มีบัญชีอยู่แล้ว? เข้าสู่ระบบ</a>
                    <button type="submit" class="btn btn-primary btn-lg px-4" <?= $rooms ? '' : 'disabled' ?>>ส่งคำขอเข้าพัก</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
