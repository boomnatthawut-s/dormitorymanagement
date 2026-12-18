<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('tenant');
$tid = tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'profile') {
            $fn = trim($_POST['fname'] ?? '');
            $ln = trim($_POST['lname'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            if ($fn === '' || $ln === '') {
                throw new RuntimeException('กรุณากรอกชื่อและนามสกุล');
            }
            if (!preg_match('/^0\d{9}$/', $phone)) {
                throw new RuntimeException('เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลัก ขึ้นต้นด้วย 0');
            }
            db_exec('UPDATE tenant SET tenant_fname = ?, tenant_lname = ?, tenant_phone = ?, tenant_lineid = ? WHERE tenant_id = ?',
                [$fn, $ln, $phone, trim($_POST['lineid'] ?? '') ?: null, $tid]);
            $_SESSION['fname'] = $fn;
            flash('success', 'บันทึกข้อมูลส่วนตัวแล้ว');
        } elseif ($action === 'parent') {
            $pPhone = trim($_POST['parent_phone'] ?? '');
            if ($pPhone !== '' && !preg_match('/^0\d{9}$/', $pPhone)) {
                throw new RuntimeException('เบอร์ผู้ปกครองต้องเป็นตัวเลข 10 หลัก');
            }
            $data = [trim($_POST['parent_fname'] ?? ''), trim($_POST['parent_lname'] ?? ''), trim($_POST['relation_tenant'] ?? ''), $pPhone, trim($_POST['parent_address'] ?? '')];
            $pid = db_val('SELECT parent_id FROM parent WHERE tenant_id = ? LIMIT 1', [$tid]);
            if ($pid) {
                db_exec('UPDATE parent SET parent_fname = ?, parent_lname = ?, relation_tenant = ?, parent_phone = ?, parent_address = ? WHERE parent_id = ?', [...$data, $pid]);
            } else {
                db_exec('INSERT INTO parent (parent_fname, parent_lname, relation_tenant, parent_phone, parent_address, parent_id, tenant_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [...$data, next_id('parent', 'parent_id', 'P', 3), $tid]);
            }
            flash('success', 'บันทึกข้อมูลผู้ติดต่อฉุกเฉินแล้ว');
        } elseif ($action === 'password') {
            $hash = db_val('SELECT tenant_password FROM tenant WHERE tenant_id = ?', [$tid]);
            $new = (string)($_POST['new_password'] ?? '');
            if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$hash)) {
                throw new RuntimeException('รหัสผ่านปัจจุบันไม่ถูกต้อง');
            }
            if (strlen($new) < 6) {
                throw new RuntimeException('รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร');
            }
            if ($new !== ($_POST['confirm_password'] ?? '')) {
                throw new RuntimeException('ยืนยันรหัสผ่านไม่ตรงกัน');
            }
            db_exec('UPDATE tenant SET tenant_password = ? WHERE tenant_id = ?', [password_hash($new, PASSWORD_DEFAULT), $tid]);
            flash('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('profile.php');
}

$user = db_one('SELECT * FROM tenant WHERE tenant_id = ?', [$tid]);
$parent = db_one('SELECT * FROM parent WHERE tenant_id = ? LIMIT 1', [$tid]) ?? [];

$pageTitle = 'ข้อมูลส่วนตัว';
$active = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ข้อมูลส่วนตัว</h1>
        <p>ชื่อผู้ใช้ <strong><?= e($user['tenant_username']) ?></strong> · รหัสผู้เช่า <span class="id"><?= e($tid) ?></span></p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <form method="post" class="panel mb-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="panel-head"><h2>ข้อมูลผู้เช่า</h2></div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="fname">ชื่อ</label><input id="fname" name="fname" class="form-control" value="<?= e($user['tenant_fname']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="lname">นามสกุล</label><input id="lname" name="lname" class="form-control" value="<?= e($user['tenant_lname']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="phone">เบอร์โทรศัพท์</label><input id="phone" name="phone" inputmode="numeric" maxlength="10" class="form-control" value="<?= e($user['tenant_phone']) ?>" required></div>
                    <div class="col-6"><label class="form-label" for="lineid">LINE ID</label><input id="lineid" name="lineid" class="form-control" value="<?= e($user['tenant_lineid']) ?>"></div>
                </div>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-primary">บันทึก</button></div>
        </form>

        <form method="post" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="panel-head"><h2>เปลี่ยนรหัสผ่าน</h2></div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="cur">รหัสผ่านปัจจุบัน</label><input id="cur" type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>
                    <div class="col-6"><label class="form-label" for="np">รหัสผ่านใหม่</label><input id="np" type="password" name="new_password" minlength="6" class="form-control" autocomplete="new-password" required></div>
                    <div class="col-6"><label class="form-label" for="cp">ยืนยันรหัสผ่านใหม่</label><input id="cp" type="password" name="confirm_password" class="form-control" autocomplete="new-password" required></div>
                </div>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-outline-primary">เปลี่ยนรหัสผ่าน</button></div>
        </form>
    </div>
    <div class="col-lg-6">
        <form method="post" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="parent">
            <div class="panel-head"><h2>ผู้ติดต่อฉุกเฉิน</h2></div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="pf">ชื่อ</label><input id="pf" name="parent_fname" class="form-control" value="<?= e($parent['parent_fname'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label" for="pl">นามสกุล</label><input id="pl" name="parent_lname" class="form-control" value="<?= e($parent['parent_lname'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label" for="pr">ความสัมพันธ์</label><input id="pr" name="relation_tenant" class="form-control" value="<?= e($parent['relation_tenant'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label" for="pp">เบอร์โทรศัพท์</label><input id="pp" name="parent_phone" inputmode="numeric" maxlength="10" class="form-control" value="<?= e($parent['parent_phone'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label" for="pa">ที่อยู่</label><textarea id="pa" name="parent_address" rows="3" class="form-control"><?= e($parent['parent_address'] ?? '') ?></textarea></div>
                </div>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-primary">บันทึก</button></div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
