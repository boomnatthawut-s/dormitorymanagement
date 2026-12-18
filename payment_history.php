<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('tenant');
$tid = tenant_id();

$bills = db_all(
    "SELECT b.*,
            (SELECT verify_status FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_status,
            (SELECT admin_note FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_note
     FROM bill b JOIN contract c ON c.contract_id = b.contract_id
     WHERE c.tenant_id = ? ORDER BY b.bill_month DESC",
    [$tid]
);
$paidTotal = array_sum(array_map(fn($b) => $b['bill_status'] === 'paid' ? (float)$b['net_total'] : 0, $bills));
$unpaidTotal = array_sum(array_map(fn($b) => $b['bill_status'] === 'pending' ? (float)$b['net_total'] : 0, $bills));
$avgUnits = $bills ? array_sum(array_column($bills, 'electric_units')) / count($bills) : 0;

$pageTitle = 'ประวัติบิล';
$active = 'bills';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ประวัติบิลค่าใช้จ่าย</h1>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="panel stat"><div class="stat-label"><span class="stat-icon tone-success"><i class="bi bi-check2-circle"></i></span>ชำระแล้วทั้งหมด</div><div class="stat-value"><?= money($paidTotal) ?></div></div></div>
    <div class="col-sm-4"><div class="panel stat"><div class="stat-label"><span class="stat-icon tone-danger"><i class="bi bi-hourglass"></i></span>ค้างชำระ</div><div class="stat-value"><?= money($unpaidTotal) ?></div></div></div>
    <div class="col-sm-4"><div class="panel stat"><div class="stat-label"><span class="stat-icon tone-warning"><i class="bi bi-lightning"></i></span>ใช้ไฟเฉลี่ย</div><div class="stat-value"><?= number_format($avgUnits) ?> <span class="fs-6 fw-normal text-muted">หน่วย/เดือน</span></div></div></div>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-x">
            <thead><tr><th>รอบบิล</th><th>ครบกำหนด</th><th class="text-end">ค่าเช่า</th><th class="text-end">ค่าไฟ</th><th class="text-end">ค่าน้ำ</th><th class="text-end">ค่าปรับ</th><th class="text-end">ยอดสุทธิ</th><th>สถานะ</th><th class="text-end"></th></tr></thead>
            <tbody>
            <?php foreach ($bills as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= thai_month($b['bill_month']) ?><span class="cell-sub id"><?= e($b['bill_id']) ?> · ห้อง <?= e($b['room_id']) ?></span></td>
                    <td><?= thai_date($b['due_date']) ?><?= $b['paid_date'] ? '<span class="cell-sub">ชำระ ' . thai_date($b['paid_date']) . '</span>' : '' ?></td>
                    <td class="text-end num"><?= money($b['room_rent']) ?></td>
                    <td class="text-end num"><?= money($b['electric_total']) ?><span class="cell-sub"><?= number_format((float)$b['electric_units']) ?> หน่วย</span></td>
                    <td class="text-end num"><?= money($b['water_total']) ?></td>
                    <td class="text-end num"><?= $b['penalty_total'] > 0 ? '<span class="text-danger">' . money($b['penalty_total']) . '</span>' : '-' ?></td>
                    <td class="text-end num fw-semibold"><?= money($b['net_total']) ?></td>
                    <td><?= bill_badge($b, $b['pay_status']) ?><?= $b['bill_status'] === 'pending' && $b['pay_status'] === 'rejected' ? '<span class="cell-sub text-danger" style="max-width:200px;white-space:normal">สลิปไม่ผ่าน: ' . e($b['pay_note']) . '</span>' : '' ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($b['bill_status'] === 'pending' && $b['pay_status'] !== 'pending'): ?>
                            <a href="payment.php?bill=<?= urlencode($b['bill_id']) ?>" class="btn btn-sm btn-primary">ชำระ</a>
                        <?php endif; ?>
                        <a href="invoice.php?id=<?= urlencode($b['bill_id']) ?>" class="btn btn-sm btn-light" title="<?= $b['bill_status'] === 'paid' ? 'ใบเสร็จ' : 'ใบแจ้งหนี้' ?>"><i class="bi bi-printer"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bills): ?><tr><td colspan="9"><div class="empty"><i class="bi bi-receipt"></i>ยังไม่มีบิล</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
