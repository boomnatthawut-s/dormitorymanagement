<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('admin');

$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? $_POST['bill_month'] ?? '')
    ? ($_GET['month'] ?? $_POST['bill_month'])
    : date('Y-m', strtotime('first day of last month'));
$monthStart = $month . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

function default_due_date(string $month): string
{
    $day = max(1, min(28, (int)setting('due_day', '10')));
    $due = date('Y-m-', strtotime($month . '-01 +1 month')) . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
    return $due < date('Y-m-d') ? date('Y-m-d', strtotime('+7 day')) : $due;
}

// แก้/ลบได้เฉพาะบิลที่ยังไม่จ่าย ไม่มีสลิปค้าง และเป็นมิเตอร์ล่าสุดของห้อง
function bill_editable(array $b): bool
{
    if ($b['bill_status'] !== 'pending') {
        return false;
    }
    if (db_val("SELECT COUNT(*) FROM payment WHERE bill_id = ? AND verify_status IN ('pending','verified')", [$b['bill_id']])) {
        return false;
    }
    $latest = db_val('SELECT record_id FROM utility_record WHERE room_id = ? ORDER BY record_date DESC, record_id DESC LIMIT 1', [$b['room_id']]);
    return $latest === $b['record_id'];
}

// คืนค่า [เลขบิล, ห้อง, ยอดรวม]
function create_bill(string $contractId, string $month, float $meter, float $firstPrev, float $rate, float $water, ?float $rent, string $due): array
{
    $contract = db_one(
        "SELECT c.*, r.monthly_rent FROM contract c JOIN room r ON r.room_id = c.room_id
         WHERE c.contract_id = ? AND c.contract_status = 'active'",
        [$contractId]
    );
    if (!$contract) {
        throw new RuntimeException('ไม่พบสัญญาที่ใช้งานอยู่');
    }
    $room = $contract['room_id'];
    if (db_val('SELECT COUNT(*) FROM bill WHERE room_id = ? AND bill_month = ?', [$room, $month])) {
        throw new RuntimeException("ห้อง $room มีบิลรอบ " . thai_month($month) . ' แล้ว');
    }
    // ห้องที่ไม่เคยจดมิเตอร์ ใช้เลขตั้งต้นที่กรอกมา
    $prev = (float)(db_val('SELECT electric_meter FROM utility_record WHERE room_id = ? ORDER BY record_date DESC, record_id DESC LIMIT 1', [$room]) ?? $firstPrev);
    if ($meter < $prev) {
        throw new RuntimeException("ห้อง $room: เลขใหม่ ($meter) น้อยกว่าเลขเดิม ($prev)");
    }
    $rent = $rent ?? (float)$contract['monthly_rent'];
    $units = $meter - $prev;
    $elec = round($units * $rate, 2);
    $total = $rent + $elec + $water;
    $billId = transaction(function () use ($room, $prev, $meter, $rate, $water, $rent, $due, $units, $elec, $total, $month, $contract) {
        $rid = next_id('utility_record', 'record_id', 'REC', 3);
        db_exec(
            'INSERT INTO utility_record (record_id, room_id, record_date, prev_meter, electric_meter, electric_rate, water_rate) VALUES (?, ?, CURDATE(), ?, ?, ?, ?)',
            [$rid, $room, $prev, $meter, $rate, $water]
        );
        $bid = next_id('bill', 'bill_id', 'BIL', 3);
        db_exec(
            "INSERT INTO bill (bill_id, bill_month, bill_date, due_date, room_rent, electric_units, electric_total, water_total, penalty_total, net_total, bill_status, record_id, room_id, contract_id)
             VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?, 0, ?, 'pending', ?, ?, ?)",
            [$bid, $month, $due, $rent, $units, $elec, $water, $total, $rid, $room, $contract['contract_id']]
        );
        return $bid;
    });
    return [$billId, $room, $total];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $meter = (float)($_POST['electric_meter'] ?? 0);
    $rate = max(0, (float)($_POST['electric_rate'] ?? 0));
    $water = max(0, (float)($_POST['water_total'] ?? 0));
    $rent = max(0, (float)($_POST['room_rent'] ?? 0));
    $due = $_POST['due_date'] ?? '';

    try {
        if (!in_array($action, ['create', 'batch', 'update', 'delete'], true)) {
            throw new RuntimeException('คำสั่งไม่ถูกต้อง');
        }
        if ($action !== 'delete' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            throw new RuntimeException('กรุณาระบุวันครบกำหนดชำระ');
        }

        if ($action === 'create') {
            [$billId, $room, $total] = create_bill($_POST['contract_id'] ?? '', $month, $meter, (float)($_POST['prev_meter'] ?? 0), $rate, $water, $rent, $due);
            flash('success', "ออกบิล $billId ห้อง $room ยอด " . money($total) . ' แล้ว');
        } elseif ($action === 'batch') {
            $done = [];
            $sum = 0;
            $failed = [];
            foreach ((array)($_POST['meters'] ?? []) as $cid => $value) {
                if (!is_string($value) || trim($value) === '') {
                    continue;
                }
                try {
                    if (!is_numeric($value)) {
                        throw new RuntimeException('เลขมิเตอร์ต้องเป็นตัวเลข');
                    }
                    [, $room, $total] = create_bill((string)$cid, $month, (float)$value, (float)($_POST['prevs'][$cid] ?? 0),
                        (float)setting('electric_rate'), (float)setting('water_flat'), null, $due);
                    $done[] = $room;
                    $sum += $total;
                } catch (RuntimeException $e) {
                    $failed[$cid] = $value;
                    flash('danger', $e->getMessage());
                }
            }
            $_SESSION['meter_retry'] = $failed;
            if ($done) {
                flash('success', 'ออกบิลแล้ว ' . count($done) . ' ห้อง (' . implode(', ', $done) . ') รวม ' . money($sum));
            } elseif (!$failed) {
                flash('warning', 'ยังไม่ได้กรอกเลขมิเตอร์');
            }
        } else {
            $bill = db_one('SELECT b.*, u.prev_meter FROM bill b JOIN utility_record u ON u.record_id = b.record_id WHERE b.bill_id = ?', [$_POST['bill_id'] ?? '']);
            if (!$bill) {
                throw new RuntimeException('ไม่พบบิล');
            }
            if (!bill_editable($bill)) {
                throw new RuntimeException("บิล {$bill['bill_id']} แก้ไขหรือลบไม่ได้ (ชำระแล้ว / มีสลิปรอตรวจ / มีการจดมิเตอร์ครั้งถัดไปแล้ว)");
            }
            if ($action === 'delete') {
                transaction(function () use ($bill) {
                    db_exec('DELETE FROM payment WHERE bill_id = ?', [$bill['bill_id']]);
                    db_exec('DELETE FROM bill WHERE bill_id = ?', [$bill['bill_id']]);
                    db_exec('DELETE FROM utility_record WHERE record_id = ?', [$bill['record_id']]);
                });
                flash('success', "ลบบิล {$bill['bill_id']} และข้อมูลการจดมิเตอร์แล้ว");
            } else {
                $prev = (float)$bill['prev_meter'];
                if ($meter < $prev) {
                    throw new RuntimeException("เลขมิเตอร์ใหม่ต้องไม่น้อยกว่าเลขเดิม ($prev)");
                }
                $units = $meter - $prev;
                $elec = round($units * $rate, 2);
                transaction(function () use ($bill, $meter, $rate, $water, $rent, $due, $units, $elec) {
                    db_exec('UPDATE utility_record SET electric_meter = ?, electric_rate = ?, water_rate = ? WHERE record_id = ?', [$meter, $rate, $water, $bill['record_id']]);
                    db_exec(
                        'UPDATE bill SET room_rent = ?, electric_units = ?, electric_total = ?, water_total = ?, penalty_total = 0,
                                net_total = ?, due_date = ? WHERE bill_id = ?',
                        [$rent, $units, $elec, $water, $rent + $elec + $water, $due, $bill['bill_id']]
                    );
                });
                apply_late_penalties();
                flash('success', "แก้ไขบิล {$bill['bill_id']} แล้ว");
            }
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('meter.php?month=' . $month);
}

$rows = db_all(
    "SELECT c.contract_id, c.room_id, c.contract_status, r.monthly_rent, r.room_type, t.tenant_fname, t.tenant_lname,
            b.bill_id, b.bill_status, b.net_total, b.electric_units, b.room_rent, b.water_total, b.due_date, b.record_id,
            u.prev_meter AS bill_prev, u.electric_meter AS bill_meter, u.electric_rate AS bill_rate,
            (SELECT electric_meter FROM utility_record x WHERE x.room_id = c.room_id ORDER BY record_date DESC, record_id DESC LIMIT 1) AS last_meter,
            (SELECT verify_status FROM payment p WHERE p.bill_id = b.bill_id ORDER BY payment_date DESC LIMIT 1) AS pay_status
     FROM contract c
     JOIN room r ON r.room_id = c.room_id
     JOIN tenant t ON t.tenant_id = c.tenant_id
     LEFT JOIN bill b ON b.contract_id = c.contract_id AND b.bill_month = ?
     LEFT JOIN utility_record u ON u.record_id = b.record_id
     WHERE c.start_date <= ?
       AND (c.contract_status = 'active' OR (c.contract_status = 'terminated' AND b.bill_id IS NOT NULL))
     ORDER BY c.room_id",
    [$month, $monthEnd]
);
$billed = array_filter($rows, fn($r) => $r['bill_id']);
$waiting = array_filter($rows, fn($r) => !$r['bill_id']);
$retry = $_SESSION['meter_retry'] ?? [];
unset($_SESSION['meter_retry']);
$totalBilled = array_sum(array_column($billed, 'net_total'));
$defaultDue = default_due_date($month);
$months = [];
for ($i = 0; $i < 12; $i++) {
    $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
}

$pageTitle = 'จดมิเตอร์ / ออกบิล';
$active = 'meter';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>จดมิเตอร์ / ออกบิล</h1>
        <p>อัตราค่าไฟ <?= money(setting('electric_rate')) ?>/หน่วย · ค่าน้ำเหมาจ่าย <?= money(setting('water_flat')) ?>/เดือน · <a href="settings.php">เปลี่ยนอัตรา</a></p>
    </div>
    <form method="get" class="d-flex align-items-center gap-2">
        <label for="month" class="text-muted small text-nowrap">รอบบิล</label>
        <select id="month" name="month" class="form-select" onchange="this.form.submit()">
            <?php foreach ($months as $m): ?><option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= thai_month($m) ?></option><?php endforeach; ?>
        </select>
    </form>
</div>

<div class="panel row g-0 mx-0 mb-4 stat-row d-none d-md-flex">
    <div class="col-sm-4"><div class="stat"><div class="stat-label">ออกบิลแล้ว</div><div class="stat-value"><?= count($billed) ?> <span class="fs-6 text-muted fw-normal">/ <?= count($rows) ?> ห้อง</span></div>
        <div class="mini-bar"><span style="width: <?= $rows ? round(count($billed) / count($rows) * 100) : 0 ?>%"></span></div></div></div>
    <div class="col-sm-4"><div class="stat"><div class="stat-label">ยอดเรียกเก็บรอบนี้</div><div class="stat-value"><?= money($totalBilled) ?></div></div></div>
    <div class="col-sm-4"><div class="stat"><div class="stat-label">ชำระแล้ว</div><div class="stat-value"><?= count(array_filter($billed, fn($b) => $b['bill_status'] === 'paid')) ?> <span class="fs-6 text-muted fw-normal">บิล</span></div></div></div>
</div>

<?php if ($waiting): ?>
<form method="post" class="panel mb-4" id="batchForm" data-rate="<?= (float)setting('electric_rate') ?>" data-water="<?= (float)setting('water_flat') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="bill_month" value="<?= e($month) ?>">
    <div class="panel-head flex-wrap">
        <div><h2>ยังไม่ออกบิล <?= count($waiting) ?> ห้อง</h2><div class="sub">กรอกเลขมิเตอร์แล้วกด Enter เพื่อไปห้องถัดไป ห้องที่ยังไม่ได้จดให้เว้นว่างไว้</div></div>
        <label class="d-flex align-items-center gap-2 text-nowrap">ครบกำหนด <input type="date" name="due_date" class="form-control" value="<?= e($defaultDue) ?>" required></label>
    </div>
    <table class="table table-x meter-entry">
        <thead><tr><th>ห้อง</th><th class="text-end">เลขเดิม</th><th>เลขใหม่</th><th class="text-end">ยอดบิล</th><th class="d-none d-md-table-cell"></th></tr></thead>
        <tbody>
        <?php foreach ($waiting as $r): $cid = $r['contract_id']; ?>
            <tr data-rent="<?= (float)$r['monthly_rent'] ?>">
                <td><span class="room-code"><?= e($r['room_id']) ?></span><span class="cell-sub"><?= e($r['tenant_fname']) ?><span class="d-none d-md-inline"> <?= e($r['tenant_lname']) ?></span></span></td>
                <td class="text-end num">
                    <?php if ($r['last_meter'] === null): ?>
                        <input type="number" step="0.01" min="0" name="prevs[<?= e($cid) ?>]" value="0" class="form-control text-end" data-prev aria-label="เลขตั้งต้นห้อง <?= e($r['room_id']) ?>">
                    <?php else: ?>
                        <span data-prev="<?= (float)$r['last_meter'] ?>"><?= number_format((float)$r['last_meter']) ?></span>
                    <?php endif; ?>
                </td>
                <td><input type="number" inputmode="decimal" step="0.01" min="0" name="meters[<?= e($cid) ?>]" value="<?= e($retry[$cid] ?? '') ?>" class="form-control" data-meter aria-label="เลขมิเตอร์ใหม่ห้อง <?= e($r['room_id']) ?>"><span class="cell-sub" data-units></span></td>
                <td class="text-end num fw-semibold" data-total>-</td>
                <td class="text-end d-none d-md-table-cell"><button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#billForm"
                    data-bill='<?= e(json_encode(['mode' => 'create', 'contract_id' => $cid, 'room' => $r['room_id'], 'first' => $r['last_meter'] === null,
                        'prev' => (float)($r['last_meter'] ?? 0), 'meter' => '', 'rate' => (float)setting('electric_rate'), 'water' => (float)setting('water_flat'),
                        'rent' => (float)$r['monthly_rent'], 'due' => $defaultDue], JSON_UNESCAPED_UNICODE)) ?>'>ปรับยอดเอง</button></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="panel-foot save-bar">
        <span id="batchSummary">ยังไม่ได้กรอกเลขมิเตอร์</span>
        <button name="action" value="batch" class="btn btn-primary btn-lg" id="batchSubmit" disabled>ออกบิล</button>
    </div>
</form>
<?php endif; ?>

<?php if ($billed || !$rows): ?>
<div class="panel">
    <div class="panel-head">
        <h2>ออกบิลแล้ว · รอบ <?= thai_month($month) ?></h2>
        <div class="search"><i class="bi bi-search"></i><input type="search" class="form-control form-control-sm" placeholder="ค้นหาห้อง / ผู้เช่า" data-table-search="#meterTable" aria-label="ค้นหา"></div>
    </div>
    <div class="table-responsive">
        <table class="table table-x" id="meterTable">
            <thead><tr><th>ห้อง</th><th>ผู้เช่า</th><th class="text-end">มิเตอร์ (เดิม → ใหม่)</th><th class="text-end">หน่วย</th><th class="text-end">ยอดสุทธิ</th><th>สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7"><div class="empty"><i class="bi bi-inbox"></i>ไม่มีสัญญาเช่าในรอบบิลนี้</div></td></tr>
            <?php endif; ?>
            <?php foreach ($billed as $r): ?>
                <tr data-row>
                    <td><span class="room-code"><?= e($r['room_id']) ?></span><span class="cell-sub"><?= e($r['room_type']) ?></span></td>
                    <td><?= e($r['tenant_fname'] . ' ' . $r['tenant_lname']) ?><?= $r['contract_status'] === 'terminated' ? '<span class="cell-sub">ย้ายออกแล้ว</span>' : '' ?></td>
                        <td class="text-end num"><?= number_format((float)$r['bill_prev']) ?> → <?= number_format((float)$r['bill_meter']) ?></td>
                        <td class="text-end num"><?= number_format((float)$r['electric_units']) ?></td>
                        <td class="text-end num fw-semibold"><?= money($r['net_total']) ?></td>
                        <td><?= bill_badge($r, $r['pay_status']) ?><span class="cell-sub id"><?= e($r['bill_id']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="invoice.php?id=<?= urlencode($r['bill_id']) ?>" class="btn btn-sm btn-light" title="ใบแจ้งหนี้"><i class="bi bi-printer"></i></a>
                            <?php if (bill_editable(['bill_id' => $r['bill_id'], 'bill_status' => $r['bill_status'], 'room_id' => $r['room_id'], 'record_id' => $r['record_id']])): ?>
                                <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#billForm"
                                        data-bill='<?= e(json_encode(['mode' => 'update', 'bill_id' => $r['bill_id'], 'room' => $r['room_id'], 'prev' => (float)$r['bill_prev'],
                                            'meter' => (float)$r['bill_meter'], 'rate' => (float)$r['bill_rate'], 'water' => (float)$r['water_total'],
                                            'rent' => (float)$r['room_rent'], 'due' => $r['due_date']], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil"></i> แก้ไข</button>
                                <form method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="bill_month" value="<?= e($month) ?>">
                                    <input type="hidden" name="bill_id" value="<?= e($r['bill_id']) ?>">
                                    <button name="action" value="delete" class="btn btn-sm btn-soft-danger" data-confirm="ลบบิล <?= e($r['bill_id']) ?> ห้อง <?= e($r['room_id']) ?>? ข้อมูลการจดมิเตอร์ครั้งนี้จะถูกลบด้วย" aria-label="ลบบิล"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="billForm" tabindex="-1" aria-labelledby="billFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="post" class="modal-content" data-bill-calc>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="bill_month" value="<?= e($month) ?>">
            <input type="hidden" name="contract_id">
            <input type="hidden" name="bill_id">
            <div class="modal-header"><h5 class="modal-title" id="billFormTitle">ออกบิล</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-7">
                        <div class="row g-3">
                            <div class="col-6"><label class="form-label" for="b_prev">มิเตอร์ครั้งก่อน</label><input id="b_prev" name="prev_meter" class="form-control" readonly></div>
                            <div class="col-6"><label class="form-label" for="b_meter">มิเตอร์ครั้งนี้</label><input id="b_meter" type="number" step="0.01" min="0" name="electric_meter" class="form-control" required></div>
                            <div class="col-12"><div class="alert alert-soft-danger py-2 small mb-0" data-out="warn" hidden><i class="bi bi-exclamation-triangle me-1"></i>เลขมิเตอร์ใหม่น้อยกว่าเลขเดิม</div></div>
                            <div class="col-6"><label class="form-label" for="b_rate">ค่าไฟ (บาท/หน่วย)</label><input id="b_rate" type="number" step="0.01" min="0" name="electric_rate" class="form-control" required></div>
                            <div class="col-6"><label class="form-label" for="b_water">ค่าน้ำเหมาจ่าย</label><input id="b_water" type="number" step="0.01" min="0" name="water_total" class="form-control" required></div>
                            <div class="col-6"><label class="form-label" for="b_rent">ค่าเช่าห้อง</label><input id="b_rent" type="number" step="0.01" min="0" name="room_rent" class="form-control" required></div>
                            <div class="col-6"><label class="form-label" for="b_due">ครบกำหนดชำระ</label><input id="b_due" type="date" name="due_date" class="form-control" required></div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="p-3 rounded-3" style="background:var(--surface-2);border:1px solid var(--line)">
                            <div class="small text-muted mb-2">สรุปยอดบิล</div>
                            <ul class="line-items num">
                                <li><span>ค่าเช่าห้อง</span><span data-out="rent">-</span></li>
                                <li><span>ค่าไฟ <span class="text-muted small" data-out="units"></span></span><span data-out="electric">-</span></li>
                                <li><span>ค่าน้ำ</span><span data-out="water">-</span></li>
                                <li class="total"><span>รวม</span><span data-out="total">-</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" id="billSubmit">บันทึกและออกบิล</button></div>
        </form>
    </div>
</div>

<?php
$pageScripts = <<<'JS'
<script>
document.getElementById('billForm').addEventListener('show.bs.modal', (e) => {
    const f = e.target.querySelector('form'), d = JSON.parse(e.relatedTarget.dataset.bill);
    const set = (n, v) => { f.querySelector('[name="' + n + '"]').value = v ?? ''; };
    set('action', d.mode); set('contract_id', d.contract_id); set('bill_id', d.bill_id);
    set('prev_meter', d.prev); set('electric_meter', d.meter); set('electric_rate', d.rate);
    set('water_total', d.water); set('room_rent', d.rent); set('due_date', d.due);
    f.querySelector('[name=prev_meter]').readOnly = !d.first;
    f.querySelector('[name=electric_meter]').min = d.prev;
    document.getElementById('billFormTitle').textContent = (d.mode === 'create' ? 'ออกบิลห้อง ' : 'แก้ไขบิล ' + d.bill_id + ' · ห้อง ') + d.room;
    document.getElementById('billSubmit').textContent = d.mode === 'create' ? 'บันทึกและออกบิล' : 'บันทึกการแก้ไข';
    f.dispatchEvent(new Event('input'));
});
document.getElementById('billForm').addEventListener('shown.bs.modal', (e) => e.target.querySelector('[name=electric_meter]').focus());

const batch = document.getElementById('batchForm');
if (batch) {
    const rate = +batch.dataset.rate, water = +batch.dataset.water;
    const inputs = [...batch.querySelectorAll('[data-meter]')];
    const update = () => {
        let count = 0, bad = 0, sum = 0;
        inputs.forEach((input) => {
            const tr = input.closest('tr'), p = tr.querySelector('[data-prev]');
            const prev = p.tagName === 'INPUT' ? +p.value : +p.dataset.prev;
            const units = tr.querySelector('[data-units]'), total = tr.querySelector('[data-total]');
            const empty = input.value === '', wrong = !empty && +input.value < prev;
            input.classList.toggle('is-invalid', wrong);
            units.classList.toggle('text-danger', wrong);
            units.textContent = empty ? '' : wrong ? 'น้อยกว่าเลขเดิม' : (+input.value - prev).toLocaleString() + ' หน่วย';
            const amount = +tr.dataset.rent + water + (+input.value - prev) * rate;
            total.textContent = empty || wrong ? '-' : baht(amount);
            if (wrong) bad++; else if (!empty) { count++; sum += amount; }
        });
        document.getElementById('batchSummary').textContent = bad ? 'มี ' + bad + ' ห้องที่เลขน้อยกว่าเดิม แก้ก่อนออกบิล'
            : count ? 'กรอกแล้ว ' + count + ' จาก ' + inputs.length + ' ห้อง รวม ' + baht(sum) : 'ยังไม่ได้กรอกเลขมิเตอร์';
        const btn = document.getElementById('batchSubmit');
        btn.textContent = count ? 'ออกบิล ' + count + ' ห้อง' : 'ออกบิล';
        btn.disabled = !count || bad > 0;
    };
    batch.addEventListener('input', update);
    batch.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        e.preventDefault();
        const next = inputs[inputs.indexOf(e.target) + 1];
        (next || document.getElementById('batchSubmit')).focus();
    });
    update();
}
</script>
JS;
require __DIR__ . '/includes/footer.php';
?>
