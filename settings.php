<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$fields = [
    'ข้อมูลหอพัก' => [
        'dorm_name' => ['ชื่อหอพัก', 'text'],
        'dorm_phone' => ['เบอร์โทรสำนักงาน', 'text'],
        'dorm_address' => ['ที่อยู่ (แสดงบนใบแจ้งหนี้)', 'text'],
    ],
    'อัตราค่าบริการ' => [
        'electric_rate' => ['ค่าไฟ (บาท/หน่วย)', 'number'],
        'water_flat' => ['ค่าน้ำเหมาจ่าย (บาท/เดือน)', 'number'],
        'due_day' => ['วันครบกำหนดชำระของเดือนถัดไป (1-28)', 'number'],
        'deposit_default' => ['ค่าประกันแรกเข้า (บาท)', 'number'],
        'penalty_per_day' => ['ค่าปรับชำระล่าช้า (บาท/วัน)', 'number'],
        'penalty_cap' => ['ค่าปรับสูงสุดต่อบิล (บาท, 0 = ไม่จำกัด)', 'number'],
    ],
    'บัญชีรับโอนเงิน' => [
        'bank_name' => ['ธนาคาร', 'text'],
        'bank_account' => ['เลขที่บัญชี', 'text'],
        'bank_account_name' => ['ชื่อบัญชี', 'text'],
    ],
];

$adminId = $_SESSION['admin_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'settings') {
        foreach ($fields as $group) {
            foreach ($group as $key => [$label, $type]) {
                $value = trim((string)($_POST[$key] ?? ''));
                if ($type === 'number') {
                    $value = (string)max(0, (float)$value);
                }
                if ($key === 'due_day') {
                    $value = (string)max(1, min(28, (int)$value));
                }
                db_exec('INSERT INTO setting (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
            }
        }
        flash('success', 'บันทึกการตั้งค่าแล้ว (อัตราใหม่มีผลกับบิลที่ออกหลังจากนี้)');
    } elseif ($action === 'profile') {
        $admin = db_one('SELECT * FROM admin WHERE admin_id = ?', [$adminId]);
        $new = (string)($_POST['new_password'] ?? '');
        if (!$admin) {
            flash('danger', 'ไม่พบบัญชีผู้ดูแล');
        } elseif ($new !== '' && !password_verify((string)($_POST['current_password'] ?? ''), $admin['admin_password'])) {
            flash('danger', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        } elseif ($new !== '' && (strlen($new) < 6 || $new !== ($_POST['confirm_password'] ?? ''))) {
            flash('danger', 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวและตรงกันทั้งสองช่อง');
        } else {
            db_exec('UPDATE admin SET admin_fname = ?, admin_lname = ?, admin_phone = ?, admin_email = ? WHERE admin_id = ?',
                [trim($_POST['admin_fname']), trim($_POST['admin_lname']), trim($_POST['admin_phone']), trim($_POST['admin_email']), $adminId]);
            if ($new !== '') {
                db_exec('UPDATE admin SET admin_password = ? WHERE admin_id = ?', [password_hash($new, PASSWORD_DEFAULT), $adminId]);
            }
            $_SESSION['fname'] = trim($_POST['admin_fname']);
            flash('success', 'บันทึกข้อมูลผู้ดูแลแล้ว' . ($new !== '' ? ' และเปลี่ยนรหัสผ่านเรียบร้อย' : ''));
        }
    }
    redirect('settings.php');
}

$admin = db_one('SELECT * FROM admin WHERE admin_id = ?', [$adminId]);

$pageTitle = 'ตั้งค่าระบบ';
$active = 'settings';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ตั้งค่าระบบ</h1>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <form method="post" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="settings">
            <div class="panel-body">
                <?php foreach ($fields as $group => $items): ?>
                    <div class="form-section"><?= e($group) ?></div>
                    <div class="row g-3">
                        <?php foreach ($items as $key => [$label, $type]): ?>
                            <div class="<?= $key === 'dorm_address' ? 'col-12' : 'col-md-6' ?>">
                                <label class="form-label" for="s_<?= $key ?>"><?= e($label) ?></label>
                                <input id="s_<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" <?= $type === 'number' ? 'step="0.01" min="0"' : '' ?> class="form-control" value="<?= e(setting($key)) ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-primary">บันทึกการตั้งค่า</button></div>
        </form>
    </div>
    <div class="col-xl-5">
        <form method="post" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="panel-head"><h2>บัญชีผู้ดูแล</h2><span class="id small"><?= e($admin['admin_username'] ?? '') ?></span></div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="a_fn">ชื่อ</label><input id="a_fn" name="admin_fname" class="form-control" value="<?= e($admin['admin_fname'] ?? '') ?>" required></div>
                    <div class="col-6"><label class="form-label" for="a_ln">นามสกุล</label><input id="a_ln" name="admin_lname" class="form-control" value="<?= e($admin['admin_lname'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label" for="a_ph">โทรศัพท์</label><input id="a_ph" name="admin_phone" maxlength="10" class="form-control" value="<?= e($admin['admin_phone'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label" for="a_em">อีเมล</label><input id="a_em" type="email" name="admin_email" class="form-control" value="<?= e($admin['admin_email'] ?? '') ?>"></div>
                </div>
                <div class="form-section">เปลี่ยนรหัสผ่าน <span class="text-muted fw-normal">(เว้นว่างถ้าไม่เปลี่ยน)</span></div>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="a_cur">รหัสผ่านปัจจุบัน</label><input id="a_cur" type="password" name="current_password" class="form-control" autocomplete="current-password"></div>
                    <div class="col-6"><label class="form-label" for="a_new">รหัสผ่านใหม่</label><input id="a_new" type="password" name="new_password" class="form-control" autocomplete="new-password"></div>
                    <div class="col-6"><label class="form-label" for="a_cf">ยืนยันรหัสผ่าน</label><input id="a_cf" type="password" name="confirm_password" class="form-control" autocomplete="new-password"></div>
                </div>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-primary">บันทึก</button></div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
