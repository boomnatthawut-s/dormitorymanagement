<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$bill = db_one(
    "SELECT b.*, u.prev_meter, u.electric_meter, u.electric_rate, c.tenant_id, r.room_type, r.floor,
            t.tenant_fname, t.tenant_lname, t.tenant_phone
     FROM bill b
     JOIN utility_record u ON u.record_id = b.record_id
     JOIN contract c ON c.contract_id = b.contract_id
     JOIN tenant t ON t.tenant_id = c.tenant_id
     JOIN room r ON r.room_id = b.room_id
     WHERE b.bill_id = ?",
    [$_GET['id'] ?? '']
);
if (!$bill || (!is_admin() && $bill['tenant_id'] !== tenant_id())) {
    flash('danger', 'ไม่พบบิลที่ต้องการ');
    redirect(is_admin() ? 'admin_history.php#bills' : 'payment_history.php');
}
$payment = db_one("SELECT * FROM payment WHERE bill_id = ? AND verify_status = 'verified' ORDER BY verified_at DESC LIMIT 1", [$bill['bill_id']]);
$paid = $bill['bill_status'] === 'paid';

$pageTitle = ($paid ? 'ใบเสร็จรับเงิน ' : 'ใบแจ้งหนี้ ') . $bill['bill_id'];
$active = is_admin() ? 'history' : 'bills';
require __DIR__ . '/includes/header.php';
?>
<div class="invoice">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="javascript:history.back()" class="text-muted"><i class="bi bi-arrow-left me-1"></i>ย้อนกลับ</a>
        <div class="d-flex gap-2">
            <?php if (!$paid && !is_admin()): ?><a href="payment.php?bill=<?= urlencode($bill['bill_id']) ?>" class="btn btn-primary">ชำระเงิน</a><?php endif; ?>
            <button class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1"></i>พิมพ์ / บันทึก PDF</button>
        </div>
    </div>
    <div class="paper">
        <div class="invoice-head">
            <div>
                <div class="brand mb-2" style="color:var(--ink)">
                    <span class="brand-mark"><i class="bi bi-buildings"></i></span>
                    <span><span class="brand-name"><?= e(setting('dorm_name', APP_NAME)) ?></span></span>
                </div>
                <div class="small text-muted"><?= e(setting('dorm_address')) ?><br>โทร <?= e(setting('dorm_phone')) ?></div>
            </div>
            <div class="text-end">
                <h2 class="mb-1" style="font-size:22px"><?= $paid ? 'ใบเสร็จรับเงิน' : 'ใบแจ้งหนี้' ?></h2>
                <div class="small text-muted">เลขที่ <span class="id"><?= e($bill['bill_id']) ?></span></div>
                <div class="small text-muted">วันที่ออก <?= thai_date($bill['bill_date']) ?></div>
                <div class="mt-2"><span class="stamp <?= $paid ? '' : 'unpaid' ?>"><?= $paid ? 'ชำระแล้ว' : 'ยังไม่ชำระ' ?></span></div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="small text-muted">ผู้เช่า</div>
                <div class="fw-semibold"><?= e($bill['tenant_fname'] . ' ' . $bill['tenant_lname']) ?></div>
                <div class="small">ห้อง <?= e($bill['room_id']) ?> · <?= e($bill['room_type']) ?> ชั้น <?= (int)$bill['floor'] ?> · โทร <?= e($bill['tenant_phone']) ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="small text-muted">รอบบิล</div>
                <div class="fw-semibold"><?= thai_month($bill['bill_month']) ?></div>
                <div class="small"><?= $paid ? 'ชำระเมื่อ ' . thai_date($bill['paid_date']) : 'ครบกำหนด ' . thai_date($bill['due_date']) ?></div>
            </div>
        </div>

        <table class="table table-x mb-0">
            <thead><tr><th>รายการ</th><th class="text-end">รายละเอียด</th><th class="text-end">จำนวนเงิน</th></tr></thead>
            <tbody class="num">
                <tr><td>ค่าเช่าห้องพัก</td><td class="text-end text-muted">1 เดือน</td><td class="text-end"><?= money($bill['room_rent'], false) ?></td></tr>
                <tr><td>ค่าไฟฟ้า</td><td class="text-end text-muted"><?= number_format((float)$bill['prev_meter']) ?> → <?= number_format((float)$bill['electric_meter']) ?> (<?= number_format((float)$bill['electric_units']) ?> หน่วย × <?= number_format((float)$bill['electric_rate'], 2) ?>)</td><td class="text-end"><?= money($bill['electric_total'], false) ?></td></tr>
                <tr><td>ค่าน้ำประปา</td><td class="text-end text-muted">เหมาจ่าย</td><td class="text-end"><?= money($bill['water_total'], false) ?></td></tr>
                <?php if ($bill['penalty_total'] > 0): ?>
                    <tr><td>ค่าปรับชำระล่าช้า</td><td class="text-end text-muted">หลังวันที่ <?= thai_date($bill['due_date']) ?></td><td class="text-end text-danger"><?= money($bill['penalty_total'], false) ?></td></tr>
                <?php endif; ?>
                <tr><td colspan="2" class="text-end fw-bold fs-5" style="border-top:2px solid var(--ink)">รวมทั้งสิ้น (บาท)</td><td class="text-end fw-bold fs-5" style="border-top:2px solid var(--ink)"><?= money($bill['net_total'], false) ?></td></tr>
            </tbody>
        </table>

        <div class="row g-3 mt-3">
            <div class="col-sm-7">
                <?php if ($paid && $payment): ?>
                    <div class="small text-muted">ได้รับชำระโดยการโอนเงิน เมื่อ <?= thai_date($payment['payment_date'], true) ?> · อ้างอิง <span class="id"><?= e($payment['payment_id']) ?></span></div>
                <?php elseif (!$paid): ?>
                    <div class="small">
                        <div class="fw-semibold mb-1">ช่องทางชำระเงิน</div>
                        <?= e(setting('bank_name')) ?><br>เลขที่บัญชี <strong><?= e(setting('bank_account')) ?></strong><br>ชื่อบัญชี <?= e(setting('bank_account_name')) ?>
                        <div class="text-muted mt-1">ชำระหลังวันครบกำหนดมีค่าปรับวันละ <?= money(setting('penalty_per_day')) ?></div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-sm-5 text-sm-end small text-muted align-self-end">
                ผู้รับเงิน ......................................
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
