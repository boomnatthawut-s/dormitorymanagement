<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('tenant');
$tid = tenant_id();

$contract = active_contract($tid);
$tenant = db_one('SELECT * FROM tenant WHERE tenant_id = ?', [$tid]);
$assets = $contract ? db_all('SELECT * FROM room_asset WHERE room_id = ? ORDER BY asset_name', [$contract['room_id']]) : [];

$pageTitle = 'สัญญาเช่า';
$active = 'contract';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head no-print">
    <div>
        <h1>สัญญาเช่าของฉัน</h1>
    </div>
    <?php if ($contract): ?><button class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1"></i>พิมพ์</button><?php endif; ?>
</div>

<?php if (!$contract): ?>
    <div class="panel"><div class="empty"><i class="bi bi-file-earmark-x"></i><div class="title">ไม่พบสัญญาเช่าที่ใช้งานอยู่</div>ติดต่อสำนักงาน โทร <?= e(setting('dorm_phone')) ?></div></div>
<?php else: $left = days_until($contract['end_date']); ?>
    <div class="invoice">
        <div class="paper">
            <div class="invoice-head">
                <div>
                    <h2 class="mb-0"><?= e(setting('dorm_name', APP_NAME)) ?></h2>
                    <div class="small text-muted"><?= e(setting('dorm_address')) ?></div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">เลขที่สัญญา</div>
                    <div class="fs-5 fw-bold id"><?= e($contract['contract_id']) ?></div>
                    <?= badge($left <= 0 ? 'ครบกำหนด' : 'มีผลบังคับใช้', $left <= 0 ? 'danger' : 'success') ?>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="form-section mt-0">ผู้เช่า</div>
                    <dl class="kv">
                        <dt>ชื่อ-นามสกุล</dt><dd><?= e($tenant['tenant_fname'] . ' ' . $tenant['tenant_lname']) ?></dd>
                        <dt>รหัสผู้เช่า</dt><dd class="id"><?= e($tid) ?></dd>
                        <dt>โทรศัพท์</dt><dd><?= e($tenant['tenant_phone']) ?></dd>
                    </dl>
                </div>
                <div class="col-md-6">
                    <div class="form-section mt-0">ห้องพัก</div>
                    <dl class="kv">
                        <dt>ห้อง</dt><dd><span class="room-code fs-5"><?= e($contract['room_id']) ?></span> ชั้น <?= (int)$contract['floor'] ?></dd>
                        <dt>ประเภท</dt><dd><?= e($contract['room_type']) ?></dd>
                        <dt>ค่าเช่า</dt><dd class="num"><?= money($contract['monthly_rent']) ?> / เดือน</dd>
                    </dl>
                </div>
                <div class="col-md-6">
                    <div class="form-section mt-0">ระยะเวลาสัญญา</div>
                    <dl class="kv">
                        <dt>วันทำสัญญา</dt><dd><?= thai_date($contract['signed_date']) ?></dd>
                        <dt>เริ่มต้น</dt><dd><?= thai_date($contract['start_date']) ?></dd>
                        <dt>สิ้นสุด</dt><dd><?= thai_date($contract['end_date']) ?> <span class="text-muted small">(อีก <?= max(0, $left) ?> วัน)</span></dd>
                    </dl>
                </div>
                <div class="col-md-6">
                    <div class="form-section mt-0">ค่าใช้จ่าย</div>
                    <dl class="kv">
                        <dt>เงินประกัน</dt><dd class="num"><?= money($contract['deposit_total']) ?></dd>
                        <dt>ค่าไฟ</dt><dd><?= money(setting('electric_rate')) ?> / หน่วย</dd>
                        <dt>ค่าน้ำ</dt><dd><?= money(setting('water_flat')) ?> / เดือน (เหมาจ่าย)</dd>
                    </dl>
                </div>
            </div>

            <div class="form-section">ทรัพย์สินภายในห้อง</div>
            <div class="table-responsive">
                <table class="table table-x">
                    <thead><tr><th>#</th><th>รายการ</th><th class="text-center">จำนวน</th><th>สภาพ</th></tr></thead>
                    <tbody>
                    <?php foreach ($assets as $i => $a): ?>
                        <tr><td><?= $i + 1 ?></td><td><?= e($a['asset_name']) ?></td><td class="text-center"><?= (int)$a['quantity'] ?></td><td><?= badge($a['asset_condition'], $a['asset_condition'] === 'ปกติ' ? 'success' : 'danger') ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-section">เงื่อนไขสำคัญ</div>
            <ol class="small text-muted mb-0 ps-3">
                <li>ชำระค่าเช่าและค่าสาธารณูปโภคภายในวันที่ <?= (int)setting('due_day', 10) ?> ของทุกเดือน หากเกินกำหนดมีค่าปรับวันละ <?= money(setting('penalty_per_day')) ?> (สูงสุด <?= money(setting('penalty_cap')) ?> ต่อบิล)</li>
                <li>แจ้งย้ายออกล่วงหน้าอย่างน้อย 30 วัน เงินประกันจะคืนหลังหักค่าเสียหายและยอดค้างชำระ (ถ้ามี)</li>
                <li>ผู้เช่ามีหน้าที่ดูแลทรัพย์สินในห้องให้อยู่ในสภาพดี หากชำรุดให้แจ้งซ่อมผ่านระบบ</li>
            </ol>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
