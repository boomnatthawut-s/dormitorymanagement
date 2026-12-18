<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c = db_one("SELECT * FROM contract WHERE contract_id = ? AND contract_status = 'active'", [$_POST['contract_id'] ?? '']);
    $action = $_POST['action'] ?? '';
    try {
        if (!$c) {
            throw new RuntimeException('ไม่พบสัญญาที่ใช้งานอยู่');
        }
        if ($action === 'extend') {
            $months = (int)($_POST['months'] ?? 0);
            if ($months < 1 || $months > 24) {
                throw new RuntimeException('ระยะเวลาต่อสัญญา 1-24 เดือน');
            }
            $newEnd = date('Y-m-d', strtotime($c['end_date'] . " +$months month"));
            db_exec('UPDATE contract SET end_date = ? WHERE contract_id = ?', [$newEnd, $c['contract_id']]);
            flash('success', "ต่อสัญญา {$c['contract_id']} ห้อง {$c['room_id']} ถึง " . thai_date($newEnd) . ' แล้ว');
        } elseif ($action === 'terminate') {
            $moveOut = $_POST['move_out_date'] ?? '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $moveOut) || $moveOut < $c['start_date']) {
                throw new RuntimeException('วันที่ย้ายออกไม่ถูกต้อง');
            }
            transaction(function () use ($c, $moveOut) {
                db_exec("UPDATE contract SET contract_status = 'terminated', move_out_date = ? WHERE contract_id = ?", [$moveOut, $c['contract_id']]);
                db_exec("UPDATE tenant SET tenant_status = 'inactive' WHERE tenant_id = ?", [$c['tenant_id']]);
                db_exec("UPDATE room SET room_status = 'ว่าง' WHERE room_id = ?", [$c['room_id']]);
                db_exec("UPDATE maintenance_request SET repair_status = 'ยกเลิก', admin_note = 'ผู้เช่าย้ายออก'
                         WHERE tenant_id = ? AND repair_status NOT IN ('เสร็จสิ้น','ยกเลิก')", [$c['tenant_id']]);
            });
            flash('success', "สิ้นสุดสัญญา {$c['contract_id']} แล้ว ห้อง {$c['room_id']} กลับเป็นห้องว่าง");
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('admin_history.php');
}

$activeContracts = db_all(
    "SELECT c.*, r.room_type, r.monthly_rent, t.tenant_fname, t.tenant_lname, t.tenant_phone, t.tenant_lineid,
            p.parent_fname, p.parent_lname, p.relation_tenant, p.parent_phone,
            (SELECT COUNT(*) FROM bill b WHERE b.contract_id = c.contract_id AND b.bill_status = 'pending') AS unpaid,
            (SELECT COALESCE(SUM(net_total),0) FROM bill b WHERE b.contract_id = c.contract_id AND b.bill_status = 'pending') AS unpaid_total
     FROM contract c JOIN room r ON r.room_id = c.room_id JOIN tenant t ON t.tenant_id = c.tenant_id
     LEFT JOIN parent p ON p.tenant_id = t.tenant_id
     WHERE c.contract_status = 'active' ORDER BY c.room_id"
);
$oldContracts = db_all(
    "SELECT c.*, t.tenant_fname, t.tenant_lname, t.tenant_phone,
            (SELECT COUNT(*) FROM bill b WHERE b.contract_id = c.contract_id) AS bill_count,
            (SELECT COUNT(*) FROM bill b WHERE b.contract_id = c.contract_id AND b.bill_status = 'pending') AS unpaid
     FROM contract c JOIN tenant t ON t.tenant_id = c.tenant_id
     WHERE c.contract_status = 'terminated' ORDER BY c.move_out_date DESC"
);
$bills = db_all(
    "SELECT b.*, t.tenant_fname, t.tenant_lname,
            (SELECT verify_status FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_status
     FROM bill b JOIN contract c ON c.contract_id = b.contract_id JOIN tenant t ON t.tenant_id = c.tenant_id
     ORDER BY b.bill_month DESC, b.room_id"
);
foreach ($bills as &$b) {
    $b['ui_status'] = $b['bill_status'] === 'paid' ? 'paid' : ($b['pay_status'] === 'pending' ? 'verify' : ($b['due_date'] < date('Y-m-d') ? 'overdue' : 'unpaid'));
}
unset($b);

$pageTitle = 'สัญญาและประวัติบิล';
$active = 'history';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>สัญญาเช่าและประวัติบิล</h1>
    </div>
</div>

<div class="tabs" role="tablist">
    <button class="tab active" data-bs-toggle="tab" data-bs-target="#active" type="button" role="tab">สัญญาปัจจุบัน<span class="count"><?= count($activeContracts) ?></span></button>
    <button class="tab" data-bs-toggle="tab" data-bs-target="#ended" type="button" role="tab">สัญญาที่สิ้นสุด<span class="count"><?= count($oldContracts) ?></span></button>
    <button class="tab" data-bs-toggle="tab" data-bs-target="#bills" type="button" role="tab">บิลทั้งหมด<span class="count"><?= count($bills) ?></span></button>
</div>

<div class="tab-content">
    <div class="tab-pane fade show active" id="active" role="tabpanel">
        <div class="panel">
            <div class="table-responsive">
                <table class="table table-x">
                    <thead><tr><th>ห้อง</th><th>สัญญา</th><th>ผู้เช่า</th><th>ระยะสัญญา</th><th>เหลือ</th><th class="text-end">ค้างชำระ</th><th class="text-end">จัดการ</th></tr></thead>
                    <tbody>
                    <?php foreach ($activeContracts as $c): $left = days_until($c['end_date']); ?>
                        <tr>
                            <td><span class="room-code"><?= e($c['room_id']) ?></span><span class="cell-sub"><?= e($c['room_type']) ?></span></td>
                            <td class="id"><?= e($c['contract_id']) ?></td>
                            <td><?= e($c['tenant_fname'] . ' ' . $c['tenant_lname']) ?><span class="cell-sub"><?= e($c['tenant_phone']) ?></span></td>
                            <td><?= thai_date($c['start_date']) ?> – <?= thai_date($c['end_date']) ?></td>
                            <td><?= $left <= 45 ? badge(max(0, $left) . ' วัน', $left <= 0 ? 'danger' : 'warning') : '<span class="text-muted">' . $left . ' วัน</span>' ?></td>
                            <td class="text-end num"><?= $c['unpaid'] ? '<span class="text-danger">' . money($c['unpaid_total']) . '</span>' : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-end"><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#c-<?= e($c['contract_id']) ?>">รายละเอียด</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$activeContracts): ?><tr><td colspan="7"><div class="empty">ไม่มีสัญญาที่ใช้งานอยู่</div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="ended" role="tabpanel">
        <div class="panel">
            <div class="table-responsive">
                <table class="table table-x">
                    <thead><tr><th>ห้อง</th><th>สัญญา</th><th>อดีตผู้เช่า</th><th>เริ่มเช่า</th><th>ย้ายออก</th><th>บิล</th><th>สถานะ</th></tr></thead>
                    <tbody>
                    <?php foreach ($oldContracts as $c): ?>
                        <tr>
                            <td><span class="room-code"><?= e($c['room_id']) ?></span></td>
                            <td class="id"><?= e($c['contract_id']) ?></td>
                            <td><?= e($c['tenant_fname'] . ' ' . $c['tenant_lname']) ?><span class="cell-sub"><?= e($c['tenant_phone']) ?></span></td>
                            <td><?= thai_date($c['start_date']) ?></td>
                            <td><?= thai_date($c['move_out_date'] ?? $c['end_date']) ?></td>
                            <td><?= (int)$c['bill_count'] ?> บิล<?= $c['unpaid'] ? ' <span class="chip chip-danger chip-plain">ค้าง ' . (int)$c['unpaid'] . '</span>' : '' ?></td>
                            <td><?= badge('สิ้นสุดสัญญา', 'muted') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$oldContracts): ?><tr><td colspan="7"><div class="empty">ยังไม่มีสัญญาที่สิ้นสุด</div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="bills" role="tabpanel">
        <div class="panel">
            <div class="panel-head">
                <div class="toolbar">
                    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" placeholder="ค้นหาห้อง / ผู้เช่า / รหัสบิล" data-table-search="#billTable" aria-label="ค้นหา"></div>
                    <select class="form-select form-select-sm" data-table-filter="#billTable" aria-label="กรองสถานะ">
                        <option value="">ทุกสถานะ</option><option value="paid">ชำระแล้ว</option><option value="unpaid">รอชำระ</option><option value="overdue">เกินกำหนด</option><option value="verify">รอตรวจสลิป</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-x" id="billTable">
                    <thead><tr><th>รหัสบิล</th><th>รอบบิล</th><th>ห้อง</th><th>ผู้เช่า</th><th class="text-end">หน่วยไฟ</th><th class="text-end">ค่าปรับ</th><th class="text-end">ยอดสุทธิ</th><th>สถานะ</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($bills as $b): ?>
                        <tr data-row data-status="<?= $b['ui_status'] ?>">
                            <td class="id"><?= e($b['bill_id']) ?></td>
                            <td><?= thai_month($b['bill_month'], true) ?></td>
                            <td><span class="room-code"><?= e($b['room_id']) ?></span></td>
                            <td><?= e($b['tenant_fname'] . ' ' . $b['tenant_lname']) ?></td>
                            <td class="text-end num"><?= number_format((float)$b['electric_units']) ?></td>
                            <td class="text-end num"><?= $b['penalty_total'] > 0 ? '<span class="text-danger">' . money($b['penalty_total']) . '</span>' : '-' ?></td>
                            <td class="text-end num fw-semibold"><?= money($b['net_total']) ?></td>
                            <td><?= bill_badge($b, $b['pay_status']) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-light" href="invoice.php?id=<?= urlencode($b['bill_id']) ?>" title="ใบแจ้งหนี้/ใบเสร็จ"><i class="bi bi-printer"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php foreach ($activeContracts as $c): ?>
    <div class="modal fade" id="c-<?= e($c['contract_id']) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">สัญญา <?= e($c['contract_id']) ?> · ห้อง <?= e($c['room_id']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="form-section mt-0"><i class="bi bi-file-earmark-text"></i> สัญญา</div>
                            <dl class="kv">
                                <dt>ห้อง</dt><dd><?= e($c['room_id']) ?> · <?= e($c['room_type']) ?></dd>
                                <dt>ค่าเช่า</dt><dd><?= money($c['monthly_rent']) ?>/เดือน</dd>
                                <dt>ค่าประกัน</dt><dd><?= money($c['deposit_total']) ?></dd>
                                <dt>ทำสัญญา</dt><dd><?= thai_date($c['signed_date']) ?></dd>
                                <dt>ระยะสัญญา</dt><dd><?= thai_date($c['start_date']) ?> – <?= thai_date($c['end_date']) ?></dd>
                            </dl>
                            <div class="form-section"><i class="bi bi-person"></i> ผู้เช่า</div>
                            <dl class="kv">
                                <dt>ชื่อ</dt><dd><?= e($c['tenant_fname'] . ' ' . $c['tenant_lname']) ?></dd>
                                <dt>โทร</dt><dd><a href="tel:<?= e($c['tenant_phone']) ?>"><?= e($c['tenant_phone']) ?></a></dd>
                                <dt>LINE</dt><dd><?= e($c['tenant_lineid'] ?: '-') ?></dd>
                                <dt>ผู้ปกครอง</dt><dd><?= $c['parent_fname'] ? e($c['parent_fname'] . ' ' . $c['parent_lname'] . ' (' . $c['relation_tenant'] . ') ' . $c['parent_phone']) : '-' ?></dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            <div class="form-section mt-0"><i class="bi bi-calendar-plus"></i> ต่อสัญญา</div>
                            <form method="post" class="d-flex gap-2 mb-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="contract_id" value="<?= e($c['contract_id']) ?>">
                                <select name="months" class="form-select" aria-label="ระยะเวลาต่อสัญญา"><option value="6">+6 เดือน</option><option value="12" selected>+12 เดือน</option></select>
                                <button name="action" value="extend" class="btn btn-outline-primary text-nowrap" data-confirm="ต่อสัญญาห้อง <?= e($c['room_id']) ?>?">ต่อสัญญา</button>
                            </form>
                            <div class="form-text mb-3">นับต่อจากวันสิ้นสุดเดิม <?= thai_date($c['end_date']) ?></div>

                            <div class="form-section"><i class="bi bi-box-arrow-right"></i> แจ้งย้ายออก / สิ้นสุดสัญญา</div>
                            <?php if ($c['unpaid']): ?>
                                <div class="alert alert-soft-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>มีบิลค้างชำระ <?= (int)$c['unpaid'] ?> บิล รวม <?= money($c['unpaid_total']) ?> (หักจากค่าประกันหรือเก็บก่อนย้ายออก)</div>
                            <?php endif; ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="contract_id" value="<?= e($c['contract_id']) ?>">
                                <label class="form-label" for="mo-<?= e($c['contract_id']) ?>">วันที่ย้ายออก</label>
                                <div class="d-flex gap-2">
                                    <input id="mo-<?= e($c['contract_id']) ?>" type="date" name="move_out_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    <button name="action" value="terminate" class="btn btn-soft-danger text-nowrap"
                                            data-confirm="ยืนยันสิ้นสุดสัญญาห้อง <?= e($c['room_id']) ?>? บัญชีผู้เช่าจะถูกปิด และห้องจะกลับเป็นห้องว่าง">สิ้นสุดสัญญา</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
