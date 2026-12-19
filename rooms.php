<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$roomTypes = ['ห้องแอร์', 'ห้องพัดลม'];
$conditions = ['ปกติ', 'ชำรุด', 'ส่งซ่อม'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $roomId = strtoupper(trim($_POST['room_id'] ?? ''));
    $back = 'rooms.php' . (isset($_POST['return_room']) ? '?room=' . urlencode($roomId) : '');

    try {
        switch ($action) {
            case 'create_room':
                if (!preg_match('/^[A-Z0-9-]{2,10}$/', $roomId)) {
                    throw new RuntimeException('เลขห้องใช้ตัวอักษรภาษาอังกฤษ/ตัวเลข 2-10 ตัว เช่น A06');
                }
                if (db_val('SELECT COUNT(*) FROM room WHERE room_id = ?', [$roomId])) {
                    throw new RuntimeException("มีห้อง $roomId อยู่แล้ว");
                }
                db_exec(
                    'INSERT INTO room (room_id, floor, room_type, monthly_rent, room_status) VALUES (?, ?, ?, ?, ?)',
                    [$roomId, max(1, (int)$_POST['floor']), $_POST['room_type'], max(0, (float)$_POST['monthly_rent']),
                        ($_POST['room_status'] ?? '') === 'ปิดปรับปรุง' ? 'ปิดปรับปรุง' : 'ว่าง']
                );
                flash('success', "เพิ่มห้อง $roomId แล้ว");
                break;

            case 'update_room':
                $room = db_one('SELECT * FROM room WHERE room_id = ?', [$roomId]);
                if (!$room) {
                    throw new RuntimeException('ไม่พบห้องนี้');
                }
                $status = $room['room_status'];
                $wanted = $_POST['room_status'] ?? $status;
                if (in_array($status, ['ว่าง', 'ปิดปรับปรุง'], true) && in_array($wanted, ['ว่าง', 'ปิดปรับปรุง'], true)) {
                    $status = $wanted; // เปลี่ยนได้เฉพาะห้องที่ไม่มีผู้เช่า/ไม่มีการจอง
                }
                db_exec(
                    'UPDATE room SET floor = ?, room_type = ?, monthly_rent = ?, room_status = ? WHERE room_id = ?',
                    [max(1, (int)$_POST['floor']), $_POST['room_type'], max(0, (float)$_POST['monthly_rent']), $status, $roomId]
                );
                flash('success', "บันทึกข้อมูลห้อง $roomId แล้ว");
                break;

            case 'delete_room':
                $used = db_val('SELECT (SELECT COUNT(*) FROM contract WHERE room_id = ?) + (SELECT COUNT(*) FROM utility_record WHERE room_id = ?)', [$roomId, $roomId]);
                if ($used) {
                    throw new RuntimeException("ห้อง $roomId มีประวัติสัญญาหรือบิลแล้ว จึงลบไม่ได้ (เปลี่ยนเป็น 'ปิดปรับปรุง' แทนได้)");
                }
                db_exec('DELETE FROM room WHERE room_id = ?', [$roomId]);
                flash('success', "ลบห้อง $roomId แล้ว");
                $back = 'rooms.php';
                break;

            case 'add_asset':
                $name = trim($_POST['asset_name'] ?? '');
                if ($name === '') {
                    throw new RuntimeException('กรุณากรอกชื่อทรัพย์สิน');
                }
                db_exec(
                    'INSERT INTO room_asset (asset_id, room_id, asset_name, quantity, asset_condition) VALUES (?, ?, ?, ?, ?)',
                    [next_id('room_asset', 'asset_id', 'AS', 3), $roomId, $name, max(1, (int)$_POST['quantity']),
                        in_array($_POST['asset_condition'] ?? '', $conditions, true) ? $_POST['asset_condition'] : 'ปกติ']
                );
                flash('success', "เพิ่ม $name ในห้อง $roomId แล้ว");
                break;

            case 'update_asset':
                db_exec(
                    'UPDATE room_asset SET asset_name = ?, quantity = ?, asset_condition = ? WHERE asset_id = ? AND room_id = ?',
                    [trim($_POST['asset_name']), max(1, (int)$_POST['quantity']),
                        in_array($_POST['asset_condition'] ?? '', $conditions, true) ? $_POST['asset_condition'] : 'ปกติ',
                        $_POST['asset_id'], $roomId]
                );
                flash('success', 'บันทึกทรัพย์สินแล้ว');
                break;

            case 'delete_asset':
                db_exec('DELETE FROM room_asset WHERE asset_id = ? AND room_id = ?', [$_POST['asset_id'], $roomId]);
                flash('success', 'ลบรายการทรัพย์สินแล้ว');
                break;
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect($back);
}

$rooms = db_all(
    "SELECT r.*, t.tenant_fname, t.tenant_lname, c.contract_status,
            (SELECT COUNT(*) FROM room_asset a WHERE a.room_id = r.room_id) AS asset_count,
            (SELECT COUNT(*) FROM room_asset a WHERE a.room_id = r.room_id AND a.asset_condition <> 'ปกติ') AS asset_broken
     FROM room r
     LEFT JOIN contract c ON c.room_id = r.room_id AND c.contract_status IN ('active','pending')
     LEFT JOIN tenant t ON t.tenant_id = c.tenant_id
     ORDER BY r.floor, r.room_id"
);
$selected = null;
$assets = [];
if (!empty($_GET['room'])) {
    foreach ($rooms as $r) {
        if ($r['room_id'] === $_GET['room']) {
            $selected = $r;
        }
    }
    if ($selected) {
        $assets = db_all('SELECT * FROM room_asset WHERE room_id = ? ORDER BY asset_name', [$selected['room_id']]);
    }
}
$roomCounts = array_count_values(array_column($rooms, 'room_status'));

$pageTitle = 'ห้องพักและทรัพย์สิน';
$active = 'rooms';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>ห้องพักและทรัพย์สิน</h1>
        <p>ทั้งหมด <?= count($rooms) ?> ห้อง · ว่าง <?= $roomCounts['ว่าง'] ?? 0 ?> · มีผู้เช่า <?= $roomCounts['ไม่ว่าง'] ?? 0 ?> · จอง <?= $roomCounts['จอง'] ?? 0 ?> · ปิดปรับปรุง <?= $roomCounts['ปิดปรับปรุง'] ?? 0 ?></p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roomForm" data-mode="create"><i class="bi bi-plus-lg me-1"></i>เพิ่มห้อง</button>
</div>

<?php if ($selected): ?>
    <div class="panel mb-4" id="assets">
        <div class="panel-head">
            <div>
                <h2>ทรัพย์สินในห้อง <span class="room-code"><?= e($selected['room_id']) ?></span></h2>
                <div class="sub"><?= e($selected['room_type']) ?> · ชั้น <?= (int)$selected['floor'] ?> · <?= $selected['tenant_fname'] ? 'ผู้เช่า: ' . e($selected['tenant_fname'] . ' ' . $selected['tenant_lname']) : 'ไม่มีผู้เช่า' ?></div>
            </div>
            <a href="rooms.php" class="btn btn-sm btn-light"><i class="bi bi-x-lg"></i> ปิด</a>
        </div>
        <div class="table-responsive">
            <table class="table table-x">
                <thead><tr><th>รหัส</th><th>รายการ</th><th style="width:110px">จำนวน</th><th style="width:160px">สภาพ</th><th class="text-end" style="width:170px">จัดการ</th></tr></thead>
                <tbody>
                <?php foreach ($assets as $a): $fid = 'asset-' . e($a['asset_id']); ?>
                    <tr>
                        <td class="id"><?= e($a['asset_id']) ?></td>
                        <td><input form="<?= $fid ?>" name="asset_name" class="form-control form-control-sm" value="<?= e($a['asset_name']) ?>" aria-label="ชื่อทรัพย์สิน" required></td>
                        <td><input form="<?= $fid ?>" type="number" min="1" name="quantity" class="form-control form-control-sm" value="<?= (int)$a['quantity'] ?>" aria-label="จำนวน"></td>
                        <td>
                            <select form="<?= $fid ?>" name="asset_condition" class="form-select form-select-sm" aria-label="สภาพ">
                                <?php foreach ($conditions as $c): ?><option <?= $a['asset_condition'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?>
                            </select>
                        </td>
                        <td class="text-end text-nowrap">
                            <form method="post" id="<?= $fid ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="room_id" value="<?= e($selected['room_id']) ?>">
                                <input type="hidden" name="asset_id" value="<?= e($a['asset_id']) ?>">
                                <input type="hidden" name="return_room" value="1">
                                <button name="action" value="update_asset" class="btn btn-sm btn-light"><i class="bi bi-check2"></i> บันทึก</button>
                                <button name="action" value="delete_asset" class="btn btn-sm btn-soft-danger" data-confirm="ลบ <?= e($a['asset_name']) ?> ออกจากห้องนี้?" aria-label="ลบ"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$assets): ?>
                    <tr><td colspan="5"><div class="empty py-3">ยังไม่มีรายการทรัพย์สิน</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="panel-foot">
            <form method="post" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="room_id" value="<?= e($selected['room_id']) ?>">
                <input type="hidden" name="return_room" value="1">
                <div class="col-md-5"><label class="form-label small" for="new_asset">เพิ่มรายการ</label><input id="new_asset" name="asset_name" class="form-control" placeholder="เช่น ตู้เย็น" required></div>
                <div class="col-4 col-md-2"><label class="form-label small" for="new_qty">จำนวน</label><input id="new_qty" type="number" min="1" name="quantity" value="1" class="form-control"></div>
                <div class="col-8 col-md-3"><label class="form-label small" for="new_cond">สภาพ</label>
                    <select id="new_cond" name="asset_condition" class="form-select"><?php foreach ($conditions as $c): ?><option><?= $c ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><button name="action" value="add_asset" class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> เพิ่ม</button></div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head flex-wrap">
        <div class="toolbar">
            <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="ค้นหาเลขห้อง ผู้เช่า" data-table-search="#roomTable" aria-label="ค้นหา"></div>
            <select class="form-select" data-table-filter="#roomTable" aria-label="กรองสถานะ">
                <option value="">ทุกสถานะ</option><option>ว่าง</option><option>ไม่ว่าง</option><option>จอง</option><option>ปิดปรับปรุง</option>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-x" id="roomTable">
            <thead><tr><th>ห้อง</th><th>ชั้น</th><th>ประเภท</th><th class="text-end">ค่าเช่า/เดือน</th><th>สถานะ</th><th>ผู้เช่า</th><th>ทรัพย์สิน</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
            <?php foreach ($rooms as $r): ?>
                <tr data-row data-status="<?= e($r['room_status']) ?>">
                    <td><span class="room-code"><?= e($r['room_id']) ?></span></td>
                    <td><?= (int)$r['floor'] ?></td>
                    <td><?= e($r['room_type']) ?></td>
                    <td class="text-end num"><?= money($r['monthly_rent']) ?></td>
                    <td><?= room_status_badge($r['room_status']) ?></td>
                    <td><?= $r['tenant_fname'] ? e($r['tenant_fname'] . ' ' . $r['tenant_lname']) . ($r['contract_status'] === 'pending' ? ' <span class="cell-sub">รออนุมัติ</span>' : '') : '<span class="text-muted">-</span>' ?></td>
                    <td>
                        <a href="rooms.php?room=<?= urlencode($r['room_id']) ?>#assets"><?= (int)$r['asset_count'] ?> รายการ</a>
                        <?php if ($r['asset_broken']): ?><span class="chip chip-danger chip-plain ms-1">ชำรุด <?= (int)$r['asset_broken'] ?></span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#roomForm" data-mode="edit" data-room='<?= e(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil"></i> แก้ไข</button>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="room_id" value="<?= e($r['room_id']) ?>">
                            <button name="action" value="delete_room" class="btn btn-sm btn-soft-danger" data-confirm="ลบห้อง <?= e($r['room_id']) ?>? (ลบได้เฉพาะห้องที่ยังไม่เคยมีสัญญา/บิล)" aria-label="ลบห้อง <?= e($r['room_id']) ?>"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="roomForm" tabindex="-1" aria-labelledby="roomFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_room">
            <div class="modal-header"><h5 class="modal-title" id="roomFormTitle">เพิ่มห้อง</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="f_room_id">เลขห้อง</label><input id="f_room_id" name="room_id" class="form-control text-uppercase" maxlength="10" required></div>
                    <div class="col-6"><label class="form-label" for="f_floor">ชั้น</label><input id="f_floor" type="number" min="1" name="floor" class="form-control" value="1" required></div>
                    <div class="col-6"><label class="form-label" for="f_type">ประเภท</label>
                        <select id="f_type" name="room_type" class="form-select"><?php foreach ($roomTypes as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
                    <div class="col-6"><label class="form-label" for="f_rent">ค่าเช่า/เดือน (บาท)</label><input id="f_rent" type="number" min="0" step="50" name="monthly_rent" class="form-control" required></div>
                    <div class="col-12"><label class="form-label" for="f_status">สถานะ</label>
                        <select id="f_status" name="room_status" class="form-select"><option>ว่าง</option><option>ปิดปรับปรุง</option></select>
                        <div class="form-text" id="f_status_help">ห้องที่มีผู้เช่าหรือถูกจอง จะเปลี่ยนสถานะอัตโนมัติจากสัญญา</div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary">บันทึก</button></div>
        </form>
    </div>
</div>

<?php
$pageScripts = <<<'JS'
<script>
document.getElementById('roomForm').addEventListener('show.bs.modal', (e) => {
    const m = e.target, btn = e.relatedTarget, edit = btn.dataset.mode === 'edit';
    const r = edit ? JSON.parse(btn.dataset.room) : { room_id: '', floor: 1, room_type: 'ห้องแอร์', monthly_rent: '', room_status: 'ว่าง' };
    m.querySelector('[name=action]').value = edit ? 'update_room' : 'create_room';
    m.querySelector('.modal-title').textContent = edit ? 'แก้ไขห้อง ' + r.room_id : 'เพิ่มห้อง';
    const id = m.querySelector('[name=room_id]');
    id.value = r.room_id; id.readOnly = edit;
    m.querySelector('[name=floor]').value = r.floor;
    m.querySelector('[name=room_type]').value = r.room_type;
    m.querySelector('[name=monthly_rent]').value = r.monthly_rent;
    const st = m.querySelector('[name=room_status]');
    const locked = edit && !['ว่าง', 'ปิดปรับปรุง'].includes(r.room_status);
    st.disabled = locked;
    st.value = locked ? 'ว่าง' : r.room_status;
    document.getElementById('f_status_help').textContent = locked
        ? 'สถานะปัจจุบัน: ' + r.room_status + ' (เปลี่ยนไม่ได้จนกว่าจะสิ้นสุดสัญญา)'
        : 'ห้องที่มีผู้เช่าหรือถูกจอง จะเปลี่ยนสถานะอัตโนมัติจากสัญญา';
});
</script>
JS;
require __DIR__ . '/includes/footer.php';
?>
