<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$statuses = ['รอดำเนินการ', 'รอคิวช่าง', 'กำลังดำเนินการ', 'เสร็จสิ้น', 'ยกเลิก'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $req = db_one('SELECT * FROM maintenance_request WHERE request_id = ?', [$_POST['request_id'] ?? '']);
    $status = $_POST['repair_status'] ?? '';
    if (!$req || !in_array($status, $statuses, true)) {
        flash('danger', 'ข้อมูลไม่ถูกต้อง');
    } else {
        $done = $status === 'เสร็จสิ้น' ? ($req['completed_date'] ?: date('Y-m-d')) : null;
        db_exec(
            'UPDATE maintenance_request SET repair_status = ?, spare_part_cost = ?, admin_note = ?, completed_date = ? WHERE request_id = ?',
            [$status, max(0, (float)($_POST['spare_part_cost'] ?? 0)), trim($_POST['admin_note'] ?? '') ?: null, $done, $req['request_id']]
        );
        flash('success', "อัปเดตงานซ่อม {$req['request_id']} เป็น \"$status\" แล้ว");
    }
    redirect('admin_maintenance.php' . (isset($_POST['tab']) ? '#' . preg_replace('/[^a-z]/', '', $_POST['tab']) : ''));
}

$all = db_all(
    "SELECT m.*, t.tenant_fname, t.tenant_lname, t.tenant_phone
     FROM maintenance_request m JOIN tenant t ON t.tenant_id = m.tenant_id
     ORDER BY FIELD(m.repair_status, 'รอดำเนินการ', 'รอคิวช่าง', 'กำลังดำเนินการ', 'เสร็จสิ้น', 'ยกเลิก'), m.request_date DESC, m.request_id DESC"
);
$open = array_values(array_filter($all, fn($r) => !in_array($r['repair_status'], ['เสร็จสิ้น', 'ยกเลิก'], true)));
$closed = array_values(array_filter($all, fn($r) => in_array($r['repair_status'], ['เสร็จสิ้น', 'ยกเลิก'], true)));
$costYear = array_sum(array_map(fn($r) => substr($r['request_date'], 0, 4) === date('Y') ? (float)$r['spare_part_cost'] : 0, $all));

$pageTitle = 'จัดการแจ้งซ่อม';
$active = 'maintenance';
require __DIR__ . '/includes/header.php';

function repair_table(array $rows, string $tab): void
{
    if (!$rows) {
        echo '<div class="empty"><i class="bi bi-clipboard-check"></i><div class="title">ไม่มีรายการ</div></div>';
        return;
    }
    ?>
    <div class="table-responsive">
        <table class="table table-x">
            <thead><tr><th>รหัส</th><th>ห้อง</th><th>รายละเอียด</th><th>ผู้แจ้ง</th><th>วันที่แจ้ง</th><th class="text-end">ค่าใช้จ่าย</th><th>สถานะ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="id"><?= e($r['request_id']) ?></td>
                    <td><span class="room-code"><?= e($r['room_id'] ?? '-') ?></span></td>
                    <td style="max-width:320px">
                        <div class="d-flex gap-2 align-items-center">
                            <?php if ($r['issue_image']): ?><img src="uploads/<?= e($r['issue_image']) ?>" class="thumb" alt="" loading="lazy"><?php endif; ?>
                            <div class="text-truncate"><?= e($r['description']) ?><span class="cell-sub text-truncate">สะดวก: <?= e($r['preferred_time'] ?: '-') ?></span></div>
                        </div>
                    </td>
                    <td><?= e($r['tenant_fname']) ?><span class="cell-sub"><?= e($r['tenant_phone']) ?></span></td>
                    <td><?= thai_date($r['request_date']) ?></td>
                    <td class="text-end num"><?= $r['spare_part_cost'] > 0 ? money($r['spare_part_cost']) : '<span class="text-muted">-</span>' ?></td>
                    <td><?= repair_badge($r['repair_status']) ?></td>
                    <td class="text-end"><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#req-<?= e($r['request_id']) ?>">จัดการ</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
<div class="page-head">
    <div>
        <h1>จัดการแจ้งซ่อม</h1>
        <p>ค่าซ่อมบำรุงปี <?= date('Y') + 543 ?> รวม <?= money($costYear) ?></p>
    </div>
</div>

<div class="tabs" role="tablist">
    <button class="tab active" data-bs-toggle="tab" data-bs-target="#open" type="button" role="tab">กำลังดำเนินการ<span class="count"><?= count($open) ?></span></button>
    <button class="tab" data-bs-toggle="tab" data-bs-target="#closed" type="button" role="tab">ปิดงานแล้ว<span class="count"><?= count($closed) ?></span></button>
</div>
<div class="tab-content">
    <div class="tab-pane fade show active" id="open" role="tabpanel"><div class="panel"><?php repair_table($open, 'open'); ?></div></div>
    <div class="tab-pane fade" id="closed" role="tabpanel"><div class="panel"><?php repair_table($closed, 'closed'); ?></div></div>
</div>

<?php foreach ($all as $r): ?>
    <div class="modal fade" id="req-<?= e($r['request_id']) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="post" class="modal-content">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= e($r['request_id']) ?>">
                <input type="hidden" name="tab" value="<?= in_array($r['repair_status'], ['เสร็จสิ้น', 'ยกเลิก'], true) ? 'closed' : 'open' ?>">
                <div class="modal-header"><h5 class="modal-title">งานซ่อม <?= e($r['request_id']) ?> · ห้อง <?= e($r['room_id'] ?? '-') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="form-section mt-0"><i class="bi bi-chat-left-text"></i> ข้อมูลจากผู้เช่า</div>
                            <p class="mb-2"><?= nl2br(e($r['description'])) ?></p>
                            <dl class="kv small mb-3">
                                <dt>ผู้แจ้ง</dt><dd><?= e($r['tenant_fname'] . ' ' . $r['tenant_lname']) ?> · <a href="tel:<?= e($r['tenant_phone']) ?>"><?= e($r['tenant_phone']) ?></a></dd>
                                <dt>วันที่แจ้ง</dt><dd><?= thai_date($r['request_date']) ?></dd>
                                <dt>เวลาสะดวก</dt><dd><?= e($r['preferred_time'] ?: '-') ?></dd>
                                <?php if ($r['completed_date']): ?><dt>เสร็จเมื่อ</dt><dd><?= thai_date($r['completed_date']) ?></dd><?php endif; ?>
                            </dl>
                            <?php if ($r['issue_image']): ?>
                                <a href="uploads/<?= e($r['issue_image']) ?>" target="_blank" rel="noopener"><img src="uploads/<?= e($r['issue_image']) ?>" alt="รูปปัญหา" class="img-fluid rounded-3 border" style="max-height:220px"></a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <div class="form-section mt-0"><i class="bi bi-wrench"></i> การดำเนินการ</div>
                            <div class="mb-3">
                                <label class="form-label" for="st-<?= e($r['request_id']) ?>">สถานะ</label>
                                <select id="st-<?= e($r['request_id']) ?>" name="repair_status" class="form-select">
                                    <?php foreach ($statuses as $s): ?><option <?= $r['repair_status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="cost-<?= e($r['request_id']) ?>">ค่าอะไหล่ / ค่าใช้จ่าย (บาท)</label>
                                <input id="cost-<?= e($r['request_id']) ?>" type="number" min="0" step="0.01" name="spare_part_cost" class="form-control" value="<?= e((float)$r['spare_part_cost']) ?>">
                            </div>
                            <div>
                                <label class="form-label" for="note-<?= e($r['request_id']) ?>">ข้อความถึงผู้เช่า</label>
                                <textarea id="note-<?= e($r['request_id']) ?>" name="admin_note" rows="3" class="form-control" placeholder="เช่น นัดช่างเข้าวันเสาร์ 10:00"><?= e($r['admin_note'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary">บันทึก</button></div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
