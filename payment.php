<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('tenant');
$tid = tenant_id();

$billSql = "SELECT b.*, u.prev_meter, u.electric_meter, u.electric_rate,
                   (SELECT verify_status FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_status,
                   (SELECT admin_note FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_note
            FROM bill b
            JOIN contract c ON c.contract_id = b.contract_id
            JOIN utility_record u ON u.record_id = b.record_id
            WHERE c.tenant_id = ? AND b.bill_status = 'pending'";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bill = db_one("$billSql AND b.bill_id = ?", [$tid, $_POST['bill_id'] ?? '']);
    $amount = round((float)($_POST['total_paid'] ?? 0), 2);
    try {
        if (!$bill) {
            throw new RuntimeException('ไม่พบบิลนี้ หรือชำระแล้ว');
        }
        if ($bill['pay_status'] === 'pending') {
            throw new RuntimeException('บิลนี้ส่งสลิปแล้ว กำลังรอผู้ดูแลตรวจสอบ');
        }
        if ($amount <= 0) {
            throw new RuntimeException('กรุณาระบุยอดเงินที่โอน');
        }
        $slip = handle_image_upload('slip_image', 'slip', true);
        $date = ($_POST['paid_at'] ?? '') !== '' ? date('Y-m-d H:i:s', strtotime($_POST['paid_at'])) : date('Y-m-d H:i:s');
        if ($date > date('Y-m-d H:i:s')) {
            $date = date('Y-m-d H:i:s');
        }
        db_exec(
            "INSERT INTO payment (payment_id, payment_date, total_paid, slip_image, verify_status, bill_id) VALUES (?, ?, ?, ?, 'pending', ?)",
            [next_id('payment', 'payment_id', 'PAY', 3), $date, $amount, $slip, $bill['bill_id']]
        );
        flash('success', 'ส่งหลักฐานการโอนเงินเรียบร้อย ผู้ดูแลจะตรวจสอบภายใน 1 วันทำการ');
        redirect('payment_history.php');
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
        redirect('payment.php?bill=' . urlencode($_POST['bill_id'] ?? ''));
    }
}

$bills = db_all("$billSql ORDER BY b.bill_month", [$tid]);
$payable = array_values(array_filter($bills, fn($b) => $b['pay_status'] !== 'pending'));
$waiting = array_values(array_filter($bills, fn($b) => $b['pay_status'] === 'pending'));
$current = null;
foreach ($payable as $b) {
    if ($b['bill_id'] === ($_GET['bill'] ?? '')) {
        $current = $b;
    }
}
$current = $current ?? ($payable[0] ?? null);

$pageTitle = 'ชำระค่าเช่า';
$active = 'payment';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ชำระค่าเช่า</h1>
    </div>
</div>

<?php foreach ($waiting as $w): ?>
    <div class="alert alert-soft-info d-flex gap-2"><i class="bi bi-hourglass-split mt-1"></i>
        <span>บิลรอบ <?= thai_month($w['bill_month']) ?> (<?= money($w['net_total']) ?>) ส่งสลิปแล้ว กำลังรอผู้ดูแลตรวจสอบ</span></div>
<?php endforeach; ?>

<?php if (!$current): ?>
    <div class="panel"><div class="empty"><i class="bi bi-emoji-smile"></i><div class="title">ไม่มียอดที่ต้องชำระ</div>เมื่อมีบิลใหม่ ระบบจะแสดงที่หน้านี้</div></div>
<?php else: ?>
    <?php if (count($payable) > 1): ?>
        <div class="tabs">
            <?php foreach ($payable as $b): ?>
                <a href="payment.php?bill=<?= urlencode($b['bill_id']) ?>" class="tab<?= $b['bill_id'] === $current['bill_id'] ? ' active' : '' ?>"><?= thai_month($b['bill_month']) ?> · <?= money($b['net_total']) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="panel h-100">
                <div class="panel-head">
                    <div><h2>บิลรอบ <?= thai_month($current['bill_month']) ?></h2><div class="sub id"><?= e($current['bill_id']) ?> · ห้อง <?= e($current['room_id']) ?></div></div>
                    <?= bill_badge($current, $current['pay_status']) ?>
                </div>
                <div class="panel-body">
                    <?php if ($current['pay_status'] === 'rejected'): ?>
                        <div class="alert alert-soft-danger small"><strong>สลิปครั้งก่อนไม่ผ่านการตรวจสอบ</strong><br><?= e($current['pay_note'] ?: 'กรุณาส่งหลักฐานใหม่') ?></div>
                    <?php endif; ?>
                    <ul class="line-items num">
                        <li><span>ค่าเช่าห้อง</span><span><?= money($current['room_rent']) ?></span></li>
                        <li><span>ค่าไฟฟ้า<span class="cell-sub"><?= number_format((float)$current['prev_meter']) ?> → <?= number_format((float)$current['electric_meter']) ?> = <?= number_format((float)$current['electric_units']) ?> หน่วย × <?= money($current['electric_rate']) ?></span></span><span><?= money($current['electric_total']) ?></span></li>
                        <li><span>ค่าน้ำ (เหมาจ่าย)</span><span><?= money($current['water_total']) ?></span></li>
                        <?php if ($current['penalty_total'] > 0): ?>
                            <li class="penalty"><span>ค่าปรับชำระล่าช้า<span class="cell-sub"><?= max(0, -days_until($current['due_date'])) ?> วัน × <?= money(setting('penalty_per_day')) ?></span></span><span><?= money($current['penalty_total']) ?></span></li>
                        <?php endif; ?>
                        <li class="total"><span>ยอดที่ต้องชำระ</span><span><?= money($current['net_total']) ?></span></li>
                    </ul>
                    <div class="small text-muted mt-2">
                        <i class="bi bi-calendar-event me-1"></i>ครบกำหนด <?= thai_date($current['due_date']) ?>
                        <?php if ($current['due_date'] >= date('Y-m-d')): ?> · ชำระช้ามีค่าปรับวันละ <?= money(setting('penalty_per_day')) ?><?php endif; ?>
                    </div>
                    <a href="invoice.php?id=<?= urlencode($current['bill_id']) ?>" class="btn btn-sm btn-light mt-3"><i class="bi bi-printer me-1"></i>ดูใบแจ้งหนี้</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <form method="post" enctype="multipart/form-data" class="panel h-100">
                <?= csrf_field() ?>
                <input type="hidden" name="bill_id" value="<?= e($current['bill_id']) ?>">
                <div class="panel-head"><h2>แจ้งโอนเงิน</h2></div>
                <div class="panel-body">
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-4" style="background:var(--primary-soft)">
                        <span class="stat-icon" style="background:#fff;color:var(--primary);width:46px;height:46px;font-size:20px"><i class="bi bi-bank"></i></span>
                        <div class="flex-grow-1">
                            <div class="small text-muted"><?= e(setting('bank_name')) ?></div>
                            <div class="fs-5 fw-bold num" id="acct"><?= e(setting('bank_account')) ?></div>
                            <div class="small"><?= e(setting('bank_account_name')) ?></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" id="copyAcct" data-no-lock><i class="bi bi-copy me-1"></i>คัดลอก</button>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="total_paid">ยอดเงินที่โอน (บาท)</label>
                            <input id="total_paid" type="number" name="total_paid" step="0.01" min="1" class="form-control num" value="<?= e((float)$current['net_total']) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="paid_at">วันเวลาที่โอน</label>
                            <input id="paid_at" type="datetime-local" name="paid_at" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" max="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">สลิปการโอนเงิน</label>
                            <label class="dropzone">
                                <input type="file" name="slip_image" accept="image/jpeg,image/png,image/webp" class="visually-hidden" required>
                                <i class="bi bi-cloud-arrow-up"></i>
                                <div class="fw-semibold mt-1" data-text>คลิกหรือลากไฟล์สลิปมาวางที่นี่</div>
                                <div class="small text-muted">JPG, PNG หรือ WEBP ขนาดไม่เกิน 5 MB</div>
                                <div data-preview></div>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="panel-foot text-end">
                    <button class="btn btn-primary btn-lg px-4" data-confirm="ยืนยันส่งหลักฐานการโอนเงิน?"><i class="bi bi-send me-1"></i>ส่งหลักฐานการชำระ</button>
                </div>
            </form>
        </div>
    </div>
    <?php
    $pageScripts = <<<'JS'
<script>
document.getElementById('copyAcct').addEventListener('click', async function () {
    const v = document.getElementById('acct').textContent.replace(/-/g, '').trim();
    try { await navigator.clipboard.writeText(v); this.innerHTML = '<i class="bi bi-check2 me-1"></i>คัดลอกแล้ว'; }
    catch (e) { this.textContent = v; }
});
</script>
JS;
    ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
