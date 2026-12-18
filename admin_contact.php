<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$rows = db_all(
    "SELECT c.room_id, t.tenant_id, t.tenant_fname, t.tenant_lname, t.tenant_phone, t.tenant_lineid,
            p.parent_fname, p.parent_lname, p.relation_tenant, p.parent_phone, p.parent_address
     FROM contract c
     JOIN tenant t ON t.tenant_id = c.tenant_id
     LEFT JOIN parent p ON p.tenant_id = t.tenant_id
     WHERE c.contract_status = 'active'
     ORDER BY c.room_id"
);

$pageTitle = 'รายชื่อผู้เช่า';
$active = 'contacts';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>รายชื่อผู้เช่าและผู้ติดต่อฉุกเฉิน</h1>
        <p>ผู้เช่าปัจจุบัน <?= count($rows) ?> คน</p>
    </div>
    <button class="btn btn-light no-print" onclick="window.print()"><i class="bi bi-printer me-1"></i>พิมพ์รายชื่อ</button>
</div>

<div class="panel">
    <div class="panel-head no-print">
        <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="ค้นหาชื่อ ห้อง หรือเบอร์โทร" data-table-search="#contactTable" aria-label="ค้นหา"></div>
    </div>
    <div class="table-responsive">
        <table class="table table-x" id="contactTable">
            <thead><tr><th>ห้อง</th><th>ผู้เช่า</th><th>โทรศัพท์</th><th>LINE</th><th>ผู้ติดต่อฉุกเฉิน</th><th>โทรศัพท์ฉุกเฉิน</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr data-row>
                    <td><span class="room-code"><?= e($r['room_id']) ?></span></td>
                    <td><?= e($r['tenant_fname'] . ' ' . $r['tenant_lname']) ?><span class="cell-sub id"><?= e($r['tenant_id']) ?></span></td>
                    <td><a href="tel:<?= e($r['tenant_phone']) ?>"><i class="bi bi-telephone me-1"></i><?= e($r['tenant_phone']) ?></a></td>
                    <td><?= e($r['tenant_lineid'] ?: '-') ?></td>
                    <td>
                        <?php if ($r['parent_fname']): ?>
                            <?= e($r['parent_fname'] . ' ' . $r['parent_lname']) ?> <span class="chip chip-muted chip-plain"><?= e($r['relation_tenant']) ?></span>
                            <span class="cell-sub"><?= e($r['parent_address']) ?></span>
                        <?php else: ?><span class="text-muted fst-italic">ไม่มีข้อมูล</span><?php endif; ?>
                    </td>
                    <td><?= $r['parent_phone'] ? '<a href="tel:' . e($r['parent_phone']) . '" class="fw-semibold" style="color:var(--danger)"><i class="bi bi-telephone-fill me-1"></i>' . e($r['parent_phone']) . '</a>' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6"><div class="empty">ยังไม่มีผู้เช่า</div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
