<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid = $_POST['tenant_id'] ?? '';
    $tenant = db_one("SELECT * FROM tenant WHERE tenant_id = ? AND tenant_status = 'pending'", [$tid]);
    $contract = db_one("SELECT * FROM contract WHERE tenant_id = ? AND contract_status = 'pending'", [$tid]);

    if (!$tenant || !$contract) {
        flash('danger', 'ไม่พบคำขอนี้ หรือได้รับการดำเนินการไปแล้ว');
    } elseif (($_POST['action'] ?? '') === 'approve') {
        $deposit = max(0, (float)($_POST['deposit_total'] ?? $contract['deposit_total']));
        try {
            transaction(function () use ($tid, $contract, $deposit) {
                $occupied = db_val("SELECT COUNT(*) FROM contract WHERE room_id = ? AND contract_status = 'active'", [$contract['room_id']]);
                if ($occupied) {
                    throw new RuntimeException('ห้อง ' . $contract['room_id'] . ' มีผู้เช่าอยู่แล้ว ไม่สามารถอนุมัติได้');
                }
                db_exec("UPDATE tenant SET tenant_status = 'active' WHERE tenant_id = ?", [$tid]);
                db_exec(
                    "UPDATE contract SET contract_status = 'active', signed_date = CURDATE(), deposit_total = ? WHERE contract_id = ?",
                    [$deposit, $contract['contract_id']]
                );
                db_exec("UPDATE room SET room_status = 'ไม่ว่าง' WHERE room_id = ?", [$contract['room_id']]);
            });
            flash('success', "อนุมัติ {$tenant['tenant_fname']} {$tenant['tenant_lname']} เข้าพักห้อง {$contract['room_id']} แล้ว (สัญญา {$contract['contract_id']})");
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
    } elseif (($_POST['action'] ?? '') === 'reject') {
        transaction(function () use ($tid, $contract) {
            db_exec('DELETE FROM tenant WHERE tenant_id = ?', [$tid]);
            $stillReserved = db_val("SELECT COUNT(*) FROM contract WHERE room_id = ? AND contract_status IN ('active','pending')", [$contract['room_id']]);
            if (!$stillReserved) {
                db_exec("UPDATE room SET room_status = 'ว่าง' WHERE room_id = ? AND room_status = 'จอง'", [$contract['room_id']]);
            }
        });
        flash('success', "ปฏิเสธคำขอของ {$tenant['tenant_fname']} และคืนสถานะห้อง {$contract['room_id']} เป็นห้องว่างแล้ว");
    }
    redirect('approve.php');
}

$requests = db_all(
    "SELECT t.*, c.contract_id, c.room_id, c.start_date, c.deposit_total, r.room_type, r.monthly_rent,
            p.parent_fname, p.parent_lname, p.relation_tenant, p.parent_phone, p.parent_address
     FROM tenant t
     JOIN contract c ON c.tenant_id = t.tenant_id AND c.contract_status = 'pending'
     JOIN room r ON r.room_id = c.room_id
     LEFT JOIN parent p ON p.tenant_id = t.tenant_id
     WHERE t.tenant_status = 'pending'
     ORDER BY t.created_at"
);

$pageTitle = 'อนุมัติผู้เช่าใหม่';
$active = 'approve';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>อนุมัติผู้เช่าใหม่</h1>
    </div>
</div>

<?php if (!$requests): ?>
    <div class="panel"><div class="empty"><i class="bi bi-person-check"></i><div class="title">ไม่มีคำขอรออนุมัติ</div>เมื่อมีผู้สมัครเข้าพักใหม่ รายการจะแสดงที่นี่</div></div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($requests as $r): ?>
            <div class="col-lg-6">
                <div class="panel h-100 d-flex flex-column">
                    <div class="panel-head">
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar" style="width:44px;height:44px"><?= e(mb_substr($r['tenant_fname'], 0, 1)) ?></span>
                            <div>
                                <h3 class="mb-0"><?= e($r['tenant_fname'] . ' ' . $r['tenant_lname']) ?></h3>
                                <div class="sub"><span class="id"><?= e($r['tenant_id']) ?></span> · สมัครเมื่อ <?= thai_date($r['created_at'], true) ?></div>
                            </div>
                        </div>
                        <span class="chip chip-warning">รออนุมัติ</span>
                    </div>
                    <div class="panel-body flex-grow-1">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="form-section mt-0"><i class="bi bi-door-open"></i> ห้องที่จอง</div>
                                <dl class="kv">
                                    <dt>ห้อง</dt><dd><span class="room-code"><?= e($r['room_id']) ?></span> <?= e($r['room_type']) ?></dd>
                                    <dt>ค่าเช่า</dt><dd class="num"><?= money($r['monthly_rent']) ?></dd>
                                    <dt>เข้าพัก</dt><dd><?= thai_date($r['start_date']) ?></dd>
                                </dl>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-section mt-0"><i class="bi bi-person"></i> ติดต่อ</div>
                                <dl class="kv">
                                    <dt>โทร</dt><dd><a href="tel:<?= e($r['tenant_phone']) ?>"><?= e($r['tenant_phone']) ?></a></dd>
                                    <dt>LINE</dt><dd><?= e($r['tenant_lineid'] ?: '-') ?></dd>
                                    <dt>ผู้ใช้</dt><dd><?= e($r['tenant_username']) ?></dd>
                                </dl>
                            </div>
                            <div class="col-12">
                                <div class="form-section mt-0"><i class="bi bi-telephone"></i> ผู้ปกครอง</div>
                                <?php if ($r['parent_fname']): ?>
                                    <div><?= e($r['parent_fname'] . ' ' . $r['parent_lname']) ?> (<?= e($r['relation_tenant']) ?>) · <a href="tel:<?= e($r['parent_phone']) ?>"><?= e($r['parent_phone']) ?></a></div>
                                    <div class="small text-muted"><?= e($r['parent_address']) ?></div>
                                <?php else: ?>
                                    <div class="text-muted small">ไม่ได้ระบุ</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="panel-foot">
                        <form method="post" class="d-flex flex-wrap gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tenant_id" value="<?= e($r['tenant_id']) ?>">
                            <div class="input-group input-group-sm" style="max-width: 220px">
                                <span class="input-group-text">ค่าประกัน ฿</span>
                                <input type="number" name="deposit_total" min="0" step="100" class="form-control" value="<?= e((float)$r['deposit_total']) ?>" aria-label="ค่าประกัน">
                            </div>
                            <div class="ms-auto d-flex gap-2">
                                <button name="action" value="reject" class="btn btn-sm btn-soft-danger"
                                        data-confirm="ปฏิเสธคำขอของ <?= e($r['tenant_fname']) ?>? ข้อมูลผู้สมัครจะถูกลบและห้องจะกลับเป็นห้องว่าง">
                                    <i class="bi bi-x-lg"></i> ปฏิเสธ
                                </button>
                                <button name="action" value="approve" class="btn btn-sm btn-primary"
                                        data-confirm="อนุมัติให้ <?= e($r['tenant_fname']) ?> เข้าพักห้อง <?= e($r['room_id']) ?>?">
                                    <i class="bi bi-check-lg"></i> อนุมัติเข้าพัก
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
