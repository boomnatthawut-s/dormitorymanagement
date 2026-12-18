<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('tenant');
$tid = tenant_id();
$contract = active_contract($tid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    try {
        if ($action === 'cancel') {
            $n = db_exec(
                "UPDATE maintenance_request SET repair_status = 'ยกเลิก', admin_note = 'ผู้เช่ายกเลิกเอง'
                 WHERE request_id = ? AND tenant_id = ? AND repair_status = 'รอดำเนินการ'",
                [$_POST['request_id'] ?? '', $tid]
            );
            if (!$n) {
                throw new RuntimeException('ยกเลิกได้เฉพาะรายการที่ยังไม่ได้รับเรื่อง');
            }
            flash('success', 'ยกเลิกการแจ้งซ่อมแล้ว');
        } else {
            $desc = trim($_POST['description'] ?? '');
            if (mb_strlen($desc) < 5) {
                throw new RuntimeException('กรุณาอธิบายปัญหาอย่างน้อย 5 ตัวอักษร');
            }
            if (!$contract) {
                throw new RuntimeException('ไม่พบสัญญาเช่าที่ใช้งานอยู่');
            }
            $category = trim($_POST['category'] ?? '');
            $image = handle_image_upload('issue_image', 'issue');
            $id = next_id('maintenance_request', 'request_id', 'REQ', 3);
            db_exec(
                "INSERT INTO maintenance_request (request_id, description, issue_image, preferred_time, request_date, repair_status, tenant_id, room_id)
                 VALUES (?, ?, ?, ?, CURDATE(), 'รอดำเนินการ', ?, ?)",
                [$id, ($category ? "[$category] " : '') . $desc, $image, trim($_POST['preferred_time'] ?? ''), $tid, $contract['room_id']]
            );
            flash('success', "ส่งเรื่องแจ้งซ่อม $id แล้ว ติดตามสถานะได้ที่หน้านี้");
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('maintenance.php');
}

$list = db_all('SELECT * FROM maintenance_request WHERE tenant_id = ? ORDER BY request_date DESC, request_id DESC', [$tid]);
$steps = ['รอดำเนินการ' => 1, 'รอคิวช่าง' => 2, 'กำลังดำเนินการ' => 3, 'เสร็จสิ้น' => 4];

$pageTitle = 'แจ้งซ่อม';
$active = 'maintenance';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>แจ้งซ่อม</h1>
<?php if ($contract): ?>        <p>ห้อง <?= e($contract['room_id']) ?></p>
<?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" enctype="multipart/form-data" class="panel">
            <?= csrf_field() ?>
            <div class="panel-head"><h2>แจ้งปัญหาใหม่</h2></div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label" for="category">หมวดหมู่</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">-- เลือก --</option>
                        <option>ไฟฟ้า</option><option>ประปา</option><option>เครื่องปรับอากาศ</option><option>เฟอร์นิเจอร์</option><option>ประตู/หน้าต่าง</option><option>อื่น ๆ</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">รายละเอียดปัญหา</label>
                    <textarea id="description" name="description" rows="4" class="form-control" required minlength="5" placeholder="เช่น แอร์มีน้ำหยด, ก๊อกน้ำรั่ว"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="preferred_time">ช่วงเวลาที่สะดวกให้ช่างเข้า</label>
                    <input id="preferred_time" name="preferred_time" class="form-control" placeholder="เช่น เสาร์-อาทิตย์ ช่วงบ่าย" list="times">
                    <datalist id="times"><option value="ช่วงเช้า"><option value="ช่วงบ่าย"><option value="ช่วงเย็นหลัง 18:00"><option value="เสาร์-อาทิตย์"><option value="สะดวกทุกวัน"></datalist>
                </div>
                <label class="form-label">รูปภาพประกอบ <span class="text-muted fw-normal">(ไม่บังคับ)</span></label>
                <label class="dropzone">
                    <input type="file" name="issue_image" accept="image/jpeg,image/png,image/webp" class="visually-hidden">
                    <i class="bi bi-camera"></i>
                    <div class="fw-semibold mt-1" data-text>แนบรูปปัญหา</div>
                    <div class="small text-muted">ไม่เกิน 5 MB</div>
                    <div data-preview></div>
                </label>
            </div>
            <div class="panel-foot text-end"><button class="btn btn-primary" <?= $contract ? '' : 'disabled' ?>><i class="bi bi-send me-1"></i>ส่งเรื่องแจ้งซ่อม</button></div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-head"><h2>รายการแจ้งซ่อมของฉัน</h2><span class="chip chip-muted chip-plain"><?= count($list) ?></span></div>
            <?php if (!$list): ?>
                <div class="empty"><i class="bi bi-tools"></i><div class="title">ยังไม่มีการแจ้งซ่อม</div>หากมีปัญหาในห้อง แจ้งได้ทางฟอร์มด้านซ้าย</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($list as $r): $step = $steps[$r['repair_status']] ?? 0; ?>
                        <div class="list-group-item px-4 py-3">
                            <div class="d-flex gap-3">
                                <?php if ($r['issue_image']): ?>
                                    <a href="uploads/<?= e($r['issue_image']) ?>" target="_blank" rel="noopener"><img src="uploads/<?= e($r['issue_image']) ?>" class="thumb" alt="รูปปัญหา" loading="lazy"></a>
                                <?php endif; ?>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between gap-2">
                                        <div class="fw-semibold"><?= e($r['description']) ?></div>
                                        <?= repair_badge($r['repair_status']) ?>
                                    </div>
                                    <div class="small text-muted mb-2"><span class="id"><?= e($r['request_id']) ?></span> · แจ้ง <?= thai_date($r['request_date']) ?> · สะดวก <?= e($r['preferred_time'] ?: '-') ?></div>
                                    <?php if ($r['repair_status'] !== 'ยกเลิก'): ?>
                                        <div class="progress-steps mb-2" aria-label="ความคืบหน้า <?= $step ?> จาก 4"><?php for ($i = 1; $i <= 4; $i++): ?><span class="<?= $i <= $step ? 'on' : '' ?>"></span><?php endfor; ?></div>
                                    <?php endif; ?>
                                    <?php if ($r['admin_note']): ?>
                                        <div class="small p-2 rounded-2" style="background:var(--surface-2)"><i class="bi bi-chat-left-dots me-1 text-muted"></i><?= e($r['admin_note']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($r['repair_status'] === 'รอดำเนินการ'): ?>
                                        <form method="post" class="mt-2">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="request_id" value="<?= e($r['request_id']) ?>">
                                            <button name="action" value="cancel" class="btn btn-sm btn-link text-danger p-0" data-confirm="ยกเลิกการแจ้งซ่อมนี้?">ยกเลิกการแจ้ง</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
