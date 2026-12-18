<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pay = db_one("SELECT p.*, b.room_id FROM payment p JOIN bill b ON b.bill_id = p.bill_id WHERE p.payment_id = ? AND p.verify_status = 'pending'", [$_POST['payment_id'] ?? '']);
    $note = trim($_POST['admin_note'] ?? '');
    if (!$pay) {
        flash('danger', 'ไม่พบรายการ หรือได้รับการตรวจสอบไปแล้ว');
    } elseif (($_POST['action'] ?? '') === 'approve') {
        transaction(function () use ($pay, $note) {
            db_exec("UPDATE payment SET verify_status = 'verified', verified_at = NOW(), admin_note = ? WHERE payment_id = ?", [$note ?: null, $pay['payment_id']]);
            db_exec("UPDATE bill SET bill_status = 'paid', paid_date = DATE(?) WHERE bill_id = ?", [$pay['payment_date'], $pay['bill_id']]);
        });
        flash('success', "อนุมัติการชำระเงิน {$pay['payment_id']} ห้อง {$pay['room_id']} แล้ว บิลถูกปิดเป็น 'ชำระแล้ว'");
    } elseif (($_POST['action'] ?? '') === 'reject') {
        if ($note === '') {
            flash('danger', 'กรุณาระบุเหตุผลที่ไม่อนุมัติ เพื่อแจ้งให้ผู้เช่าทราบ');
        } else {
            db_exec("UPDATE payment SET verify_status = 'rejected', verified_at = NOW(), admin_note = ? WHERE payment_id = ?", [$note, $pay['payment_id']]);
            flash('success', "ไม่อนุมัติ {$pay['payment_id']} แล้ว ผู้เช่าจะเห็นเหตุผลและส่งสลิปใหม่ได้");
        }
    }
    redirect('admin_payment.php');
}

$sql = "SELECT p.*, b.bill_month, b.room_id, b.net_total, b.room_rent, b.electric_total, b.water_total, b.penalty_total, b.due_date, b.bill_status,
               t.tenant_fname, t.tenant_lname, t.tenant_phone
        FROM payment p
        JOIN bill b ON b.bill_id = p.bill_id
        JOIN contract c ON c.contract_id = b.contract_id
        JOIN tenant t ON t.tenant_id = c.tenant_id";
$pending = db_all("$sql WHERE p.verify_status = 'pending' ORDER BY p.payment_date");
$history = db_all("$sql WHERE p.verify_status <> 'pending' ORDER BY p.verified_at DESC, p.payment_date DESC LIMIT 200");

$pageTitle = 'ตรวจสอบการชำระเงิน';
$active = 'payments';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ตรวจสอบการชำระเงิน</h1>
    </div>
</div>

<div class="tabs" role="tablist">
    <button class="tab active" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">รอตรวจสอบ<span class="count"><?= count($pending) ?></span></button>
    <button class="tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">ประวัติการตรวจสอบ</button>
</div>

<div class="tab-content">
    <div class="tab-pane fade show active" id="pending" role="tabpanel">
        <?php if (!$pending): ?>
            <div class="panel"><div class="empty"><i class="bi bi-check2-all"></i><div class="title">ไม่มีสลิปรอตรวจสอบ</div>ตรวจครบทุกรายการแล้ว</div></div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($pending as $p):
                    $diff = round((float)$p['total_paid'] - (float)$p['net_total'], 2); ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="panel h-100 d-flex flex-column">
                            <div class="panel-head">
                                <div><h3>ห้อง <span class="room-code"><?= e($p['room_id']) ?></span></h3><div class="sub"><?= e($p['tenant_fname'] . ' ' . $p['tenant_lname']) ?></div></div>
                                <span class="id small"><?= e($p['payment_id']) ?></span>
                            </div>
                            <div class="panel-body flex-grow-1">
                                <dl class="kv mb-3">
                                    <dt>รอบบิล</dt><dd><?= thai_month($p['bill_month']) ?></dd>
                                    <dt>แจ้งโอนเมื่อ</dt><dd><?= thai_date($p['payment_date'], true) ?></dd>
                                    <dt>ยอดบิล</dt><dd class="num"><?= money($p['net_total']) ?></dd>
                                    <dt>ยอดที่โอน</dt><dd class="num fw-bold"><?= money($p['total_paid']) ?></dd>
                                </dl>
                                <?php if (abs($diff) >= 0.01): ?>
                                    <div class="alert alert-soft-warning py-2 small mb-0"><i class="bi bi-exclamation-triangle me-1"></i>ยอดโอน<?= $diff < 0 ? 'ขาด' : 'เกิน' ?> <?= money(abs($diff)) ?></div>
                                <?php else: ?>
                                    <div class="small text-success"><i class="bi bi-check-circle me-1"></i>ยอดตรงกับบิล</div>
                                <?php endif; ?>
                            </div>
                            <div class="panel-foot">
                                <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#verify-<?= e($p['payment_id']) ?>"><i class="bi bi-receipt me-1"></i>ดูสลิปและตรวจสอบ</button>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="verify-<?= e($p['payment_id']) ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <form method="post" class="modal-content">
                                <?= csrf_field() ?>
                                <input type="hidden" name="payment_id" value="<?= e($p['payment_id']) ?>">
                                <div class="modal-header"><h5 class="modal-title">ตรวจสอบสลิป · ห้อง <?= e($p['room_id']) ?> · <?= thai_month($p['bill_month']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
                                <div class="modal-body">
                                    <div class="row g-4">
                                        <div class="col-md-6 text-center">
                                            <?php if ($p['slip_image'] && is_file(UPLOAD_DIR . $p['slip_image'])): ?>
                                                <a href="uploads/<?= e($p['slip_image']) ?>" target="_blank" rel="noopener"><img src="uploads/<?= e($p['slip_image']) ?>" alt="สลิปโอนเงิน" class="slip-view"></a>
                                                <div class="small text-muted mt-1">คลิกเพื่อดูขนาดเต็ม</div>
                                            <?php else: ?>
                                                <div class="empty panel"><i class="bi bi-image"></i>ไม่พบไฟล์สลิป</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <ul class="line-items num mb-3">
                                                <li><span>ค่าเช่าห้อง</span><span><?= money($p['room_rent']) ?></span></li>
                                                <li><span>ค่าไฟ</span><span><?= money($p['electric_total']) ?></span></li>
                                                <li><span>ค่าน้ำ</span><span><?= money($p['water_total']) ?></span></li>
                                                <?php if ($p['penalty_total'] > 0): ?><li class="penalty"><span>ค่าปรับ</span><span><?= money($p['penalty_total']) ?></span></li><?php endif; ?>
                                                <li class="total"><span>ยอดบิล</span><span><?= money($p['net_total']) ?></span></li>
                                            </ul>
                                            <div class="d-flex justify-content-between p-3 rounded-3 mb-3 <?= abs($diff) >= 0.01 ? 'tone-warning' : 'tone-success' ?>">
                                                <span>ยอดที่ผู้เช่าโอน</span><strong class="num"><?= money($p['total_paid']) ?></strong>
                                            </div>
                                            <label class="form-label" for="note-<?= e($p['payment_id']) ?>">หมายเหตุถึงผู้เช่า <span class="text-muted fw-normal">(จำเป็นเมื่อไม่อนุมัติ)</span></label>
                                            <textarea id="note-<?= e($p['payment_id']) ?>" name="admin_note" rows="2" class="form-control" placeholder="เช่น ยอดเงินไม่ตรง / สลิปไม่ชัด"></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer justify-content-between">
                                    <button name="action" value="reject" class="btn btn-soft-danger" data-confirm="ไม่อนุมัติสลิปนี้?"><i class="bi bi-x-lg me-1"></i>ไม่อนุมัติ</button>
                                    <button name="action" value="approve" class="btn btn-primary" data-confirm="ยืนยันว่าได้รับเงินแล้ว และปิดบิลเป็นชำระแล้ว?"><i class="bi bi-check-lg me-1"></i>อนุมัติการชำระ</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="tab-pane fade" id="history" role="tabpanel">
        <div class="panel">
            <div class="panel-head">
                <div class="toolbar">
                    <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" placeholder="ค้นหาห้อง / ผู้เช่า / รหัส" data-table-search="#payHistory" aria-label="ค้นหา"></div>
                    <select class="form-select form-select-sm" data-table-filter="#payHistory" aria-label="กรองสถานะ"><option value="">ทุกสถานะ</option><option value="verified">อนุมัติแล้ว</option><option value="rejected">ไม่ผ่าน</option></select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-x" id="payHistory">
                    <thead><tr><th>รหัส</th><th>ห้อง</th><th>ผู้เช่า</th><th>รอบบิล</th><th>วันที่โอน</th><th class="text-end">ยอดโอน</th><th>ผลตรวจ</th><th>หมายเหตุ</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $p): ?>
                        <tr data-row data-status="<?= e($p['verify_status']) ?>">
                            <td class="id"><?= e($p['payment_id']) ?></td>
                            <td><span class="room-code"><?= e($p['room_id']) ?></span></td>
                            <td><?= e($p['tenant_fname'] . ' ' . $p['tenant_lname']) ?></td>
                            <td><?= thai_month($p['bill_month'], true) ?></td>
                            <td><?= thai_date($p['payment_date'], true) ?></td>
                            <td class="text-end num"><?= money($p['total_paid']) ?></td>
                            <td><?= payment_badge($p['verify_status']) ?></td>
                            <td class="small text-muted" style="max-width:220px"><?= e($p['admin_note'] ?? '') ?></td>
                            <td class="text-end"><?php if ($p['slip_image']): ?><a href="uploads/<?= e($p['slip_image']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="ดูสลิป"><i class="bi bi-image"></i></a><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
